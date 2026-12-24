<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class GoogleFormLink
{
    public static function fields(array $data): array
    {
        $url = trim((string) ($data['google_form_url'] ?? ''));
        $id = trim((string) ($data['google_form_id'] ?? ''));
        // Only the ID belongs in the monitoring API. Never publish the editor link.
        if (preg_match('~\Ahttps://docs\.google\.com/forms/(?:u/[0-9]+/)?d/([A-Za-z0-9_-]{10,200})/edit/?(?:[?#][^\s]*)?\z~D', $id, $match)) {
            $id = $match[1];
        }
        if ($url !== '' && ! self::isResponderUrl($url)) {
            throw new RuntimeException('Paste the Google Forms responder link from forms.gle or docs.google.com ending in /viewform. Do not use the edit link.');
        }
        if ($id !== '' && ($url === '' || ! self::validId($id))) {
            throw new RuntimeException('For monitoring, enter the published responder link and paste the Google Forms editor URL or its form ID.');
        }

        return ['google_form_url' => $url === '' ? null : $url, 'google_form_id' => $id === '' ? null : $id];
    }

    public static function isResponderUrl(string $url): bool
    {
        return strlen($url) <= 512 && preg_match(
            '~\Ahttps://(?:forms\.gle/[A-Za-z0-9_-]+|docs\.google\.com/forms/(?:u/[0-9]+/)?d/(?:e/)?[A-Za-z0-9_-]+/viewform)/?(?:\?[A-Za-z0-9._%&=+/-]+)?\z~D',
            $url
        ) === 1;
    }

    public static function embedUrl(string $url): string
    {
        if (! self::isResponderUrl($url)) {
            throw new RuntimeException('Invalid Google Forms responder link.');
        }

        [$path, $query] = array_pad(explode('?', $url, 2), 2, '');
        $params = array_filter(explode('&', $query), static fn ($item) => $item !== '' && ! str_starts_with($item, 'embedded='));
        $params[] = 'embedded=true';

        return $path . '?' . implode('&', $params);
    }

    public static function validId(string $id): bool
    {
        return preg_match('/\A[A-Za-z0-9_-]{10,200}\z/D', $id) === 1;
    }
}
