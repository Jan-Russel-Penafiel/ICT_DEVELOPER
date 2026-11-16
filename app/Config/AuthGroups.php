<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

class AuthGroups extends ShieldAuthGroups
{
    public string $defaultGroup = 'registrar';

    public array $groups = [
        'admin' => ['title' => 'Administrator', 'description' => 'System configuration and all queues.'],
        'ict' => ['title' => 'ICT Staff', 'description' => 'ID production, accounts, resets and repairs.'],
        'ict_director' => ['title' => 'ICT Director', 'description' => 'Oversees all departments and task assignments.'],
        'mit_chairperson' => ['title' => 'MIT Chairperson', 'description' => 'Manages MIT department staff and assignments.'],
        'mis_chairperson' => ['title' => 'MIS Chairperson', 'description' => 'Manages MIS department staff and assignments.'],
        'staff' => ['title' => 'Staff Member', 'description' => 'Department staff who can receive and route tasks.'],
        'registrar' => ['title' => 'Registrar', 'description' => 'Campus ID release work.'],
        'cashier' => ['title' => 'Cashier', 'description' => 'Campus replacement payments.'],
    ];

    public array $permissions = [
        'links.manage' => 'Manage registration links', 'ids.manage' => 'Manage ID requests',
        'accounts.manage' => 'Manage account batches', 'resets.manage' => 'Manage password resets',
        'repairs.manage' => 'Manage hardware repairs', 'settings.manage' => 'Manage system settings',
        'tasks.assign' => 'Assign tasks to staff members', 'audit.view' => 'View audit logs',
    ];

    public array $matrix = [
        'admin' => ['*'],
        'ict' => ['ids.manage', 'accounts.manage', 'resets.manage', 'repairs.manage'],
        'ict_director' => ['*'],
        'mit_chairperson' => ['repairs.manage', 'tasks.assign', 'audit.view'],
        'mis_chairperson' => ['repairs.manage', 'tasks.assign', 'audit.view'],
        'staff' => ['repairs.manage'],
        'registrar' => ['ids.manage'],
        'cashier' => ['ids.manage'],
    ];
}
