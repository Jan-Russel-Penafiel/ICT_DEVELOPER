<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

class AuthGroups extends ShieldAuthGroups
{
    public string $defaultGroup = 'registrar';

    public array $groups = [
        'superadmin' => ['title' => 'Super Administrator', 'description' => 'Complete system access with all permissions.'],
        'admin' => ['title' => 'Administrator', 'description' => 'System configuration and all queues.'],
        'ict' => ['title' => 'ICT Staff', 'description' => 'ID production, accounts, resets and repairs.'],
        'ict_director' => ['title' => 'ICT Director', 'description' => 'Oversees all departments and task assignments.'],
        'triads' => ['title' => 'Triads (ICT In-charge)', 'description' => 'Supervises incoming ICT requests and assigns them to MIT or MIS chairpersons.'],
        'superstaff' => ['title' => 'Super Staff', 'description' => 'Combined MIT and MIS chairperson permissions for departmental oversight.'],
        'mit_chairperson' => ['title' => 'MIT Chairperson', 'description' => 'Manages MIT department staff and assignments.'],
        'mis_chairperson' => ['title' => 'MIS Chairperson', 'description' => 'Manages MIS department staff and assignments.'],
        'staff' => ['title' => 'Staff Member', 'description' => 'Department staff who can receive and route tasks.'],
        'registrar' => ['title' => 'Registrar', 'description' => 'Campus ID release work.'],
        'cashier' => ['title' => 'Cashier', 'description' => 'Campus replacement payments.'],
    ];

    public array $permissions = [
        // ID Management
        'ids.manage' => 'Manage ID requests',
        'ids.view' => 'View ID requests',
        'ids.create' => 'Create ID requests',
        'ids.update' => 'Update ID requests',
        'ids.delete' => 'Delete ID requests',
        'ids.export' => 'Export ID requests',
        
        // Account Management
        'accounts.manage' => 'Manage account batches',
        'accounts.view' => 'View account batches',
        'accounts.create' => 'Create account batches',
        'accounts.update' => 'Update account batches',
        'accounts.delete' => 'Delete account batches',
        'accounts.export' => 'Export account batches',
        
        // Password Resets
        'resets.manage' => 'Manage password resets',
        'resets.view' => 'View password resets',
        'resets.update' => 'Update password resets',
        'resets.delete' => 'Delete password resets',
        
        // Hardware Repairs
        'repairs.manage' => 'Manage hardware repairs',
        'repairs.view' => 'View hardware repairs',
        'repairs.update' => 'Update hardware repairs',
        'repairs.delete' => 'Delete hardware repairs',
        
        // Registration Links
        'links.manage' => 'Manage registration links',
        'links.view' => 'View registration links',
        'links.create' => 'Create registration links',
        'links.update' => 'Update registration links',
        'links.delete' => 'Delete registration links',
        
        // System Settings
        'settings.manage' => 'Manage system settings',
        'settings.view' => 'View system settings',
        
        // Task Management
        'tasks.assign' => 'Assign tasks to staff members',
        'tasks.view' => 'View assigned tasks',
        'tasks.route' => 'Route tasks to other staff',
        'tasks.manage' => 'Full task management',
        
        // Staff Management
        'staff.manage' => 'Manage staff accounts',
        'staff.view' => 'View staff accounts',
        'staff.create' => 'Create staff accounts',
        'staff.update' => 'Update staff accounts',
        'staff.delete' => 'Delete staff accounts',
        
        // Audit & Reporting
        'audit.view' => 'View audit logs',
        'reports.view' => 'View reports',
        'reports.export' => 'Export reports',
        
        // Notifications
        'notifications.manage' => 'Manage notifications',
        'notifications.view' => 'View notifications',
    ];

    public array $matrix = [
        'superadmin' => ['*'],
        'admin' => ['*'],
        'ict' => [
            'ids.manage', 'ids.view', 'ids.create', 'ids.update', 'ids.export',
            'accounts.manage', 'accounts.view', 'accounts.create', 'accounts.update', 'accounts.export',
            'resets.manage', 'resets.view', 'resets.update',
            'repairs.manage', 'repairs.view', 'repairs.update',
            'tasks.view', 'tasks.route',
        ],
        'ict_director' => [
            '*', // Full access to all permissions
        ],
        'triads' => [
            'ids.manage', 'ids.view', 'ids.update',
            'accounts.manage', 'accounts.view', 'accounts.update',
            'resets.manage', 'resets.view', 'resets.update',
            'repairs.manage', 'repairs.view', 'repairs.update',
            'tasks.assign', 'tasks.view', 'tasks.manage', 'tasks.route',
            'staff.view',
            'audit.view', 'reports.view', 'reports.export',
            'notifications.view',
        ],
        'superstaff' => [
            // Combined MIT and MIS chairperson permissions
            'links.view', 'links.create',
            'repairs.manage', 'repairs.view', 'repairs.update', 'repairs.delete',
            'tasks.assign', 'tasks.view', 'tasks.manage', 'tasks.route',
            'staff.manage', 'staff.view', 'staff.create', 'staff.update', 'staff.delete',
            'audit.view', 'reports.view', 'reports.export',
            'notifications.view', 'notifications.manage',
        ],
        'mit_chairperson' => [
            'repairs.manage', 'repairs.view', 'repairs.update',
            'tasks.assign', 'tasks.view', 'tasks.manage',
            'staff.manage', 'staff.view', 'staff.create', 'staff.update',
            'audit.view', 'reports.view', 'reports.export',
            'notifications.view',
        ],
        'mis_chairperson' => [
            'repairs.manage', 'repairs.view', 'repairs.update',
            'tasks.assign', 'tasks.view', 'tasks.manage',
            'staff.manage', 'staff.view', 'staff.create', 'staff.update',
            'audit.view', 'reports.view', 'reports.export',
            'notifications.view',
        ],
        'staff' => [
            'repairs.view', 'repairs.update',
            'tasks.view', 'tasks.route',
            'notifications.view',
        ],
        'registrar' => [
            'ids.manage', 'ids.view', 'ids.update',
            'links.view',
        ],
        'cashier' => [
            'ids.manage', 'ids.view', 'ids.update',
        ],
    ];
}
