<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('id', 'Home::id');
$routes->get('profile', 'ProfileController::index', ['filter' => 'auth']);
$routes->post('profile', 'ProfileController::update', ['filter' => 'auth']);
$routes->get('privacy-policy', 'PolicyController::privacy');
$routes->get('terms-and-conditions', 'PolicyController::terms');
$routes->get('cookie-policy', 'PolicyController::cookies');
$routes->get('refund-policy', 'PolicyController::refunds');

// Keep Shield's login routes while excluding open registration, magic-link, and GET logout.
service('auth')->routes($routes, ['except' => ['register', 'magic-link', 'logout']]);
$routes->post('logout', '\CodeIgniter\Shield\Controllers\LoginController::logoutAction', ['as' => 'logout']);

$routes->get('auth/google', 'GoogleAuth::redirectToGoogle');
$routes->get('auth/google/callback', 'GoogleAuth::callback');

$routes->get('register/(:segment)', 'PublicPortal::register/$1');
$routes->post('register/(:segment)', 'PublicPortal::storeRegistration/$1');
$routes->get('track', 'PublicPortal::track');
$routes->post('track', 'PublicPortal::track');
$routes->get('reset-request', 'PublicPortal::resetRequest');
$routes->post('reset-request', 'PublicPortal::storeResetRequest');
$routes->post('replacement-request', 'PublicPortal::storeReplacementRequest');
$routes->post('institutional-email-request', 'PublicPortal::storeInstitutionalEmailRequest');
$routes->get('repair-request', 'PublicPortal::repairRequest');
$routes->post('repair-request', 'PublicPortal::storeRepairRequest');
$routes->get('repair-request/(:segment)/print', 'PublicPortal::printRepair/$1');

$routes->group('client', ['filter' => ['auth', 'group:requester']], static function ($routes) {
    $routes->get('requests', 'ClientRequestsController::index');
    $routes->get('notifications', 'Staff\NotificationsController::index');
    $routes->get('notifications/unread-count', 'Staff\NotificationsController::getUnreadCount');
    $routes->get('notifications/recent', 'Staff\NotificationsController::getRecent');
    $routes->post('notifications/(:num)/mark-read', 'Staff\NotificationsController::markAsRead/$1');
    $routes->post('notifications/mark-all-read', 'Staff\NotificationsController::markAllAsRead');
});

