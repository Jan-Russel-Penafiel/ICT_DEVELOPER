<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Encryption\Exceptions\EncryptionException;
use Config\AuthGroups;
use DomainException;
use Google\Client;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;

final class GoogleIdAccess
{
    private const STATE = 'id_google_state';
    private const TOKEN = 'id_google_token';
    private const SOURCE_USER = 'id_sheet_source_user';
    private const CONNECTIONS = 'google_id_connections';
    private const SHEETS = 'https://www.googleapis.com/auth/spreadsheets';
    public const EDIT_GROUPS = AuthGroups::REQUEST_QUEUE_VIEW_GROUPS;
    public const RETRY = 'Google is temporarily unavailable. Your connection and sheet selection are saved. Try again shortly.';
    public const REAUTHORIZE = 'Google access needs to be renewed. Reconnect Google to resume your saved sheet.';

    private ?string $refreshError = null;

    public function __construct(private readonly ?ClientInterface $http = null) {}

    public function start(int $userId, ?bool $edit = null): string
    {
        $editor = staff_can(...self::EDIT_GROUPS);
        $edit ??= $editor;
        if ($edit && ! $editor) {
            throw new DomainException('An authorized ID editor account is required.');
        }
        if ($edit) {
            // Returning from a canceled consent screen must leave the existing sheet usable.
            session()->set('id_sheet_edit_prompt', $userId);
        }
        $client = $this->client();
        $scopes = [
            $edit ? self::SHEETS : self::SHEETS . '.readonly',
            'https://www.googleapis.com/auth/forms.body.readonly',
        ];
        if (staff_can('ict_director', 'superstaff')) {
            $scopes[] = 'https://www.googleapis.com/auth/forms.responses.readonly';
        }
        $client->setScopes($scopes);
        $state = 'ids.' . bin2hex(random_bytes(32));
        session()->set(self::STATE, [
            'user' => $userId, 'state' => $state, 'scopes' => $scopes, 'expires' => time() + 600,
            'connection' => hash('sha256', $this->connection($userId)['refresh_token'] ?? ''),
        ]);
        $client->setState($state);
        $client->setPrompt('select_account consent');

        return $client->createAuthUrl();
    }

    public function finish(int $userId, string $state, string $code, ?string $error = null): void
    {
        $pending = session(self::STATE);
        session()->remove(self::STATE);
        if (! $pending || $pending['user'] !== $userId || $pending['expires'] < time()
            || ! hash_equals($pending['state'], $state)) {
            throw new DomainException('Google authorization expired or could not be matched. Connect again from ID Management.');
        }
        if ($error === 'access_denied') {
            throw new DomainException('Google access was declined. If Google says the app is in testing, ask the project owner to add your Google account under Google Auth Platform > Audience > Test users. Then reconnect with that account.');
        }
        if ($error !== null || trim($code) === '') {
            throw new DomainException('Google authorization was not completed. Connect again from ID Management.');
        }

        $connection = $this->connection($userId);
        if (($pending['connection'] ?? null) !== hash('sha256', $connection['refresh_token'] ?? '')) {
            throw new DomainException('Your Google connection changed in another session. Refresh ID Management to continue.');
        }
        $result = $this->client()->fetchAccessTokenWithAuthCode($code);
        if (empty($result['access_token']) || ! is_string($result['access_token'])
            || (int) ($result['expires_in'] ?? 0) <= 60
            || array_diff($pending['scopes'], explode(' ', $result['scope'] ?? ''))) {
            throw new DomainException('Grant the requested Google Forms and Sheets permissions, then try again.');
        }
        $edit = in_array(self::SHEETS, $pending['scopes'], true);
        $refreshToken = $result['refresh_token'] ?? null;
        if (! is_string($refreshToken) || trim($refreshToken) === '') {
            if (empty($connection['refresh_token'])) {
                throw new DomainException('Google did not provide a persistent connection. Reconnect and approve access when prompted.');
            }
            $encryptedRefreshToken = $connection['refresh_token'];
        } else {
            $encryptedRefreshToken = base64_encode(service('encrypter')->encrypt($refreshToken));
        }

        $source = $this->connectionSource($connection);
        $resume = session('id_sheet_resume');
        if (! $source && ($resume['user'] ?? null) === $userId) {
            $source = $resume['source'];
        }
        $this->saveConnection($userId, $encryptedRefreshToken, $edit, $source, $connection);

        session()->remove([self::TOKEN, self::STATE, 'id_sheet_source', self::SOURCE_USER, 'id_sheet_preview', 'id_sheet_tabs', 'id_sheet_resume']);
        if ($source) {
            session()->set(['id_sheet_source' => $source, self::SOURCE_USER => $userId]);
        }
        $this->cacheToken($userId, $result, $encryptedRefreshToken, $edit);
    }

