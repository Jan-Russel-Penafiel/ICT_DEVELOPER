<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Shield\Entities\User;
use RuntimeException;
use Throwable;

final class ClientAccountService
{
    public function resolveForSubmission(string $email, string $fullName): int
    {
        $email = strtolower(trim($email));
        if (
            filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! str_ends_with($email, '@sksu.edu.ph')
        ) {
            throw new RuntimeException('Enter a valid SKSU institutional email address ending in @sksu.edu.ph.');
        }

        $currentUser = auth()->user();
        if ($currentUser !== null) {
            if (
                ! $currentUser->inGroup('requester')
                || strtolower((string) $currentUser->email) !== $email
            ) {
                throw new RuntimeException('Sign in with the SKSU Google account that owns this request.');
            }

            return (int) $currentUser->id;
        }

        $users = model(setting('Auth.userProvider'));
        $existingUser = $users->findByCredentials(['email' => $email]);
        if ($existingUser !== null) {
            if ($existingUser->inGroup('requester')) {
                throw new RuntimeException('An account already exists for this email. Sign in with SKSU Google before submitting another request.');
            }

            throw new RuntimeException('This email is already associated with a staff account. Contact ICT for assistance.');
        }

        $db = db_connect();
        $db->transBegin();

        try {
            $user = new User([
                'username' => $this->usernameFromEmail($email),
                'email' => $email,
                'password' => 'A!7' . bin2hex(random_bytes(32)),
                'active' => true,
            ]);

            if (! $users->save($user)) {
                throw new RuntimeException('The client account could not be created.');
            }

            $userId = (int) $users->getInsertID();
            $createdUser = $userId > 0 ? $users->findById($userId) : null;
            if ($createdUser === null) {
                throw new RuntimeException('The client account could not be loaded.');
            }

            $createdUser->addGroup('requester');
            if ($db->table(config('Auth')->tables['users'])
                ->where('id', $userId)
                ->update(['full_name' => trim($fullName)]) === false
            ) {
                throw new RuntimeException('The client profile could not be saved.');
            }

            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new RuntimeException('The client account could not be saved.');
            }

            return $userId;
        } catch (Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Client account creation failed: {message}', ['message' => $exception->getMessage()]);

            if ($exception instanceof RuntimeException) {
                throw $exception;
            }

            throw new RuntimeException('The client account could not be created. Please try again.');
        }
    }

    private function usernameFromEmail(string $email): string
    {
        $localPart = strstr($email, '@', true);
        $base = strtolower((string) preg_replace('/[^a-z0-9.]+/i', '.', $localPart === false ? '' : $localPart));
        $base = substr(trim($base, '.') ?: 'client', 0, 30);
        if (strlen($base) < 3) {
            $base = 'client';
        }
        $username = $base;
        $suffix = 1;
        $table = config('Auth')->tables['users'];

        while (db_connect()->table($table)->where('username', $username)->countAllResults() > 0) {
            $suffixText = (string) $suffix++;
            $username = substr($base, 0, 30 - strlen($suffixText)) . $suffixText;
        }

        return $username;
    }
}
