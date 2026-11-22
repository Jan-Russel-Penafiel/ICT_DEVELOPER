<?php
/**
 * Assign Button Component
 * Shows an "Assign" or "Reassign" button for chairpersons to assign tasks to staff
 * 
 * Parameters:
 * - $requestId: The request ID
 * - $requestNo: The request number/reference
 * - $requestType: Type of request (id, repair, reset, account)
 * - $isAssigned: (optional) Boolean indicating if already assigned
 */

$requestId = $requestId ?? 0;
$requestNo = $requestNo ?? '';
$requestType = $requestType ?? 'task';
$isAssigned = $isAssigned ?? false;
$assignmentLabel = $assignmentLabel ?? 'Task';

$taskManager = new \App\Services\TaskManagerService();
$taskTypeMap = [
    'id' => 'id_request',
    'repair' => 'repair_request',
    'replacement' => 'replacement',
    'reset' => 'reset',
    'account' => 'repair_request',
    'task' => 'repair_request',
];
$normalizedRequestType = $taskTypeMap[$requestType] ?? $requestType;
$statusChanged = $isAssigned && $taskManager->hasStatusChanged((int) $requestId, $normalizedRequestType);

// Check if user can assign
$user = auth()->user();
$canAssign = $user && ($user->inGroup('triads') || $user->inGroup('mit_chairperson') || $user->inGroup('mis_chairperson') || $user->inGroup('superstaff') || $user->inGroup('ict_director'));

if (!$canAssign) {
    return;
}

if ($statusChanged) {
    return;
}

$buttonText = ($isAssigned ? 'Reassign ' : 'Assign ') . $assignmentLabel;
?>

<button type="button" 
    class="button small <?= $isAssigned ? 'outline' : '' ?> task-assign-btn" 
    data-request-id="<?= esc($requestId) ?>" 
    data-request-no="<?= esc($requestNo) ?>"
    data-request-type="<?= esc($requestType) ?>"
    data-assignment-label="<?= esc($assignmentLabel) ?>"
    data-is-reassign="<?= $isAssigned ? 'true' : 'false' ?>">
    <?= $buttonText ?>
</button>

<?php if (!isset($GLOBALS['assign_modal_loaded'])): 
    $GLOBALS['assign_modal_loaded'] = true; 
?>
<!-- Assignment Modal (loaded once) -->
<dialog id="task-assign-modal" class="modal">
    <header class="modal-header">
        <h2 id="assign-modal-title">Assign Task</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close">×</button>
    </header>
    <div class="modal-body">
        <form id="task-assign-form" class="grid">
            <input type="hidden" id="task-assign-request-id" name="request_id">
            <input type="hidden" id="task-assign-request-type" name="request_type">
            
            <label class="full">Assign To <span id="task-assign-recipient-label">Staff Member *</span>
                <select id="task-assign-staff" name="assigned_to_user_id" required data-select2 data-placeholder="Select staff member...">
                    <option value="">Loading staff...</option>
                </select>
                <small class="error" id="task-assign-staff-error" style="display:none;"></small>
            </label>
            
            <label class="full">Assignment Notes (Optional)
                <textarea id="task-assign-notes" name="assignment_notes" rows="4" maxlength="1000" placeholder="Provide context or special instructions..."></textarea>
                <small class="muted"><span id="task-assign-note-count">0</span>/1000 characters</small>
                <small class="error" id="task-assign-notes-error" style="display:none;"></small>
            </label>

            <small class="error full" id="task-assign-form-error" style="display:none;color:var(--danger);"></small>
            
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button id="task-assign-submit" type="submit" class="button">Assign Staff</button>
            </div>
        </form>
    </div>
</dialog>

