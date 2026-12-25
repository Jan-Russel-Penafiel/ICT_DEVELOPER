<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RegistrationLinkModel;
use DateTimeImmutable;
use DateTimeZone;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\FetchAuthTokenInterface;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use UnexpectedValueException;

final class GoogleFormsMonitor
{
    public function __construct(
        private readonly ClientInterface $http = new Client(),
        private readonly ?FetchAuthTokenInterface $credentials = null,
    ) {}

    public function refresh(int $linkId, ?string $token = null): void
    {
        $links = new RegistrationLinkModel();
        $link = $links->find($linkId);
        $id = (string) ($link['google_form_id'] ?? '');
        if (! GoogleFormLink::validId($id) || ! GoogleFormLink::isResponderUrl((string) ($link['google_form_url'] ?? ''))) {
            throw new RuntimeException('Save the responder URL and the Google Forms editor ID before refreshing.');
        }

        $path = (string) env('GOOGLE_FORMS_CREDENTIALS', '');
        if ($token === null && $this->credentials === null && ($path === '' || ! is_file($path) || ! is_readable($path))) {
            throw new RuntimeException('Connect Google from ID Management or configure Google Forms service account credentials to refresh responses.');
        }

        try {
            if ($token === null) {
                $credentials = $this->credentials ?? new ServiceAccountCredentials(
                    'https://www.googleapis.com/auth/forms.responses.readonly',
                    $path
                );
                $handler = HttpHandlerFactory::build(new Client(['connect_timeout' => 3, 'timeout' => 6, 'allow_redirects' => false]), false);
                $token = $credentials->fetchAuthToken($handler)['access_token'] ?? null;
            }
            if (! is_string($token) || $token === '') {
                throw new UnexpectedValueException();
            }
            $summary = $this->summary($id, $token);
        } catch (\Throwable $error) {
            log_message('warning', 'Google Forms refresh failed for link {link} ({type}).', ['link' => $linkId, 'type' => $error::class]);
            throw new RuntimeException('Could not refresh Google Forms. Check the editor ID, API access and sharing, then retry. Previous totals were kept.');
        }

        // A director may change or archive the link while Google is responding.
        $saved = $links->builder()->where([
            'id' => $linkId, 'deleted_at' => null, 'google_form_id' => $id, 'google_form_url' => $link['google_form_url'],
        ])->update($summary + ['form_checked_at' => date('Y-m-d H:i:s')]);
        $current = $links->find($linkId);
        if (! $saved || ! $current || $current['google_form_id'] !== $id || $current['google_form_url'] !== $link['google_form_url']) {
            throw new RuntimeException('The response summary could not be saved.');
        }
    }

    private function summary(string $id, string $token): array
    {
        $query = ['pageSize' => 1000, 'fields' => 'nextPageToken,responses(lastSubmittedTime)'];
        $count = 0;
        $latest = null;
        $deadline = microtime(true) + 18;
        do {
            $response = $this->fetchPage($id, $token, $query, $deadline);
            $page = json_decode((string) $response->getBody(), false, 16, JSON_THROW_ON_ERROR);
            if (! is_object($page) || array_diff(array_keys((array) $page), ['responses', 'nextPageToken'])
                || (property_exists($page, 'responses') && ! is_array($page->responses))) {
                throw new UnexpectedValueException();
            }
            foreach ($page->responses ?? [] as $row) {
                $timestamp = $row->lastSubmittedTime ?? null;
                if (! is_string($timestamp) || ! preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d{1,9})?Z$/D', $timestamp)) {
                    throw new UnexpectedValueException();
                }
                $submitted = new DateTimeImmutable($timestamp);
                if (DateTimeImmutable::getLastErrors() !== false) {
                    throw new UnexpectedValueException();
                }
                $latest = $latest === null || $submitted > $latest ? $submitted : $latest;
                ++$count;
            }
            $next = $page->nextPageToken ?? '';
            if (! is_string($next) || $next === ($query['pageToken'] ?? null)) {
                throw new UnexpectedValueException();
            }
            $query['pageToken'] = $next;
        } while ($next !== '');

        return [
            'form_response_count' => $count,
            'form_latest_at' => $latest?->setTimezone(new DateTimeZone('Asia/Manila'))->format('Y-m-d H:i:s'),
        ];
    }

    private function fetchPage(string $id, string $token, array $query, float $deadline): ResponseInterface
    {
        for ($attempt = 0; $attempt < 2; ++$attempt) {
            if ($attempt > 0) {
                usleep(250000);
            }
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                break;
            }
            try {
                $response = $this->http->request('GET', "https://forms.googleapis.com/v1/forms/{$id}/responses", [
                    'headers' => ['Authorization' => 'Bearer ' . $token],
                    'query' => $query, 'allow_redirects' => false, 'http_errors' => false,
                    'connect_timeout' => min(3, $remaining), 'timeout' => min(8, $remaining),
                ]);
            } catch (ConnectException) {
                continue;
            }
            if ($response->getStatusCode() === 200) {
                return $response;
            }
            if (! in_array($response->getStatusCode(), [500, 502, 503, 504], true) || $response->hasHeader('Retry-After')) {
                break;
            }
        }

        throw new UnexpectedValueException();
    }
}
