<?= $this->extend('layouts/base') ?>

<?= $this->section('content') ?>

<?php
$notifications = $notifications ?? [];
$pager = $pager ?? null;
$isTriadsUser = auth()->user()->inGroup('triads');
$isRequester = auth()->user()->inGroup('requester');
$notificationBase = $isRequester ? 'client/notifications' : 'staff/notifications';
?>

<header class="page-heading">
    <div>
        <h1>Notifications</h1>
        <p class="muted">Stay updated on new requests, task assignments, and status changes.</p>
    </div>
    <div class="notification-page-actions">
        <button type="button" class="button secondary" id="enable-desktop-notifications">
            Enable Desktop Alerts
        </button>
    </div>
</header>

<?php if (empty($notifications)): ?>
    <div class="panel" style="text-align: center; padding: 60px 24px;">
        <svg style="width: 64px; height: 64px; margin: 0 auto 20px; opacity: 0.3;" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <path d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <h2 style="margin: 0 0 8px; font-size: 18px; color: var(--ink);">No notifications yet</h2>
        <p class="muted" style="margin: 0;">You'll see notifications here when requests are submitted, tasks are assigned, or updates are made.</p>
    </div>
<?php else: ?>
    <section class="table-workspace">
        <?= view('components/table_toolbar', [
            'tableId' => 'notifications-table',
            'title' => 'Notifications',
            'count' => count($notifications),
            'searchPlaceholder' => 'Search notifications',
            'leadingToolbar' => '<button type="button" class="button" id="mark-all-read">Mark All as Read</button>',
        ]) ?>
        <div class="table-wrap">
            <table id="notifications-table" class="data-table">
                <thead>
                    <tr>
                        <th style="width: 60px;"></th>
                        <th>Notification</th>
                        <th style="width: 180px;">Date</th>
                        <th style="width: 100px;">Status</th>
                        <th style="width: 80px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notifications as $notification): ?>
                        <?php
                        $iconClass = 'fa-info-circle';
                        $iconColor = '#6b7280';
                        
                        if ($notification['type'] === 'assignment' || $notification['type'] === 'task_routed') {
                            $iconClass = 'fa-tasks';
                            $iconColor = '#0d6efd';
                        } elseif ($notification['type'] === 'status_update') {
                            $iconClass = 'fa-sync-alt';
                            $iconColor = '#f59e0b';
                        } elseif ($notification['type'] === 'new_request') {
                            $iconClass = 'fa-inbox';
                            $iconColor = '#087b43';
                        }
                        
                        $data = json_decode($notification['data'] ?? '{}', true);
                        if ($isRequester) {
                            $requestType = match ($notification['request_type'] ?? null) {
                                'reset' => 'reset_request',
                                'repair' => 'repair_request',
                                default => $notification['request_type'] ?? 'repair_request',
                            };
                            $requestId = (int) ($notification['request_id'] ?? 0);
                            $requestUrl = site_url('client/requests');
                            if ($requestId > 0) {
                                $requestUrl .= '?highlight=' . rawurlencode($requestType . '-' . $requestId);
                            }
                        }
                        ?>
                        <tr class="<?= !$notification['is_read'] ? 'notification-unread' : '' ?> notification-clickable" 
                            data-notification-id="<?= esc($notification['id']) ?>"
                            data-request-id="<?= esc($notification['request_id']) ?>"
                            data-request-type="<?= esc($notification['request_type'] ?? 'repair_request') ?>"
                            data-notification-type="<?= esc($notification['type']) ?>"
                            data-triads-user="<?= $isTriadsUser ? '1' : '0' ?>"
                            style="cursor: pointer;">
                            <td style="text-align: center;">
                                <i class="fas <?= $iconClass ?>" style="font-size: 20px; color: <?= $iconColor ?>;"></i>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 6px;">
                                    <span class="chip" style="font-size: 10px; padding: 2px 6px; text-transform: uppercase;">
                                        <?= esc(str_replace('_', ' ', $notification['type'])) ?>
                                    </span>
                                    <?php if (!$notification['is_read']): ?>
                                        <span style="display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; background: #dc3545; color: #fff; font-size: 10px; font-weight: 700;">NEW</span>
                                    <?php endif; ?>
                                </div>
                                <div class="row-main" style="margin-bottom: 4px;">
                                    <?php if ($isRequester): ?>
                                        <a class="client-request-link" href="<?= esc($requestUrl, 'attr') ?>"><?= esc($notification['display_message'] ?? $notification['message']) ?></a>
                                    <?php else: ?>
                                        <?= esc($notification['display_message'] ?? $notification['message']) ?>
                                    <?php endif ?>
                                </div>
                                <?php if (!empty($data)): ?>
                                    <div class="row-detail" style="margin-top: 6px;">
                                        <?php if (isset($data['assignment_notes']) && !empty($data['assignment_notes'])): ?>
                                            <strong>Notes:</strong> <?= esc($data['assignment_notes']) ?><br>
                                        <?php endif; ?>
                                        <?php if (isset($data['status_notes']) && !empty($data['status_notes'])): ?>
                                            <strong>Update Notes:</strong> <?= esc($data['status_notes']) ?><br>
                                        <?php endif; ?>
                                        <?php if (isset($data['notes']) && !empty($data['notes'])): ?>
                                            <strong>Notes:</strong> <?= esc($data['notes']) ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= esc(format_manila_datetime($notification['created_at'])) ?>
                            </td>
                            <td>
                                <?php if (!$notification['is_read']): ?>
                                    <span class="chip" style="background: #fef3c7; color: #92400e;">Unread</span>
                                <?php else: ?>
                                    <span class="muted" style="font-size: 12px;">
                                        <i class="fas fa-check-circle" style="color: #10b981;"></i> Read
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <?php if (!$notification['is_read']): ?>
                                        <button type="button" 
                                                class="button small outline mark-read-btn"
                                                data-notification-id="<?= esc($notification['id']) ?>"
                                                title="Mark as read">
                                            Mark read
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Pagination -->
    <?php if ($pager && $pager->getPageCount() > 1): ?>
        <div style="margin-top: 24px; display: flex; justify-content: center;">
            <?= $pager->links() ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<style <?= csp_style_nonce() ?>>
