<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\GeminiAssistantService;
use App\Services\SystemAssistantService;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;

final class AssistantController extends BaseController
{
    public function __construct(
        private readonly SystemAssistantService $assistant = new SystemAssistantService(),
        private readonly GeminiAssistantService $gemini = new GeminiAssistantService()
    ) {
    }

    public function faq(): ResponseInterface
    {
        return $this->chat();
    }

    public function chat(): ResponseInterface
    {
        $question = $this->question();
        if ($question instanceof ResponseInterface) {
            return $question;
        }

        $history = $this->conversationHistory();
        if ($history instanceof ResponseInterface) {
            return $history;
        }

        $faqs = $this->assistant->relevantFaqs($question);
        $systemKnowledge = $this->assistant->faqKnowledge();

        try {
            $generation = $this->gemini->answer(
                $this->assistant->systemInstruction(),
                $question,
                $systemKnowledge,
                $history
            );
        } catch (RuntimeException $exception) {
            if ($exception->getCode() !== 504 || $faqs === []) {
                return $this->assistantError($exception);
            }

            $generation = [
                'answer' => 'The live assistant is taking longer than usual. Here are the relevant portal FAQ answers: '
                    . $this->assistant->faqFallbackAnswer($faqs),
                'model' => null,
            ];
        }

        return $this->response->setJSON([
            'success' => true,
            'answer' => $generation['answer'],
            'model' => $generation['model'],
            'results' => array_map(static fn (array $faq): array => [
                'label' => $faq['question'],
            ], $faqs),
        ]);
    }

    /**
     * @return list<array{role: 'user'|'model', text: string}>|ResponseInterface
     */
    private function conversationHistory(): array|ResponseInterface
    {
        $body = $this->request->getJSON(true);
        $history = is_array($body) ? ($body['history'] ?? []) : [];
        if (! is_array($history) || count($history) > 8 || count($history) % 2 !== 0) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Conversation history is invalid. Start a new chat and try again.',
            ])->setStatusCode(422);
        }

        $messages = [];
        $totalLength = 0;
        foreach (array_values($history) as $index => $message) {
            $expectedRole = $index % 2 === 0 ? 'user' : 'model';
            if (
                ! is_array($message)
                || ($message['role'] ?? null) !== $expectedRole
                || ! is_string($message['text'] ?? null)
            ) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Conversation history is invalid. Start a new chat and try again.',
                ])->setStatusCode(422);
            }

            $text = trim($message['text']);
            $maxLength = $expectedRole === 'user' ? 1000 : 3000;
            $length = mb_strlen($text);
            $totalLength += $length;
            if ($text === '' || $length > $maxLength || $totalLength > 8000) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Conversation history is too long. Start a new chat and try again.',
                ])->setStatusCode(422);
            }

            $messages[] = ['role' => $expectedRole, 'text' => $text];
        }

        return $messages;
    }

    public function search(): ResponseInterface
    {
        $query = $this->searchTerm();
        if ($query instanceof ResponseInterface) {
            return $query;
        }

        $user = auth()->user();
        if ($user === null) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Please sign in to search portal records.',
            ])->setStatusCode(401);
        }

        $results = $this->assistant->searchRequests($query, $user);

        return $this->response->setJSON([
            'success' => true,
            'results' => array_map(static fn (array $result): array => [
                'label' => $result['reference'] . ' — ' . $result['type'] . ' (' . $result['status'] . ')',
                'type' => $result['type'],
                'status' => $result['status'],
                'date' => $result['date'],
                'href' => $result['href'],
            ], $results),
        ]);
    }

    private function question(): string|ResponseInterface
    {
        $body = $this->request->getJSON(true);
        if (! is_array($body)) {
            $body = [];
        }
        $question = $body['question'] ?? $this->request->getPost('question');
        if (! is_string($question)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Enter a message of 1 to 1000 characters.',
            ])->setStatusCode(422);
        }

        $question = trim($question);
            if ($question === '' || mb_strlen($question) > 1000) {
            return $this->response->setJSON([
                'success' => false,
                    'message' => 'Enter a message of 1 to 1000 characters.',
            ])->setStatusCode(422);
        }

        return $question;
    }

    private function searchTerm(): string|ResponseInterface
    {
        $body = $this->request->getJSON(true);
        if (! is_array($body)) {
            $body = [];
        }

        $query = $body['query'] ?? $body['question'] ?? $this->request->getPost('query') ?? $this->request->getPost('question');
        if (! is_string($query)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Enter at least 2 characters to search.',
            ])->setStatusCode(422);
        }

        $query = trim($query);
        if (mb_strlen($query) < 2 || mb_strlen($query) > 300) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Enter a search term of 2 to 300 characters.',
            ])->setStatusCode(422);
        }

        $terms = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($query), -1, PREG_SPLIT_NO_EMPTY);
        $terms = is_array($terms)
            ? array_values(array_unique(array_filter($terms, static fn (string $term): bool => mb_strlen($term) >= 2)))
            : [];
        if ($terms === [] || count($terms) > 8) {
            return $this->response->setJSON([
                'success' => false,
                'message' => $terms === []
                    ? 'Include at least one search word with 2 or more characters.'
                    : 'Search using 8 words or fewer.',
            ])->setStatusCode(422);
        }

        return $query;
    }

    private function assistantError(RuntimeException $exception): ResponseInterface
    {
        $statusCode = in_array($exception->getCode(), [503, 504], true)
            ? $exception->getCode()
            : 502;

        return $this->response->setJSON([
            'success' => false,
            'message' => $exception->getMessage(),
        ])->setStatusCode($statusCode);
    }
}
