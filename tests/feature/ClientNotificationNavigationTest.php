<?php

declare(strict_types=1);

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Services;

final class ClientNotificationNavigationTest extends CIUnitTestCase
{
    public function testNotificationLinksMatchClientRowsWithTheSameNumericId(): void
    {
        $handlers = config('Settings')->handlers;
        config('Settings')->handlers = ['array'];
        Services::resetSingle('settings');
        Services::resetSingle('auth');
        try {
            setting('Auth.recordActiveDate', false);
            $user = new User(['id' => 5, 'username' => 'notification-test', 'active' => true]);
            $user->email = 'notification-test@example.com';
            $user->setGroupsCache(['requester']);
            $user->setPermissionsCache([]);
            $authenticator = auth('session')->getAuthenticator();
            $authenticator->startLogin($user);
            $authenticator->completeLogin($user);

            $types = ['repair_request', 'id_request', 'replacement', 'institutional_email_request', 'reset_request', 'reset', 'repair'];
            $notifications = [];
            foreach ($types as $index => $type) {
                $notifications[] = [
                    'id' => $index + 1, 'type' => 'status_update', 'request_id' => 42,
                    'request_type' => $type, 'is_read' => $index % 2, 'message' => $type,
                    'created_at' => '2026-12-01 12:00:00',
                ];
            }
            $notifications[] = array_replace($notifications[0], ['id' => 8, 'request_id' => null]);
            $html = view('staff/notifications', ['notifications' => $notifications]);
            $requests = [];
            foreach (array_slice($types, 0, 5) as $type) {
                $requests[] = [
                    'id' => 42, 'request_type' => $type, 'label' => $type, 'reference_no' => $type . '-ref',
                    'risk_level' => null, 'status' => 'pending', 'created_at' => '', 'details' => [],
                ];
            }
            $destination = view('client/requests', ['requests' => $requests]);
            preg_match_all('/class="client-request-link" href="([^"]+)"/', $html, $matches);
            $links = array_map('html_entity_decode', $matches[1]);
            self::assertCount(count($notifications), $links);
            foreach ($types as $index => $type) {
                $target = (['reset' => 'reset_request', 'repair' => 'repair_request'][$type] ?? $type) . '-42';
                self::assertSame(site_url('client/requests') . '?highlight=' . $target, $links[$index]);
                self::assertStringContainsString('data-assistant-target="' . $target . '"', $destination);
            }
            self::assertSame(site_url('client/requests'), end($links));
        } finally {
            config('Settings')->handlers = $handlers;
            Services::resetSingle('settings');
            Services::resetSingle('auth');
        }
    }
}
