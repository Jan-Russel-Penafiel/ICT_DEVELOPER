<?php

use CodeIgniter\Router\RouteCollection;
use Config\AuthGroups;

/** @var RouteCollection $routes */
$routes->get('health/live', 'HealthController::live');
$routes->get('health/ready', 'HealthController::ready');
$routes->get('/', 'Home::index');
$routes->get('id', 'Home::id');
$routes->post('assistant/chat', 'AssistantController::chat', ['filter' => 'throttle:10,60,public_assistant']);
$routes->post('assistant/faq', 'AssistantController::faq', ['filter' => 'throttle:10,60,public_assistant']);
$routes->post('assistant/search', 'AssistantController::search', ['filter' => ['auth', 'throttle:60,60,internal_search']]);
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
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('requests', 'ClientRequestsController::index');
    $routes->get('activity-logs', 'ClientActivityLogsController::index');
    $routes->get('activity-logs/export', 'ClientActivityLogsController::export');
    $routes->get('notifications', 'Staff\NotificationsController::index');
    $routes->get('notifications/unread-count', 'Staff\NotificationsController::getUnreadCount');
    $routes->get('notifications/recent', 'Staff\NotificationsController::getRecent');
    $routes->post('notifications/(:num)/mark-read', 'Staff\NotificationsController::markAsRead/$1');
    $routes->post('notifications/mark-all-read', 'Staff\NotificationsController::markAllAsRead');
});