/* Notification-specific styling */
.notification-page-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 12px;
}

#enable-desktop-notifications:disabled {
    cursor: not-allowed;
    opacity: .7;
}

.notification-unread {
    background-color: #f8f9fa;
    border-left: 3px solid #0d6efd;
}

.notification-unread:hover {
    background-color: #f0f2f5 !important;
}

.notification-clickable {
    cursor: pointer;
    transition: background-color 0.2s ease;
}

.notification-clickable:hover {
    background-color: #f3f4f6 !important;
}

.client-request-link {
    color: inherit;
    font-weight: inherit;
    text-decoration: none;
}

.client-request-link:hover,
.client-request-link:focus-visible {
    text-decoration: underline;
}

@media (max-width: 850px) {
    .notification-page-actions {
        justify-content: flex-start;
    }
}
</style>

<script <?= csp_script_nonce() ?>>
document.addEventListener('DOMContentLoaded', function() {
    const desktopNotificationButton = document.getElementById('enable-desktop-notifications');

    function updateDesktopNotificationControls() {
        if (!('Notification' in window)) {
            desktopNotificationButton.disabled = true;
            desktopNotificationButton.textContent = 'Desktop Alerts Unsupported';
            return;
        }

        if (Notification.permission === 'granted') {
            desktopNotificationButton.disabled = true;
            desktopNotificationButton.textContent = 'Desktop Alerts Enabled';
        } else if (Notification.permission === 'denied') {
            desktopNotificationButton.disabled = true;
            desktopNotificationButton.textContent = 'Desktop Alerts Blocked';
        } else {
            desktopNotificationButton.disabled = false;
            desktopNotificationButton.textContent = 'Enable Desktop Alerts';
        }
    }

    async function requestDesktopNotificationPermission() {
        desktopNotificationButton.disabled = true;
        try {
            await Notification.requestPermission();
            updateDesktopNotificationControls();
            if (Notification.permission === 'granted') {
                window.dispatchEvent(new Event('ict:desktop-notifications-enabled'));
            }
        } catch (error) {
            desktopNotificationButton.disabled = false;
            console.error('Failed to request desktop notification permission:', error);
        }
    }

    updateDesktopNotificationControls();

    desktopNotificationButton.addEventListener('click', function() {
        if ('Notification' in window && Notification.permission === 'default') {
            requestDesktopNotificationPermission();
        } else {
            updateDesktopNotificationControls();
        }
    });

    // Mark single notification as read
    document.querySelectorAll('.mark-read-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.stopPropagation(); // Prevent row click
            const notificationId = this.dataset.notificationId;
            markAsRead(notificationId);
        });
    });

    // Mark all notifications as read
    const markAllBtn = document.getElementById('mark-all-read');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', function() {
            ictConfirm({
                title: 'Mark All as Read?',
                text: 'Mark all notifications as read?',
                icon: 'question',
                confirmButtonText: 'Yes, Mark All'
            }).then((result) => {
                if (result.isConfirmed) {
                    markAllAsRead();
                }
            });
        });
    }

    function markAsRead(notificationId, callback) {
        const formData = new FormData();
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
        
        fetch(`<?= site_url($notificationBase) ?>/${notificationId}/mark-read`, {
            method: 'POST',
            keepalive: true,
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Find the row
                const row = document.querySelector(`tr[data-notification-id="${notificationId}"]`);
                if (row) {
                    // Remove unread styling
                    row.classList.remove('notification-unread');
                    row.style.background = '';
                    row.style.borderLeft = '';
                    
                    // Update status cell (cells[3])
                    const statusCell = row.cells[3];
                    if (statusCell) {
                        statusCell.innerHTML = '<span class="muted" style="font-size: 12px;"><i class="fas fa-check-circle" style="color: #10b981;"></i> Read</span>';
                    }
                    
                    // Remove action button (cells[4])
                    const actionCell = row.cells[4];
                    if (actionCell) {
                        actionCell.querySelector('.row-actions').innerHTML = '';
                    }
                    
                    // Remove NEW badge
                    const newBadge = row.querySelector('span[style*="background: #dc3545"]');
                    if (newBadge) {
                        newBadge.remove();
                    }
                }
                
                // Update notification count in navbar
                updateNotificationCount();
                
                // Call callback if provided
                if (callback) {
                    callback();
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (window.ictNotify) {
                window.ictNotify({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to mark notification as read'
                });
            }
        });
    }

    function markAllAsRead() {
        const formData = new FormData();
        formData.append('<?= csrf_token() ?>', '<?= csrf_hash() ?>');
        
        fetch('<?= site_url($notificationBase . '/mark-all-read') ?>', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Reload page to show updated state
                location.reload();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            if (window.ictNotify) {
                window.ictNotify({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to mark all notifications as read'
                });
            }
        });
    }

    function updateNotificationCount() {
        fetch('<?= site_url($notificationBase . '/unread-count') ?>', {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const badge = document.querySelector('.notification-badge');
                if (badge) {
                    if (data.count > 0) {
                        badge.textContent = data.count > 99 ? '99+' : data.count;
                        badge.style.display = 'inline-block';
                    } else {
                        badge.style.display = 'none';
                    }
                }
            }
        })
        .catch(error => console.error('Failed to fetch notification count:', error));
    }
    
    document.querySelectorAll('.notification-clickable').forEach(row => {
        row.addEventListener('click', event => handleNotificationClick(row, event));
    });

    function handleNotificationClick(row, event) {
        // Don't navigate if clicking the button
        if (event.target.closest('.mark-read-btn')) {
            return;
        }
        
        const notificationId = row.dataset.notificationId;
        const requestId = row.dataset.requestId;
        const requestType = row.dataset.requestType;
        const isRead = !row.classList.contains('notification-unread');
        const notificationType = row.dataset.notificationType;

        const clientLink = row.querySelector('.client-request-link');
        if (clientLink) {
            // Keep native link and keyboard navigation independent of the read update.
            if (!isRead) markAsRead(notificationId);
            if (!clientLink.contains(event.target)) window.location.assign(clientLink.href);
            return;
        }
        
        // Determine the URL based on request type
        let targetUrl = '';
        
        const isTriadsNewRequest = notificationType === 'new_request' && row.dataset.triadsUser === '1';
        if (isTriadsNewRequest) {
            const triadsRequestType = {
                reset_request: 'reset',
                repair: 'repair_request'
            }[requestType] || requestType;
            const triadsPanelByRequestType = {
                id_request: 'ids',
                replacement: 'replacements',
                reset: 'resets',
                repair_request: 'services',
                institutional_email_request: 'email'
            };
            const panel = triadsPanelByRequestType[triadsRequestType] || 'ids';
            targetUrl = '<?= site_url('staff/triads/requests') ?>?highlight='
                + encodeURIComponent(requestId)
                + '&highlight_type=' + encodeURIComponent(triadsRequestType)
                + '#triads-panel-' + panel;
        } else if (requestType === 'repair_request') {
            targetUrl = '<?= site_url('staff/repairs') ?>';
        } else if (requestType === 'id_request') {
            targetUrl = '<?= site_url('staff/ids') ?>';
        } else if (requestType === 'replacement') {
            targetUrl = '<?= site_url('staff/replacements') ?>';
        } else if (requestType === 'reset') {
            targetUrl = '<?= site_url('staff/resets') ?>';
        } else {
            // Default to my tasks
            targetUrl = '<?= site_url('staff/my-task') ?>';
        }
        
        // Add request ID as query parameter for highlighting
        if (requestId && !isTriadsNewRequest) {
            targetUrl += '?highlight=' + encodeURIComponent(requestId);
        }
        
        // Mark as read first if unread, then navigate
        if (!isRead) {
            markAsRead(notificationId, function() {
                window.location.href = targetUrl;
            });
        } else {
            window.location.href = targetUrl;
        }
    }
});
</script>

<?= $this->endSection() ?>
