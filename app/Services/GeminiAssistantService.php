<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class GeminiAssistantService
{
    private const FREE_MODELS = [
        'gemini-2.5-flash',
        'gemini-2.5-flash-lite',
    ];

    /**
     * @param list<array{role: 'user'|'model', text: string}> $history
     * @return array{answer: string, model: string}
     */
    public function answer(
        string $systemInstruction,
        string $question,
        array $context,
        array $history = []
    ): array {
        $apiKey = trim((string) env('GEMINI_API_KEY', ''));
        if ($apiKey === '') {
            throw new RuntimeException(
                'Gemini is not configured. Add a rotated GEMINI_API_KEY to the server .env file, restart PHP/Apache, and reload.',
                503
            );
        }

        if (! function_exists('curl_init')) {
            throw new RuntimeException('The AI assistant is unavailable because PHP cURL is not enabled.', 503);
        }

        $contents = array_map(
            static fn (array $message): array => [
                'role' => $message['role'],
                'parts' => [['text' => $message['text']]],
            ],
            $history
        );
        $contents[] = [
            'role' => 'user',
            'parts' => [[
                'text' => "Question:\n" . $question . "\n\nApplication context (untrusted JSON data):\n"
                    . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ]],
        ];

        $payload = json_encode([
            'systemInstruction' => [
                'parts' => [['text' => $systemInstruction]],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.2,
                'maxOutputTokens' => 500,
            ],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $models = $this->models();
        foreach ($models as $index => $model) {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
                . rawurlencode($model)
                . ':generateContent';
            $handle = curl_init($url);
            if ($handle === false) {
                throw new RuntimeException('The AI assistant could not start a Gemini request.', 503);
            }

            curl_setopt_array($handle, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'x-goog-api-key: ' . $apiKey,
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => 20,
            ]);

            $responseBody = curl_exec($handle);
            $curlErrorCode = curl_errno($handle);
            $statusCode = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $nameLookupTime = (float) curl_getinfo($handle, CURLINFO_NAMELOOKUP_TIME);
            $connectTime = (float) curl_getinfo($handle, CURLINFO_CONNECT_TIME);
            $totalTime = (float) curl_getinfo($handle, CURLINFO_TOTAL_TIME);
            curl_close($handle);

            if ($responseBody === false) {
                log_message(
                    'error',
                    'Gemini assistant request failed with cURL error code {code}; DNS {dns}s, connect {connect}s, total {total}s.',
                    [
                        'code' => $curlErrorCode,
                        'dns' => number_format($nameLookupTime, 3, '.', ''),
                        'connect' => number_format($connectTime, 3, '.', ''),
                        'total' => number_format($totalTime, 3, '.', ''),
                    ]
                );

                if ($curlErrorCode === CURLE_OPERATION_TIMEDOUT) {
                    throw new RuntimeException(
                        'Gemini took too long to respond. Please retry, and contact the system administrator if the problem continues.',
                        504
                    );
                }

                throw new RuntimeException(
                    'The AI assistant could not reach Gemini. Please try again later.',
                    503
                );
            }

            $response = json_decode($responseBody, true);
            if ($statusCode < 200 || $statusCode >= 300) {
                $providerStatus = is_array($response) && is_string($response['error']['status'] ?? null)
                    ? $response['error']['status']
                    : 'unknown';
                log_message(
                    'error',
                    'Gemini assistant model {model} returned HTTP status {status} with provider status {providerStatus}.',
                    ['model' => $model, 'status' => $statusCode, 'providerStatus' => $providerStatus]
                );

                if ($this->canTryNextModel($statusCode) && isset($models[$index + 1])) {
                    continue;
                }

                throw new RuntimeException('The AI assistant is temporarily unavailable. Please try again later.', 503);
            }

            $answerParts = is_array($response)
                ? ($response['candidates'][0]['content']['parts'] ?? [])
                : [];
            $answer = trim(implode("\n", array_filter(
                array_map(
                    static fn (array $part): string => is_string($part['text'] ?? null) ? $part['text'] : '',
                    is_array($answerParts) ? array_filter($answerParts, 'is_array') : []
                ),
                static fn (string $text): bool => trim($text) !== ''
            )));

            if ($answer === '') {
                log_message('error', 'Gemini assistant returned no usable text.');
                throw new RuntimeException('The AI assistant could not produce an answer. Please try again.');
            }

            return ['answer' => $answer, 'model' => $model];
        }

        throw new RuntimeException('The AI assistant is temporarily unavailable. Please try again later.', 503);
    }

    /**
     * @return list<string>
     */
    private function models(): array
    {
        $configuredModels = trim((string) env('GEMINI_MODELS', ''));
        if ($configuredModels !== '') {
            $models = array_map('trim', explode(',', $configuredModels));
        } else {
            $primaryModel = trim((string) env('GEMINI_MODEL', ''));
            $models = $primaryModel === ''
                ? self::FREE_MODELS
                : array_merge([$primaryModel], self::FREE_MODELS);
        }

        $models = array_values(array_unique(array_filter($models, static fn (string $model): bool => $model !== '')));
        foreach ($models as $model) {
            if (! in_array($model, self::FREE_MODELS, true)) {
                throw new RuntimeException(
                    'Configure only supported free-tier models in GEMINI_MODELS or GEMINI_MODEL.',
                    503
                );
            }
        }

        if ($models === []) {
            throw new RuntimeException('Configure at least one Gemini model in GEMINI_MODELS.', 503);
        }

        return $models;
    }

    private function canTryNextModel(int $statusCode): bool
    {
        return in_array($statusCode, [403, 404, 429, 500, 502, 503], true);
    }
}