$routes->group('staff', ['filter' => ['auth', 'staffonly']], static function ($routes) {
    $queueView = ['filter' => 'group:' . implode(',', AuthGroups::REQUEST_QUEUE_VIEW_GROUPS)];
    $queueCreate = ['filter' => 'group:ict_director,ict,id_staff,it_officer,information_system_analyst,technical_staff_ict'];

    $routes->get('', 'Staff\StaffHomeController::index');
    $routes->get('dashboard', 'DashboardController::index');
    $director = ['filter' => 'group:ict_director'];
    $routes->get('request-types', 'Staff\RequestTypesController::index', $director);
    $routes->post('request-types', 'Staff\RequestTypesController::save', $director);
    $routes->post('request-types/(:num)/edit', 'Staff\RequestTypesController::save/$1', $director);
    $routes->post('request-types/(:num)/delete', 'Staff\RequestTypesController::archive/$1', $director);
    $routes->get('recycle-bin/(:segment)', 'Staff\RecycleBinController::index/$1', $director);
    $routes->post('recycle-bin/(:segment)/(:num)/restore', 'Staff\RecycleBinController::restore/$1/$2', $director);
    $routes->get('triads/requests', 'Staff\TriadsRequestsController::index', ['filter' => 'group:triads']);
    $routes->post('bulk-requests/apply', 'Staff\BulkRequestController::apply', ['filter' => 'auth']);
    $routes->get('links', 'Staff\IdController::links', ['filter' => 'group:ict_director,chief_ict,chief_mis,superstaff']);
    $routes->post('links', 'Staff\IdController::createLink', ['filter' => 'group:ict_director,superstaff']);
    $routes->post('links/(:num)/edit', 'Staff\IdController::updateLink/$1', ['filter' => 'group:ict_director']);
    $routes->post('links/(:num)/refresh', 'Staff\IdController::refreshForm/$1', ['filter' => ['group:ict_director,superstaff', 'throttle:10,60,forms_refresh']]);
    $routes->post('links/(:num)/delete', 'Staff\IdController::deleteLink/$1', ['filter' => 'group:ict_director']);
    $routes->get('links/(:num)/qr', 'Staff\IdController::qr/$1', ['filter' => 'group:ict_director,ict']);
    $routes->get('ids', 'Staff\IdController::index', $queueView);
    $routes->post('ids/google/connect', 'Staff\IdSheetController::connect', $queueView);
    $routes->post('ids/google/disconnect', 'Staff\IdSheetController::disconnect', $queueView);
    $routes->post('ids/google/open', 'Staff\IdSheetController::open', $queueView);
    $routes->post('ids/google/sync', 'Staff\IdSheetController::sync', [
        'filter' => [$queueView['filter'], 'throttle:30,60,id_sheet_sync'],
    ]);
    $routes->post('ids/google/edit', 'Staff\IdSheetController::edit', [
        'filter' => ['group:' . implode(',', \App\Services\GoogleIdAccess::EDIT_GROUPS), 'throttle:20,60,id_sheet_edit'],
    ]);
    $routes->post('ids/google/wrong-input', 'Staff\IdSheetController::sendWrongInput', [
        'filter' => ['group:' . implode(',', \App\Services\GoogleIdAccess::EDIT_GROUPS), 'throttle:10,60,id_sheet_wrong_input'],
    ]);
    $routes->post('ids/(:num)/status', 'Staff\IdController::changeStatus/$1', ['filter' => 'group:ict_director,ict,id_staff,chief_ict,chief_mis,it_officer,information_system_analyst,technical_staff_ict']);
    $routes->post('ids/(:num)/edit', 'Staff\IdController::updateRequest/$1', ['filter' => 'group:ict_director,ict']);
    $routes->post('ids/(:num)/delete', 'Staff\IdController::deleteRequest/$1', ['filter' => 'group:ict_director']);
    $routes->get('ids/export', 'Staff\IdController::export', ['filter' => 'group:ict_director,ict']);
    $routes->get('replacements', 'Staff\IdController::replacements', $queueView);
    $routes->post('replacements/request', 'Staff\IdController::createReplacementRequest', $queueCreate);
    $routes->post('replacements', 'Staff\IdController::recordReplacement', ['filter' => 'group:ict_director,ict,id_staff']);
    $routes->post('replacements/(:num)/mark-paid', 'Staff\IdController::markReplacementPaid/$1', ['filter' => 'group:ict_director,ict,id_staff']);
    $routes->get('replacements/(:num)/receipt', 'Staff\IdController::printReplacementReceipt/$1', ['filter' => 'group:ict_director,ict,chief_ict,chief_mis,superstaff']);
    $routes->post('replacements/(:num)/edit', 'Staff\IdController::updateReplacement/$1', ['filter' => 'group:ict_director,ict,id_staff']);
    $routes->post('replacements/(:num)/delete', 'Staff\IdController::deleteRequest/$1/replacement', $director);
    $routes->get('accounts', 'Staff\AccountsController::index', ['filter' => $queueView['filter'] . ',staff']);
    $routes->post('accounts/institutional-email', 'Staff\AccountsController::createInstitutionalEmailRequest', ['filter' => $queueCreate['filter'] . ',staff']);
    $routes->post('accounts/institutional-email/(:num)/edit', 'Staff\AccountsController::updateInstitutionalEmailRequest/$1', ['filter' => 'group:ict_director,ict']);
    $routes->post('accounts/institutional-email/(:num)/status', 'Staff\AccountsController::changeInstitutionalEmailStatus/$1', ['filter' => 'group:ict,id_staff,chief_ict,chief_mis,superstaff,ict_director,it_officer,information_system_analyst,technical_staff_ict,staff']);
    $routes->post('accounts/institutional-email/(:num)/delete', 'Staff\AccountsController::deleteInstitutionalEmailRequest/$1', ['filter' => 'group:ict_director']);
    $routes->post('accounts/individual', 'Staff\AccountsController::createIndividual', ['filter' => 'group:ict_director,ict']);
    $routes->post('accounts/individual/(:num)/edit', 'Staff\AccountsController::updateIndividual/$1', ['filter' => 'group:ict_director,ict']);
    $routes->post('accounts/individual/(:num)/delete', 'Staff\AccountsController::deleteIndividual/$1', ['filter' => 'group:ict_director']);
    $routes->post('accounts/import', 'Staff\AccountsController::import', ['filter' => 'group:ict_director,ict']);
    $routes->get('accounts/import-template.csv', 'Staff\AccountsController::downloadCsvTemplate', ['filter' => 'group:ict_director,ict']);
    $routes->get('accounts/import-template', 'Staff\AccountsController::downloadTemplate', ['filter' => 'group:ict_director,ict']);
    $routes->get('accounts/(:num)/source', 'Staff\AccountsController::downloadSource/$1', ['filter' => 'group:ict_director,ict']);
    $routes->get('accounts/(:num)/export', 'Staff\AccountsController::export/$1', ['filter' => 'group:ict_director,ict']);
    $routes->post('accounts/(:num)/edit', 'Staff\AccountsController::updateBatch/$1', ['filter' => 'group:ict_director,ict']);
    $routes->post('accounts/(:num)/status', 'Staff\AccountsController::changeBatchStatus/$1', ['filter' => 'group:ict_director,ict']);
    $routes->post('accounts/(:num)/delete', 'Staff\AccountsController::deleteBatch/$1', ['filter' => 'group:ict_director']);
    $routes->get('users', 'Staff\StaffAccountsController::index', ['filter' => 'group:ict_director']);
    $routes->post('users', 'Staff\StaffAccountsController::create', ['filter' => 'group:ict_director']);
    $routes->post('users/(:num)/edit', 'Staff\StaffAccountsController::update/$1', ['filter' => 'group:ict_director']);
    $routes->post('users/(:num)/delete', 'Staff\StaffAccountsController::delete/$1', ['filter' => 'group:ict_director']);
    $routes->get('resets', 'Staff\AccountsController::resets', $queueView);
    $routes->post('resets', 'Staff\AccountsController::createResetRequest', $queueCreate);
    $routes->post('resets/(:num)/status', 'Staff\AccountsController::changeReset/$1', ['filter' => 'group:ict_director,ict,id_staff,chief_ict,chief_mis,it_officer,information_system_analyst,technical_staff_ict']);
    $routes->post('resets/(:num)/edit', 'Staff\AccountsController::updateReset/$1', ['filter' => 'group:ict_director,ict']);
    $routes->post('resets/(:num)/delete', 'Staff\AccountsController::deleteReset/$1', ['filter' => 'group:ict_director']);
    $routes->get('repairs', 'Staff\RepairsController::index', $queueView);
    $routes->post('repairs', 'Staff\RepairsController::create', $queueCreate);
    $routes->post('repairs/(:num)/receive', 'Staff\RepairsController::receive/$1', ['filter' => 'group:ict_director,ict,id_staff,chief_ict,chief_mis,superstaff,it_officer,information_system_analyst,technical_staff_ict']);
    $routes->post('repairs/(:num)/diagnosis', 'Staff\RepairsController::diagnosis/$1', ['filter' => 'group:ict_director,ict,id_staff,chief_ict,chief_mis,superstaff,it_officer,information_system_analyst,technical_staff_ict']);
    $routes->post('repairs/(:num)/assessment', 'Staff\RepairsController::assessment/$1', ['filter' => 'group:ict_director,ict,id_staff,chief_ict,chief_mis,superstaff,it_officer,information_system_analyst,technical_staff_ict']);
    $routes->post('repairs/(:num)/conforme', 'Staff\RepairsController::conforme/$1', ['filter' => 'group:ict_director,ict,id_staff,chief_ict,chief_mis,superstaff,it_officer,information_system_analyst,technical_staff_ict']);
    $routes->post('repairs/(:num)/reject', 'Staff\RepairsController::reject/$1', ['filter' => 'group:ict_director,ict,id_staff,chief_ict,chief_mis,superstaff,it_officer,information_system_analyst,technical_staff_ict']);
    $routes->post('repairs/(:num)/edit', 'Staff\RepairsController::update/$1', ['filter' => 'group:ict_director,ict']);
    $routes->post('repairs/(:num)/delete', 'Staff\RepairsController::delete/$1', ['filter' => 'group:ict_director']);
    $routes->get('settings', 'Staff\StaffHomeController::settings', ['filter' => 'group:ict_director']);
    $routes->post('settings', 'Staff\StaffHomeController::saveSettings', ['filter' => 'group:ict_director']);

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

    // My Task routes for operational staff members.
    $routes->get('my-task', 'Staff\MyTaskController::index', ['filter' => 'group:ict,id_staff,chief_ict,chief_mis,superstaff,it_officer,information_system_analyst,technical_staff_ict,staff']);
    $idImport = 'group:' . implode(',', \App\Services\CompletedIdImport::GROUPS);
    $routes->get('my-task/completed-ids/template', 'Staff\CompletedIdController::template', ['filter' => $idImport]);
    $routes->post('my-task/completed-ids', 'Staff\CompletedIdController::import', ['filter' => [$idImport, 'throttle:10,60,id_import']]);
    $routes->post('my-task/route', 'Staff\MyTaskController::routeTask', ['filter' => 'group:ict,id_staff,chief_ict,chief_mis,it_officer,information_system_analyst,technical_staff_ict,staff']);
    $routes->post('my-task/take', 'Staff\MyTaskController::takeTask', ['filter' => 'group:ict,id_staff,chief_ict,chief_mis,it_officer,information_system_analyst,technical_staff_ict,staff']);
    $routes->get('my-task/routing-history/(:num)', 'Staff\MyTaskController::getRoutingHistory/$1', ['filter' => 'group:ict,id_staff,chief_ict,chief_mis,it_officer,information_system_analyst,technical_staff_ict,staff']);
    $routes->get('my-task/task-details/(:num)', 'Staff\MyTaskController::getTaskDetails/$1', ['filter' => 'group:ict,id_staff,chief_ict,chief_mis,it_officer,information_system_analyst,technical_staff_ict,staff']);
    $routes->get('my-task/id-details/(request|import|sheet)/(:num)', 'Staff\MyTaskController::idDetails/$1/$2', ['filter' => 'group:ict,id_staff,chief_ict,chief_mis,it_officer,information_system_analyst,technical_staff_ict,staff']);

    // Accomplishments for ICT Director
    $routes->get('accomplished-reports', 'Staff\AccomplishedReportsController::index', ['filter' => 'group:ict_director']);

    // Tasks Monitoring for ICT Director
    $routes->get('tasks-monitoring', 'Staff\TasksMonitoringController::index', ['filter' => 'group:ict_director']);

    // Notifications routes
    $routes->get('notifications', 'Staff\NotificationsController::index', ['filter' => 'auth']);
    $routes->get('notifications/unread-count', 'Staff\NotificationsController::getUnreadCount', ['filter' => 'auth']);
    $routes->get('notifications/recent', 'Staff\NotificationsController::getRecent', ['filter' => 'auth']);
    $routes->post('notifications/(:num)/mark-read', 'Staff\NotificationsController::markAsRead/$1', ['filter' => 'auth']);
    $routes->post('notifications/mark-all-read', 'Staff\NotificationsController::markAllAsRead', ['filter' => 'auth']);
    $routes->post('notifications/cleanup', 'Staff\NotificationsController::cleanup', ['filter' => 'group:ict_director']);
    
    // Email Test routes (restricted to administrators)
    $routes->get('email-test', 'Staff\EmailTestController::index', ['filter' => 'group:ict_director']);
    $routes->post('email-test/send', 'Staff\EmailTestController::sendTest', ['filter' => 'group:ict_director']);
    
    // Email Diagnostics routes (restricted to administrators)
    $routes->get('email-diagnostics', 'Staff\EmailDiagnosticsController::index', ['filter' => 'group:ict_director']);
    $routes->post('email-diagnostics/test-all', 'Staff\EmailDiagnosticsController::testAllNotifications', ['filter' => 'group:ict_director']);
    
    // Activity Logs routes (accessible to all authenticated staff)
    $routes->get('activity-logs', 'Staff\ActivityLogsController::index', ['filter' => 'auth']);
    $routes->get('activity-logs/export', 'Staff\ActivityLogsController::export', ['filter' => 'auth']);
});
