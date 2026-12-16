<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DashboardRequestModel;
use App\Models\NotificationModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Shield\Entities\User;
use Config\AuthGroups;

final class RoleDashboardService
{
    private const ROLE_PRIORITY = [
        'requester',
        'triads',
        'ict_director',
        'superstaff',
        'chief_ict',
        'chief_mis',
        'it_officer',
        'ict',
        'id_staff',
        'information_system_analyst',
        'technical_staff_ict',
        'staff',
    ];

    public function __construct(private readonly DashboardRequestModel $requests = new DashboardRequestModel())
    {
    }

    public function forUser(User $user): array
    {
        $roles = array_intersect(self::ROLE_PRIORITY, $user->getGroups() ?? []);
        if ($roles === []) {
            throw PageNotFoundException::forPageNotFound();
        }

        $role = reset($roles);
        $userId = (int) $user->id;
        return [
            ...$this->requests->overview($userId, $role),
            'roleTitle' => config(AuthGroups::class)->groups[$role]['title'],
            'scopeLabel' => match ($role) {
                'requester' => 'Your requests',
                'triads' => 'Requests in supervision queues',
                'ict_director', 'superstaff' => 'Requests across service queues',
                'chief_ict', 'chief_mis' => 'Requests assigned or routed to you',
                default => 'Requests assigned to you',
            },
            'notificationsPath' => $role === 'requester' ? 'client/notifications' : 'staff/notifications',
            'unread' => (new NotificationModel())->where('user_id', $userId)->where('is_read', 0)->countAllResults(),
        ];
    }
}
