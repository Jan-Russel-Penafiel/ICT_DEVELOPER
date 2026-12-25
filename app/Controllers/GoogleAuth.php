<?php

declare(strict_types=1);

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;
use Firebase\JWT\JWT;
use Google\Client as GoogleClient;
use GuzzleHttp\Exception\GuzzleException;
use UnexpectedValueException;

class GoogleAuth extends BaseController
{
    private const INSTITUTIONAL_DOMAIN = 'sksu.edu.ph';
    private const STATE_SESSION_KEY = 'google_oauth_state';

    public function redirectToGoogle(): RedirectResponse
    {
        if (auth()->loggedIn()) {
            return redirect()->to(config('Auth')->loginRedirect());
        }

        $client = $this->createGoogleClient();
        if ($client === null) {
            log_message('error', 'Google sign-in is missing its OAuth client configuration.');

            return $this->loginError('Google sign-in is not configured. Please contact the system administrator.');
        }

        $state = bin2hex(random_bytes(32));
        session()->set(self::STATE_SESSION_KEY, $state);
        $client->setState($state);

        return redirect()->to($client->createAuthUrl());
    }

    public function callback(): RedirectResponse
    {
        $state = $this->request->getGet('state');
        if (is_string($state) && str_starts_with($state, 'ids.')) {
            if (! auth()->loggedIn() || ! auth()->user()->inGroup(...\Config\AuthGroups::REQUEST_QUEUE_VIEW_GROUPS)) {
                return redirect()->to('login');
            }
            $return = redirect()->to('staff/ids')->setHeader('Referrer-Policy', 'no-referrer')->noCache();
            try {
                (new \App\Services\GoogleIdAccess())->finish(
                    (int) auth()->id(),
                    $state,
                    (string) $this->request->getGet('code'),
                    $this->request->getGet('error')
                );
            } catch (\DomainException $error) {
                return $return->with('error', $error->getMessage());
            } catch (\Throwable $error) {
                log_message('warning', 'ID Management Google authorization failed ({type}).', ['type' => $error::class]);
                return $return->with('error', 'Could not connect Google. Check the OAuth configuration and retry.');
            }

            if (! session('id_sheet_source')) {
                return $return->with('open_modal', 'id-sheet-open');
            }

            return $return->with('success', 'Google Forms and Sheets connected for this staff account. Disconnect Google to remove the connection.');
        }

        if (auth()->loggedIn()) {
            session()->remove(self::STATE_SESSION_KEY);

            return redirect()->to(config('Auth')->loginRedirect());
        }

        $expectedState = session()->get(self::STATE_SESSION_KEY);
        $returnedState = $this->request->getGet('state');
        session()->remove(self::STATE_SESSION_KEY);

        if (
            ! is_string($expectedState)
            || $expectedState === ''
            || ! is_string($returnedState)
            || ! hash_equals($expectedState, $returnedState)
        ) {
            log_message('warning', 'Google OAuth state validation failed.');

            return $this->loginError('Google sign-in session could not be matched. Please start again.');
        }

        if ($this->request->getGet('error') !== null) {
            return $this->loginError('Google sign-in was cancelled or could not be completed.');
        }

        $code = $this->request->getGet('code');
        if (! is_string($code) || trim($code) === '') {
            return $this->loginError('Google sign-in did not return an authorization code. Please try again.');
        }

        $client = $this->createGoogleClient();
        if ($client === null) {
            log_message('error', 'Google sign-in is missing its OAuth client configuration.');

            return $this->loginError('Google sign-in is not configured. Please contact the system administrator.');
        }

        try {
            $token = $client->fetchAccessTokenWithAuthCode($code);
        } catch (GuzzleException $exception) {
            log_message('error', 'Google OAuth token exchange failed: {message}', ['message' => $exception->getMessage()]);

            return $this->loginError('Google sign-in could not be completed. Please try again.');
        }

        if (isset($token['error'])) {
            $error = is_string($token['error']) ? $token['error'] : 'unknown_error';
            $description = $token['error_description'] ?? '';
            $description = is_string($description)
                ? substr((string) preg_replace('/[\r\n]+/', ' ', $description), 0, 300)
                : '';

            log_message(
                'error',
                'Google OAuth token exchange was rejected ({error}): {description}',
                ['error' => $error, 'description' => $description]
            );

            return $this->loginError('Google sign-in could not be completed. Please try again.');
        }

        if (! isset($token['id_token']) || ! is_string($token['id_token'])) {
            log_message(
                'error',
                'Google OAuth token response did not contain an ID token. Response fields: {fields}',
                ['fields' => implode(', ', array_keys($token))]
            );

            return $this->loginError('Google did not return an identity token. Please try again or contact the system administrator.');
        }

        // Allow a small server clock skew while preserving the verifier's other checks.
        $previousLeeway = JWT::$leeway;
        JWT::$leeway = max($previousLeeway, 60);

        try {
            $identity = $client->verifyIdToken($token['id_token']);
        } catch (GuzzleException | UnexpectedValueException $exception) {
            // Decode the JWT payload (unverified) for diagnostic logging only.
            $payload = [];
            $parts = explode('.', $token['id_token']);
            if (count($parts) === 3) {
                $decoded = @base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1]));
                $decoded = $decoded !== false ? json_decode($decoded, true) : null;
                if (is_array($decoded)) {
                    $payload = $decoded;
                }
            }

            log_message(
                'error',
                'Google ID token verification failed: {message} (class: {class}, aud: {aud}, iss: {iss}, exp: {exp}, iat: {iat})',
                [
                    'message' => $exception->getMessage(),
                    'class'   => get_class($exception),
                    'aud'     => $payload['aud'] ?? 'n/a',
                    'iss'     => $payload['iss'] ?? 'n/a',
                    'exp'     => $payload['exp'] ?? 'n/a',
                    'iat'     => $payload['iat'] ?? 'n/a',
                ]
            );

            return $this->loginError('Google returned an invalid identity token. Please try again or contact the system administrator.');
        } finally {
            JWT::$leeway = $previousLeeway;
        }

        if (
            ! is_array($identity)
            || ! isset($identity['sub'], $identity['email'])
            || ! is_string($identity['sub'])
            || ! is_string($identity['email'])
            || filter_var($identity['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN) !== true
        ) {
            return $this->loginError('Google did not provide a verified email address.');
        }

        $googleId = trim($identity['sub']);
        $email = strtolower(trim($identity['email']));
        $hostedDomain = strtolower(trim((string) ($identity['hd'] ?? '')));

        if (
            $googleId === ''
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! str_ends_with($email, '@' . self::INSTITUTIONAL_DOMAIN)
            || ($hostedDomain !== '' && $hostedDomain !== self::INSTITUTIONAL_DOMAIN)
        ) {
            return $this->loginError('Only verified SKSU institutional email accounts can sign in.');
        }

        $db = db_connect();
        if (! $db->fieldExists('google_id', 'users')) {
            log_message('error', 'Google sign-in requires the google_id users-table migration.');

            return $this->loginError('Google sign-in is not ready yet. Please contact the system administrator.');
        }

        $users = auth()->getProvider();
        $user = $users->findByCredentials(['google_id' => $googleId]);

        if ($user === null) {
            $user = $users->findByCredentials(['email' => $email]);
            if ($user === null) {
                return $this->loginError('This institutional email does not have a staff account. Contact your administrator.');
            }
        }

        if (! (bool) $user->active || (method_exists($user, 'isBanned') && $user->isBanned())) {
            return $this->loginError('This staff account is inactive or restricted. Contact your administrator.');
        }

        if (! empty($user->google_id) && $user->google_id !== $googleId) {
            return $this->loginError('This staff account is already linked to a different Google account.');
        }

        if (empty($user->google_id)) {
            $db->table('users')
                ->where('id', $user->id)
                ->where('google_id', null)
                ->update(['google_id' => $googleId]);

            $linkedUser = $users->findByCredentials(['google_id' => $googleId]);
            if ($linkedUser === null || (string) $linkedUser->id !== (string) $user->id) {
                return $this->loginError('This Google account could not be linked to the staff account. Contact your administrator.');
            }

            $user = $linkedUser;
        }

        auth()->getAuthenticator()->login($user);

        return redirect()->to(config('Auth')->loginRedirect());
    }

    private function createGoogleClient(): ?GoogleClient
    {
        $clientId = trim((string) env('GOOGLE_CLIENT_ID'));
        $clientSecret = trim((string) env('GOOGLE_CLIENT_SECRET'));

        if ($clientId === '' || $clientSecret === '') {
            return null;
        }

        $redirectUri = trim((string) env('GOOGLE_REDIRECT_URI'));
        if ($redirectUri === '') {
            $redirectUri = site_url('auth/google/callback');
        }

        $client = new GoogleClient();
        $client->setClientId($clientId);
        $client->setClientSecret($clientSecret);
        $client->setRedirectUri($redirectUri);
        $client->setHostedDomain(self::INSTITUTIONAL_DOMAIN);
        $client->setScopes(['openid', 'email', 'profile']);
        $client->setPrompt('select_account');

        return $client;
    }

    private function loginError(string $message): RedirectResponse
    {
        session()->setFlashdata('error', $message);

        return redirect()->to(site_url('login'));
    }
}