    public function token(int $userId): ?string
    {
        $this->refreshError = null;
        $connection = $this->connection($userId);
        $access = session(self::TOKEN);
        if (empty($connection['refresh_token'])) {
            session()->remove([self::TOKEN, 'id_sheet_source', self::SOURCE_USER, 'id_sheet_preview', 'id_sheet_tabs']);
            return null;
        }
        // A disconnect or a new grant in another browser invalidates this cached access token.
        if ($access && (($access['user'] ?? null) !== $userId
            || ($access['connection'] ?? null) !== hash('sha256', $connection['refresh_token']))) {
            session()->remove([self::TOKEN, 'id_sheet_source', self::SOURCE_USER, 'id_sheet_preview', 'id_sheet_tabs', 'id_sheet_resume']);
            $access = null;
        }
        if (! session('id_sheet_source') || (int) session(self::SOURCE_USER) !== $userId) {
            session()->remove(['id_sheet_source', 'id_sheet_preview', 'id_sheet_tabs']);
            session()->set(self::SOURCE_USER, $userId);
            $source = $this->connectionSource($connection);
            if ($source) {
                session()->set('id_sheet_source', $source);
            }
        }
        // Another session can approve editing without Google replacing the refresh credential.
        if ($access && ($access['expires'] ?? 0) > time()
            && (bool) ($access['edit'] ?? false) === (bool) $connection['can_edit']) {
            return $access['token'];
        }
        $this->clearAccessToken();
        $ciphertext = base64_decode($connection['refresh_token'], true);
        if ($ciphertext === false || $ciphertext === '') {
            log_message('warning', 'Saved Google ID connection was invalid for staff {id}.', ['id' => $userId]);
            $this->refreshError = self::REAUTHORIZE;
            return null;
        }
        try {
            $refreshToken = service('encrypter')->decrypt($ciphertext);
        } catch (EncryptionException $error) {
            log_message('error', 'Saved Google ID connection could not be decrypted for staff {id}.', ['id' => $userId]);
            $this->refreshError = self::REAUTHORIZE;
            return null;
        }
        try {
            $result = $this->client()->fetchAccessTokenWithRefreshToken($refreshToken);
        } catch (\Exception $error) {
            log_message('warning', 'Google ID token refresh failed ({type}).', ['type' => $error::class]);
            $body = $error instanceof RequestException ? $error->getResponse()?->getBody() : null;
            $result = $body ? json_decode((string) $body, true) : null;
            $this->refreshError = ($result['error'] ?? null) === 'invalid_grant' ? self::REAUTHORIZE : self::RETRY;
            return null;
        }
        if (isset($result['error']) || empty($result['access_token']) || ! is_string($result['access_token'])
            || (int) ($result['expires_in'] ?? 0) <= 60) {
            $this->refreshError = ($result['error'] ?? null) === 'invalid_grant' ? self::REAUTHORIZE : self::RETRY;
            log_message('warning', 'Google ID token refresh returned no usable access token.');
            return null;
        }

        // Use the scope Google actually returned, including upgrades to an older viewing grant.
        $updates = [];
        $edit = (bool) $connection['can_edit'];
        if (isset($result['scope'])) {
            $edit = is_string($result['scope']) && in_array(self::SHEETS, explode(' ', $result['scope']), true);
            if ($edit !== (bool) $connection['can_edit']) {
                $updates['can_edit'] = (int) $edit;
            }
        }
        // Google may replace the refresh credential. A concurrent disconnect must win.
        $renewed = $result['refresh_token'] ?? null;
        if (is_string($renewed) && trim($renewed) !== '' && $renewed !== $refreshToken) {
            $updates['refresh_token'] = base64_encode(service('encrypter')->encrypt($renewed));
        }
        if ($updates) {
            db_connect()->table(self::CONNECTIONS)->where('user_id', $userId)
                ->where('refresh_token', $connection['refresh_token'])->where('can_edit', $connection['can_edit'])
                ->update($updates);
        }
        $current = $this->connection($userId);
        if (($current['refresh_token'] ?? '') !== ($updates['refresh_token'] ?? $connection['refresh_token'])
            || (bool) $current['can_edit'] !== $edit) {
            session()->remove(['id_sheet_source', self::SOURCE_USER, 'id_sheet_preview', 'id_sheet_tabs']);
            $this->refreshError = empty($current['refresh_token']) ? null : self::RETRY;
            return null;
        }
        $this->cacheToken($userId, $result, $current['refresh_token'], $edit);

        return $result['access_token'];
    }

    public function refreshError(): ?string
    {
        return $this->refreshError;
    }

    private function cacheToken(int $userId, array $result, string $encryptedToken, bool $edit): void
    {
        $this->refreshError = null;
        session()->set(self::TOKEN, [
            'user' => $userId, 'token' => $result['access_token'], 'edit' => $edit,
            'connection' => hash('sha256', $encryptedToken),
            'expires' => time() + min(3600, (int) $result['expires_in']) - 60,
        ]);
    }

    public function canEdit(int $userId): bool
    {
        return staff_can(...self::EDIT_GROUPS) && $this->token($userId) !== null
            && ! empty(session(self::TOKEN)['edit']);
    }

    public function savedSources(int $userId, array $registrationLinks): array
    {
        if ((session(self::TOKEN)['user'] ?? null) !== $userId) {
            return [];
        }
        $connection = $this->connection($userId);
        if (empty($connection['refresh_token'])) {
            return [];
        }
        $windows = array_column($registrationLinks, null, 'id');
        $sources = $this->connectionSources($connection);

        return array_values(array_filter($sources, static fn ($item) => isset($windows[$item['linkId']])));
    }