<script>
(function() {
    if (window.taskAssignInitialized) return;
    window.taskAssignInitialized = true;

    const modal = document.getElementById('task-assign-modal');
    const form = document.getElementById('task-assign-form');
    const staffSelect = document.getElementById('task-assign-staff');
    const notesTextarea = document.getElementById('task-assign-notes');
    const noteCount = document.getElementById('task-assign-note-count');
    const formError = document.getElementById('task-assign-form-error');
    const recipientLabel = document.getElementById('task-assign-recipient-label');
    const submitButton = document.getElementById('task-assign-submit');

    if (modal && modal.parentElement !== document.body) {
        document.body.appendChild(modal);
    }

    // Load staff members
    function loadStaff() {
        const staffError = document.getElementById('task-assign-staff-error');
        staffError.style.display = 'none';
        staffError.textContent = '';

        return fetch('<?= base_url('staff/task-assignment/staff/available') ?>')
            .then(res => res.json())
            .then(data => {
                if (data.success && Array.isArray(data.staff) && data.staff.length > 0) {
                    staffSelect.innerHTML = '<option value="">Select staff member...</option>';
                    data.staff.forEach(staff => {
                        const option = document.createElement('option');
                        option.value = staff.user_id;
                        // Use display_name if available, otherwise fallback to username
                        option.textContent = staff.display_name || staff.username;
                        staffSelect.appendChild(option);
                    });
                } else {
                    staffSelect.innerHTML = '<option value="">No eligible staff available</option>';
                    staffError.textContent = data.message || 'No eligible staff members are available for this request.';
                    staffError.style.display = 'block';
                }
            })
            .catch(err => {
                console.error('Failed to load staff:', err);
                staffSelect.innerHTML = '<option value="">Error loading staff</option>';
                staffError.textContent = 'Unable to load eligible staff. Please try again.';
                staffError.style.display = 'block';
            });
    }

    // Open modal on button click
    document.addEventListener('click', function(e) {
        const target = e.target instanceof Element ? e.target : null;
        const btn = target?.closest('.task-assign-btn');
        if (!btn || !modal) return;

        document.getElementById('task-assign-request-id').value = btn.dataset.requestId;
        document.getElementById('task-assign-request-type').value = btn.dataset.requestType;
        const assignmentLabel = btn.dataset.assignmentLabel || 'Task';
        const actionVerb = btn.dataset.isReassign === 'true' ? 'Reassign' : 'Assign';
        document.getElementById('assign-modal-title').textContent = `${actionVerb} ${assignmentLabel} - ${btn.dataset.requestNo}`;
        recipientLabel.textContent = assignmentLabel === 'Supervisor'
            ? 'MIT or MIS Chairperson *'
            : 'Staff Member *';
        submitButton.textContent = `${actionVerb} ${assignmentLabel}`;
        formError.style.display = 'none';
        formError.textContent = '';

        if (!modal.open) modal.showModal();
        loadStaff();
    });

    // Character count
    if (notesTextarea) {
        notesTextarea.addEventListener('input', function() {
            noteCount.textContent = this.value.length;
            if (this.value.length > 1000) {
                document.getElementById('task-assign-notes-error').textContent = 'Notes cannot exceed 1000 characters';
                document.getElementById('task-assign-notes-error').style.display = 'block';
            } else {
                document.getElementById('task-assign-notes-error').style.display = 'none';
            }
        });
    }

    // Submit form
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            if (form.dataset.submitting === 'true') return;

            form.dataset.submitting = 'true';
            const formSubmitButton = form.querySelector('button[type="submit"]');
            formSubmitButton.disabled = true;
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);

            // Map request types to expected backend format
            const typeMap = {
                'id': 'id_request',
                'repair': 'repair_request',
                'replacement': 'replacement',
                'reset': 'reset',
                'account': 'repair_request',
                'task': 'repair_request',
                'id_request': 'id_request',  // already correct
                'repair_request': 'repair_request'  // already correct
            };

            if (data.request_type && typeMap[data.request_type]) {
                data.request_type = typeMap[data.request_type];
            } else if (!data.request_type) {
                data.request_type = 'repair_request'; // default
            }

            console.log('Submitting assignment data:', data);

            fetch('<?= base_url('staff/task-assignment/assign') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    '<?= csrf_header() ?>': '<?= csrf_hash() ?>'
                },
                body: JSON.stringify(data)
            })
            .then(async res => {
                const responseText = await res.text();
                let result;

                try {
                    result = JSON.parse(responseText);
                } catch {
                    throw new Error(`Server returned an invalid response (HTTP ${res.status}).`);
                }

                if (!res.ok || !result.success) {
                    console.error('Server responded with error:', {
                        status: res.status,
                        message: result.message
                    });
                    throw new Error(result.message || `Server error (HTTP ${res.status}).`);
                }

                return result;
            })
            .then(result => {
                modal.close();
                const assignmentLabel = btn.dataset.assignmentLabel || 'Task';
                const successTitle = result.unchanged
                    ? (assignmentLabel === 'Supervisor' ? 'Supervisor Already Set' : 'Already Assigned')
                    : (assignmentLabel === 'Supervisor' ? 'Supervisor Route Saved!' : 'Task Assigned!');
                return ictSuccess(
                    successTitle,
                    result.message || 'Task assigned successfully!'
                ).then(() => location.reload());
            })
            .catch(err => {
                console.error('Assignment error:', err);
                formError.textContent = 'Could not assign task: ' + err.message;
                formError.style.display = 'block';
            })
            .finally(() => {
                form.dataset.submitting = 'false';
                formSubmitButton.disabled = false;
            });
        });
    }
})();
</script>
<?php endif; ?>