$routes->group('staff', ['filter' => ['auth', 'staffonly']], static function ($routes) {
    $routes->get('', 'Staff\DashboardController::index');
    $routes->get('triads/requests', 'Staff\TriadsRequestsController::index', ['filter' => 'group:triads']);
    $routes->post('bulk-requests/apply', 'Staff\BulkRequestController::apply', ['filter' => 'auth']);
    $routes->get('links', 'Staff\IdController::links', ['filter' => 'group:admin,chief_ict,chief_mis,superstaff,ict_director']);
    $routes->post('links', 'Staff\IdController::createLink', ['filter' => 'group:admin,superstaff']);
    $routes->post('links/(:num)/edit', 'Staff\IdController::updateLink/$1', ['filter' => 'group:admin']);
    $routes->post('links/(:num)/delete', 'Staff\IdController::deleteLink/$1', ['filter' => 'group:admin']);
    $routes->get('links/(:num)/qr', 'Staff\IdController::qr/$1', ['filter' => 'group:admin,registrar']);
    $routes->get('ids', 'Staff\IdController::index', ['filter' => 'group:admin,ict,registrar,id_staff,chief_ict,chief_mis,superstaff,ict_director,information_system_analyst,technical_staff_ict']);
    $routes->post('ids/(:num)/status', 'Staff\IdController::changeStatus/$1', ['filter' => 'group:admin,ict,registrar,id_staff,chief_ict,chief_mis,information_system_analyst,technical_staff_ict']);
    $routes->post('ids/(:num)/task-status', 'Staff\IdController::updateTaskStatus/$1', ['filter' => 'group:ict']);
    $routes->post('ids/(:num)/edit', 'Staff\IdController::updateRequest/$1', ['filter' => 'group:admin,ict']);
    $routes->post('ids/(:num)/delete', 'Staff\IdController::deleteRequest/$1', ['filter' => 'group:admin']);
    $routes->get('ids/export', 'Staff\IdController::export', ['filter' => 'group:admin,ict']);
    $routes->get('replacements', 'Staff\IdController::replacements', ['filter' => 'group:superadmin,superuser,admin,ict,id_staff,cashier,chief_ict,chief_mis,superstaff,ict_director,information_system_analyst,technical_staff_ict']);
    $routes->post('replacements', 'Staff\IdController::recordReplacement', ['filter' => 'group:superadmin,superuser,admin,cashier']);
    $routes->post('replacements/(:num)/mark-paid', 'Staff\IdController::markReplacementPaid/$1', ['filter' => 'group:superadmin,superuser,admin,cashier']);
    $routes->get('replacements/(:num)/receipt', 'Staff\IdController::printReplacementReceipt/$1', ['filter' => 'group:superadmin,superuser,admin,ict,cashier,chief_ict,chief_mis,superstaff,ict_director']);
    $routes->post('replacements/(:num)/edit', 'Staff\IdController::updateReplacement/$1', ['filter' => 'group:superadmin,superuser,admin,cashier']);
    $routes->post('replacements/(:num)/delete', 'Staff\IdController::deleteRequest/$1', ['filter' => 'group:superadmin,superuser,admin']);
    $routes->get('accounts', 'Staff\AccountsController::index', ['filter' => 'group:superadmin,admin,ict,id_staff,chief_ict,chief_mis,superstaff,ict_director,it_officer,information_system_analyst,technical_staff_ict,staff']);
    $routes->post('accounts/institutional-email', 'Staff\AccountsController::createInstitutionalEmailRequest', ['filter' => 'group:superadmin,admin,ict']);
    $routes->post('accounts/institutional-email/(:num)/edit', 'Staff\AccountsController::updateInstitutionalEmailRequest/$1', ['filter' => 'group:superadmin,admin,ict']);
    $routes->post('accounts/institutional-email/(:num)/status', 'Staff\AccountsController::changeInstitutionalEmailStatus/$1', ['filter' => 'group:superadmin,admin,ict,chief_ict,chief_mis,superstaff,ict_director,information_system_analyst,technical_staff_ict']);
    $routes->post('accounts/institutional-email/(:num)/delete', 'Staff\AccountsController::deleteInstitutionalEmailRequest/$1', ['filter' => 'group:superadmin,admin']);
    $routes->post('accounts/individual', 'Staff\AccountsController::createIndividual', ['filter' => 'group:admin,ict']);
    $routes->post('accounts/individual/(:num)/edit', 'Staff\AccountsController::updateIndividual/$1', ['filter' => 'group:admin,ict']);
    $routes->post('accounts/individual/(:num)/delete', 'Staff\AccountsController::deleteIndividual/$1', ['filter' => 'group:admin']);
    $routes->post('accounts/import', 'Staff\AccountsController::import', ['filter' => 'group:admin,ict']);
    $routes->get('accounts/import-template.csv', 'Staff\AccountsController::downloadCsvTemplate', ['filter' => 'group:admin,ict']);
    $routes->get('accounts/import-template', 'Staff\AccountsController::downloadTemplate', ['filter' => 'group:admin,ict']);
    $routes->get('accounts/(:num)/source', 'Staff\AccountsController::downloadSource/$1', ['filter' => 'group:admin,ict']);
    $routes->get('accounts/(:num)/export', 'Staff\AccountsController::export/$1', ['filter' => 'group:admin,ict']);
    $routes->post('accounts/(:num)/edit', 'Staff\AccountsController::updateBatch/$1', ['filter' => 'group:admin,ict']);
    $routes->post('accounts/(:num)/status', 'Staff\AccountsController::changeBatchStatus/$1', ['filter' => 'group:admin,ict']);
    $routes->post('accounts/(:num)/delete', 'Staff\AccountsController::deleteBatch/$1', ['filter' => 'group:admin']);
    $routes->get('users', 'Staff\StaffAccountsController::index', ['filter' => 'group:superadmin,admin,ict_director']);
    $routes->post('users', 'Staff\StaffAccountsController::create', ['filter' => 'group:superadmin,admin,ict_director']);
    $routes->post('users/(:num)/edit', 'Staff\StaffAccountsController::update/$1', ['filter' => 'group:superadmin,admin,ict_director']);
    $routes->post('users/(:num)/delete', 'Staff\StaffAccountsController::delete/$1', ['filter' => 'group:superadmin,admin,ict_director']);
    $routes->get('resets', 'Staff\AccountsController::resets', ['filter' => 'group:admin,ict,id_staff,chief_ict,chief_mis,superstaff,ict_director,information_system_analyst,technical_staff_ict']);
    $routes->post('resets/(:num)/status', 'Staff\AccountsController::changeReset/$1', ['filter' => 'group:admin,ict,chief_ict,chief_mis,information_system_analyst,technical_staff_ict']);
    $routes->post('resets/(:num)/edit', 'Staff\AccountsController::updateReset/$1', ['filter' => 'group:admin,ict']);
    $routes->post('resets/(:num)/delete', 'Staff\AccountsController::deleteReset/$1', ['filter' => 'group:admin']);
    $routes->get('repairs', 'Staff\RepairsController::index', ['filter' => 'group:admin,ict,id_staff,chief_ict,chief_mis,superstaff,ict_director,information_system_analyst,technical_staff_ict']);
    $routes->post('repairs/(:num)/receive', 'Staff\RepairsController::receive/$1', ['filter' => 'group:admin,ict,chief_ict,chief_mis,superstaff,ict_director,information_system_analyst,technical_staff_ict']);
    $routes->post('repairs/(:num)/diagnosis', 'Staff\RepairsController::diagnosis/$1', ['filter' => 'group:admin,ict,chief_ict,chief_mis,superstaff,ict_director,information_system_analyst,technical_staff_ict']);
    $routes->post('repairs/(:num)/assessment', 'Staff\RepairsController::assessment/$1', ['filter' => 'group:admin,ict,chief_ict,chief_mis,superstaff,ict_director,information_system_analyst,technical_staff_ict']);
    $routes->post('repairs/(:num)/conforme', 'Staff\RepairsController::conforme/$1', ['filter' => 'group:admin,ict,chief_ict,chief_mis,superstaff,ict_director,information_system_analyst,technical_staff_ict']);
    $routes->post('repairs/(:num)/reject', 'Staff\RepairsController::reject/$1', ['filter' => 'group:admin,ict,chief_ict,chief_mis,superstaff,ict_director,information_system_analyst,technical_staff_ict']);
    $routes->post('repairs/(:num)/edit', 'Staff\RepairsController::update/$1', ['filter' => 'group:admin,ict']);
    $routes->post('repairs/(:num)/delete', 'Staff\RepairsController::delete/$1', ['filter' => 'group:admin']);
    $routes->get('settings', 'Staff\DashboardController::settings', ['filter' => 'group:admin']);
    $routes->post('settings', 'Staff\DashboardController::saveSettings', ['filter' => 'group:admin']);

    // Task Assignment routes (used by assignment modals in queue pages)
    $routes->get('task-assignment/staff/available', 'Staff\TaskAssignmentController::getStaffForAssignment', ['filter' => 'group:ict_director,triads,chief_ict,chief_mis,superstaff']);
    $routes->post('task-assignment/assign', 'Staff\TaskAssignmentController::assign', ['filter' => 'group:ict_director,triads,chief_ict,chief_mis,superstaff']);
    $routes->post('task-assignment/bulk', 'Staff\TaskAssignmentController::bulkAssign', ['filter' => 'group:triads']);

    // My Staff routes for Chairpersons
    $routes->get('my-staff', 'Staff\StaffManagementController::index', ['filter' => 'group:ict_director,chief_ict,chief_mis,superstaff']);
    $routes->post('my-staff/add', 'Staff\StaffManagementController::addStaff', ['filter' => 'group:ict_director,chief_ict,chief_mis,superstaff']);
    $routes->post('my-staff/create-account', 'Staff\StaffManagementController::createStaffAccount', ['filter' => 'group:ict_director,chief_ict,chief_mis,superstaff']);
    $routes->post('my-staff/(:num)/remove', 'Staff\StaffManagementController::removeStaff/$1', ['filter' => 'group:ict_director,chief_ict,chief_mis,superstaff']);
    $routes->get('my-staff/(:num)/details', 'Staff\StaffManagementController::getStaffDetails/$1', ['filter' => 'group:ict_director,chief_ict,chief_mis,superstaff']);

    // My Task routes for operational Staff Members (excludes cashier/registrar)
    $routes->get('my-task', 'Staff\MyTaskController::index', ['filter' => 'group:superadmin,admin,ict,id_staff,chief_ict,chief_mis,superstaff,ict_director,it_officer,information_system_analyst,technical_staff_ict,staff']);
    $routes->post('my-task/route', 'Staff\MyTaskController::routeTask', ['filter' => 'group:superadmin,admin,ict,id_staff,chief_ict,chief_mis,superstaff,ict_director,it_officer,information_system_analyst,technical_staff_ict,staff']);
    $routes->post('my-task/take', 'Staff\MyTaskController::takeTask', ['filter' => 'group:superadmin,admin,ict,id_staff,chief_ict,chief_mis,superstaff,ict_director,it_officer,information_system_analyst,technical_staff_ict,staff']);
    $routes->get('my-task/routing-history/(:num)', 'Staff\MyTaskController::getRoutingHistory/$1', ['filter' => 'group:superadmin,admin,ict,id_staff,chief_ict,chief_mis,superstaff,ict_director,it_officer,information_system_analyst,technical_staff_ict,staff']);
    $routes->get('my-task/task-details/(:num)', 'Staff\MyTaskController::getTaskDetails/$1', ['filter' => 'group:superadmin,admin,ict,id_staff,chief_ict,chief_mis,superstaff,ict_director,it_officer,information_system_analyst,technical_staff_ict,staff']);

    // Accomplished Reports for ICT Director
    $routes->get('accomplished-reports', 'Staff\AccomplishedReportsController::index', ['filter' => 'group:ict_director']);

    // Tasks Monitoring for ICT Director
    $routes->get('tasks-monitoring', 'Staff\TasksMonitoringController::index', ['filter' => 'group:ict_director']);

    // Notifications routes
    $routes->get('notifications', 'Staff\NotificationsController::index', ['filter' => 'auth']);
    $routes->get('notifications/unread-count', 'Staff\NotificationsController::getUnreadCount', ['filter' => 'auth']);
    $routes->get('notifications/recent', 'Staff\NotificationsController::getRecent', ['filter' => 'auth']);
    $routes->post('notifications/(:num)/mark-read', 'Staff\NotificationsController::markAsRead/$1', ['filter' => 'auth']);
    $routes->post('notifications/mark-all-read', 'Staff\NotificationsController::markAllAsRead', ['filter' => 'auth']);
    $routes->post('notifications/cleanup', 'Staff\NotificationsController::cleanup', ['filter' => 'group:superadmin,admin,ict_director']);
    
    // Email Test routes (restricted to administrators)
    $routes->get('email-test', 'Staff\EmailTestController::index', ['filter' => 'group:superadmin,admin,ict_director']);
    $routes->post('email-test/send', 'Staff\EmailTestController::sendTest', ['filter' => 'group:superadmin,admin,ict_director']);
    
    // Email Diagnostics routes (restricted to administrators)
    $routes->get('email-diagnostics', 'Staff\EmailDiagnosticsController::index', ['filter' => 'group:superadmin,admin,ict_director']);
    $routes->post('email-diagnostics/test-all', 'Staff\EmailDiagnosticsController::testAllNotifications', ['filter' => 'group:superadmin,admin,ict_director']);
    
    // Activity Logs routes (accessible to all authenticated staff)
    $routes->get('activity-logs', 'Staff\ActivityLogsController::index', ['filter' => 'auth']);
    $routes->get('activity-logs/export', 'Staff\ActivityLogsController::export', ['filter' => 'auth']);
});