    public function rememberSource(int $userId, array $source, string $title = ''): void
    {
        $access = session(self::TOKEN);
        if (($access['user'] ?? null) !== $userId) {
            return;
        }
        $connection = $this->connection($userId);
        if (empty($connection['refresh_token']) || ($access['connection'] ?? null) !== hash('sha256', $connection['refresh_token'])) {
            return;
        }

        // Keep the active selection at the top level for installations with a single saved sheet.
        $saved = $source;
        $others = [];
        foreach ($this->connectionSources($connection) as $item) {
            if ($item['linkId'] === $source['linkId'] && $item['sheet'] === $source['sheet']) {
                if ($title === '') {
                    $title = $item['title'] ?? '';
                }
                continue;
            }
            $others[] = $item;
        }
        if ($title !== '') {
            $saved['title'] = mb_substr($title, 0, 200);
        }
        if ($others) {
            $saved['others'] = $others;
        }
        $json = json_encode($saved, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if ($json !== $connection['source']) {
            if (strlen($json) > 65535) {
                throw new DomainException('This spreadsheet is open, but there is no room to save another selection.');
            }
            $db = db_connect();
            $db->table(self::CONNECTIONS)->where('user_id', $userId)
                ->where('refresh_token', $connection['refresh_token'])->where('source', $connection['source'])
                ->update(['source' => $json]);
            if ($db->affectedRows() !== 1) {
                throw new DomainException('Your saved sheets changed in another session. Refresh to save this selection.');
            }
        }
        session()->set(['id_sheet_source' => $source, self::SOURCE_USER => $userId]);
    }

    public function clearAccessToken(): void
    {
        session()->remove(self::TOKEN);
    }

    public function disconnect(int $userId): void
    {
        // A selection can outlive authorization. An empty credential never grants access.
        db_connect()->table(self::CONNECTIONS)->where('user_id', $userId)->update(['refresh_token' => '', 'can_edit' => 0]);
        session()->remove([self::TOKEN, self::STATE, 'id_sheet_source', self::SOURCE_USER, 'id_sheet_preview', 'id_sheet_tabs', 'id_sheet_resume', 'id_sheet_edit_prompt']);
        $this->refreshError = null;
    }

    private function connection(int $userId): ?array
    {
        $row = db_connect()->table(self::CONNECTIONS)->where('user_id', $userId)->get()->getRowArray();

        return $row ?: null;
    }

    private function connectionSource(?array $connection): ?array
    {
        $active = $this->connectionSources($connection)[0] ?? null;

        return $active ? array_intersect_key($active, array_flip(['linkId', 'sheet', 'tab'])) : null;
    }

    private function connectionSources(?array $connection): array
    {
        $active = json_decode((string) ($connection['source'] ?? ''), true, 5);
        if (! is_array($active)) {
            return [];
        }
        $others = is_array($active['others'] ?? null) ? array_values($active['others']) : [];
        unset($active['others']);

        return array_values(array_filter([$active, ...$others], static fn ($item) =>
            is_array($item) && is_int($item['linkId'] ?? null) && is_string($item['sheet'] ?? null)
            && is_string($item['tab'] ?? null) && is_string($item['title'] ?? '')
        ));
    }

    private function saveConnection(int $userId, string $refreshToken, bool $canEdit, ?array $source, ?array $existing): void
    {
        $data = [
            'refresh_token' => $refreshToken,
            'can_edit' => $canEdit ? 1 : 0,
            'source' => $source ? json_encode($source, JSON_THROW_ON_ERROR) : null,
        ];
        $db = db_connect();
        if ($existing) {
            if ($this->connectionSource($existing)) {
                unset($data['source']);
            }
            $db->table(self::CONNECTIONS)->where('user_id', $userId)
                ->where('refresh_token', $existing['refresh_token'])->update($data);
            if ($db->affectedRows() !== 1 && ($this->connection($userId)['refresh_token'] ?? '') !== $refreshToken) {
                throw new DomainException('Your Google connection changed in another session. Refresh ID Management to continue.');
            }
            return;
        }

        $db->table(self::CONNECTIONS)->insert(['user_id' => $userId] + $data);
    }

    private function client(): Client
    {
        $id = trim((string) env('GOOGLE_CLIENT_ID'));
        $secret = trim((string) env('GOOGLE_CLIENT_SECRET'));
        if ($id === '' || $secret === '') {
            throw new DomainException('Configure the Google OAuth client ID and secret on the server.');
        }

        $client = new Client();
        $client->setClientId($id);
        $client->setClientSecret($secret);
        $client->setRedirectUri(trim((string) env('GOOGLE_REDIRECT_URI')) ?: site_url('auth/google/callback'));
        $client->setHttpClient($this->http ?? new HttpClient(['timeout' => 10, 'connect_timeout' => 3, 'allow_redirects' => false]));
        $client->setAccessType('offline');

        return $client;
    }
}
