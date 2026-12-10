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
        'chief_mis' => ['title' => 'Chief - Management Information System', 'description' => 'Manages the Management Information System department.'],
        'chief_ict' => ['title' => 'Chief - Information Communication Technology', 'description' => 'Manages the Information Communication Technology department.'],
        'it_officer' => ['title' => 'IT Officer', 'description' => 'Coordinates ICT requests and staff assignments.'],
        'information_system_analyst' => ['title' => 'Information System Analyst', 'description' => 'Handles assigned departmental tasks.'],
        'technical_staff_ict' => ['title' => 'Technical Staff - Information Communication Technology', 'description' => 'Handles assigned ICT technical tasks.'],
        'id_staff' => ['title' => 'ID Staff', 'description' => 'Handles campus ID requests and release work.'],
        'triads' => ['title' => 'Triads (ICT In-charge)', 'description' => 'Supervises incoming ICT requests and assigns them to the department chiefs.'],
        'superstaff' => ['title' => 'Super Staff', 'description' => 'Combined Chief - Information Communication Technology and Chief - Management Information System permissions.'],
        'staff' => ['title' => 'Staff Member', 'description' => 'Department staff who can receive and route tasks.'],
        'registrar' => ['title' => 'Registrar', 'description' => 'Campus ID release work.'],
        'cashier' => ['title' => 'Cashier', 'description' => 'Campus replacement payments.'],
        'requester' => ['title' => 'Client', 'description' => 'Views and submits requests associated with an SKSU institutional account.'],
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
            // Combined Chief - ICT and Chief - MIS permissions
            'links.view', 'links.create',
            'repairs.manage', 'repairs.view', 'repairs.update', 'repairs.delete',
            'tasks.assign', 'tasks.view', 'tasks.manage', 'tasks.route',
            'staff.manage', 'staff.view', 'staff.create', 'staff.update', 'staff.delete',
            'audit.view', 'reports.view', 'reports.export',
            'notifications.view', 'notifications.manage',
        ],
        'chief_mis' => [
            'repairs.manage', 'repairs.view', 'repairs.update',
            'tasks.assign', 'tasks.view', 'tasks.manage',
            'staff.manage', 'staff.view', 'staff.create', 'staff.update',
            'audit.view', 'reports.view', 'reports.export',
            'notifications.view',
        ],
        'chief_ict' => [
            'repairs.manage', 'repairs.view', 'repairs.update',
            'tasks.assign', 'tasks.view', 'tasks.manage',
            'staff.manage', 'staff.view', 'staff.create', 'staff.update',
            'audit.view', 'reports.view', 'reports.export',
            'notifications.view',
        ],
        'it_officer' => [
            'ids.manage', 'ids.view', 'ids.update',
            'accounts.manage', 'accounts.view', 'accounts.update',
            'resets.manage', 'resets.view', 'resets.update',
            'repairs.manage', 'repairs.view', 'repairs.update',
            'tasks.assign', 'tasks.view', 'tasks.manage', 'tasks.route',
            'staff.view',
            'audit.view', 'reports.view', 'reports.export',
            'notifications.view',
        ],
        'information_system_analyst' => [
            'repairs.view', 'repairs.update',
            'tasks.view', 'tasks.route',
            'notifications.view',
        ],
        'technical_staff_ict' => [
            'repairs.view', 'repairs.update',
            'tasks.view', 'tasks.route',
            'notifications.view',
        ],
        'id_staff' => [
            'ids.manage', 'ids.view', 'ids.update',
            'links.view',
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
        'requester' => [],
        'cashier' => [
            'ids.manage', 'ids.view', 'ids.update',
        ],
    ];
}
