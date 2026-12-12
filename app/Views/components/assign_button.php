<?php
/**
 * Assign Button Component
 * Shows assignment actions for Triads, MIT/MIS chiefs, and SuperStaff.
 * 
 * Parameters:
 * - $requestId: The request ID
 * - $requestNo: The request number/reference
 * - $requestType: Type of request, including repair and institutional email requests
 * - $isAssigned: (optional) Boolean indicating if already assigned
 * - $assignmentLabel: (optional) Label shown on the button (e.g. 'Supervisor')
 * - $riskLevel: (optional) Current risk level ('high', 'low', null)
 */

$requestId = $requestId ?? 0;
$requestNo = $requestNo ?? '';
$requestType = $requestType ?? 'task';
$isAssigned = $isAssigned ?? false;
$assignmentLabel = $assignmentLabel ?? 'Supervisor';
$riskLevel = $riskLevel ?? null;
$isSupervisorAssigned = $isSupervisorAssigned ?? ($assignmentLabel === 'Supervisor' && $isAssigned);
$staffAssignmentAction = $staffAssignmentAction ?? 'assign_staff';

// Chiefs can assign unassigned requests to staff under their supervision.
$user = auth()->user();
$isTriads = $user && $user->inGroup('triads');
$isDepartmentChief = $user && $user->inGroup('chief_ict', 'chief_mis');
$isSuperStaff = $user && $user->inGroup('superstaff');
$isHighRiskSupervisorFlow = $isSuperStaff && $riskLevel === 'high';

if (($isDepartmentChief && ! $isTriads) || ($isSuperStaff && ! $isHighRiskSupervisorFlow)) {
    if ($isAssigned && ! $isSuperStaff) {
        return;
    }
    ?>
    <button type="button"
        class="button small task-staff-assign-btn"
        data-request-id="<?= esc($requestId) ?>"
        data-request-no="<?= esc($requestNo) ?>"
        data-request-type="<?= esc($requestType) ?>"
        data-assignment-action="<?= esc($staffAssignmentAction) ?>"
        data-assigned="<?= $isAssigned ? 'true' : 'false' ?>">
        <?= $isSuperStaff && $isAssigned ? 'Reroute Staff' : 'Assign Staff' ?>
    </button>

    <?php if (! isset($GLOBALS['staff_assign_modal_loaded'])):
        $GLOBALS['staff_assign_modal_loaded'] = true;
    ?>
    <dialog id="staff-task-assign-modal" class="modal">
        <header class="modal-header">
            <h2 id="staff-task-assign-title">Assign request to staff</h2>
            <button type="button" class="modal-close" data-staff-assign-close aria-label="Close assignment dialog">×</button>
        </header>
        <div class="modal-body">
            <form id="staff-task-assign-form" class="grid">
                <input type="hidden" name="request_id">
                <input type="hidden" name="request_type">
                <input type="hidden" name="action" value="assign_staff">
                <label class="full">Staff member *
                    <select name="assigned_to_user_id" required>
                        <option value="">Loading staff...</option>
                    </select>
                </label>
                <label class="full">Assignment notes (optional)
                    <textarea name="assignment_notes" rows="4" maxlength="1000" placeholder="Provide context or instructions..."></textarea>
                </label>
                <small class="error full" data-staff-assign-error style="display:none;color:var(--danger);"></small>
                <div class="modal-footer full">
                    <button type="button" class="button secondary" data-staff-assign-close>Cancel</button>
                    <button type="submit" class="button">Assign task</button>
                </div>
            </form>
        </div>
    </dialog>

    <script <?= csp_script_nonce() ?>>
    (function() {
        if (window.staffTaskAssignInitialized) return;
        window.staffTaskAssignInitialized = true;
        const noAvailableStaffMessage = <?= json_encode(
            $isSuperStaff
                ? 'No eligible MIS or MIT staff members are available.'
                : 'No eligible staff members are assigned under your supervision.'
        ) ?>;

        const modal = document.getElementById('staff-task-assign-modal');
        const form = document.getElementById('staff-task-assign-form');
        const staffSelect = form.querySelector('[name="assigned_to_user_id"]');
        const errorMessage = form.querySelector('[data-staff-assign-error]');
        const submitButton = form.querySelector('button[type="submit"]');

        if (modal.parentElement !== document.body) {
            document.body.appendChild(modal);
        }

        async function loadStaff() {
            staffSelect.innerHTML = '<option value="">Loading staff...</option>';
            const response = await fetch('<?= site_url('staff/task-assignment/staff/available') ?>');
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Unable to load staff members.');
            }

            staffSelect.innerHTML = '<option value="">Select a staff member...</option>';
            result.staff.forEach(function(staff) {
                const option = document.createElement('option');
                option.value = staff.user_id;
                option.textContent = staff.display_name || staff.full_name || staff.username;
                staffSelect.appendChild(option);
            });
            if (result.staff.length === 0) {
                throw new Error(noAvailableStaffMessage);
            }
        }

        document.addEventListener('click', function(event) {
            const target = event.target instanceof Element ? event.target : null;
            const button = target ? target.closest('.task-staff-assign-btn') : null;
            if (button) {
                form.elements.request_id.value = button.dataset.requestId;
                form.elements.request_type.value = button.dataset.requestType;
                form.elements.action.value = button.dataset.assignmentAction || 'assign_staff';
                document.getElementById('staff-task-assign-title').textContent =
                    (button.dataset.assigned === 'true' ? 'Reroute request ' : 'Assign request ')
                    + button.dataset.requestNo + ' to staff';
                submitButton.textContent = button.dataset.assigned === 'true' ? 'Reroute task' : 'Assign task';
                errorMessage.style.display = 'none';
                staffSelect.innerHTML = '<option value="">Loading staff...</option>';
                modal.showModal();
                loadStaff().catch(function(error) {
                    staffSelect.innerHTML = '<option value="">No staff available</option>';
                    errorMessage.textContent = error.message;
                    errorMessage.style.display = 'block';
                });
            }
            if (target && target.closest('[data-staff-assign-close]')) {
                modal.close();
            }
        });

        form.addEventListener('submit', async function(event) {
            event.preventDefault();
            if (form.dataset.submitting === 'true') return;

            form.dataset.submitting = 'true';
            submitButton.disabled = true;
            errorMessage.style.display = 'none';
            const formData = new FormData(form);
            const payload = Object.fromEntries(formData);

            try {
                const response = await fetch('<?= site_url('staff/task-assignment/assign') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        '<?= csrf_header() ?>': '<?= csrf_hash() ?>'
                    },
                    body: JSON.stringify(payload)
                });
                const result = await response.json();
                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Unable to assign this request.');
                }

                modal.close();
                await ictSuccess('Assignment updated!', result.message || 'The task assignment was updated successfully.');
                location.reload();
            } catch (error) {
                errorMessage.textContent = error.message;
                errorMessage.style.display = 'block';
            } finally {
                form.dataset.submitting = 'false';
                submitButton.disabled = false;
            }
        });
    })();
    </script>
    <?php endif;
    return;
}

if (! $isTriads && ! $isHighRiskSupervisorFlow) {
    return;
}

$hasAssignmentForStatusCheck = $isAssigned || $isSupervisorAssigned;
if ($isHighRiskSupervisorFlow) {
    $isAssigned = $isSupervisorAssigned;
    $assignmentLabel = 'Supervisor';
}

$taskManager = new \App\Services\TaskManagerService();
$taskTypeMap = [
    'id' => 'id_request',
    'repair' => 'repair_request',
    'replacement' => 'replacement',
    'reset' => 'reset',
    'institutional_email_request' => 'institutional_email_request',
    'account' => 'repair_request',
    'task' => 'repair_request',
];
$normalizedRequestType = $taskTypeMap[$requestType] ?? $requestType;
$statusChanged = ($isAssigned || ($isHighRiskSupervisorFlow && $hasAssignmentForStatusCheck))
    && $taskManager->hasStatusChanged((int) $requestId, $normalizedRequestType);

if ($statusChanged) {
    return;
}

// Determine button text based on current risk level
$isLowRisk = $riskLevel === 'low';
$buttonText = $isLowRisk
    ? 'Mark Risk'
    : ($riskLevel === 'high' && $isAssigned
        ? 'Reroute Supervisor'
        : (($isAssigned ? 'Reassign ' : 'Assign ') . $assignmentLabel));
$buttonClass = $isLowRisk ? 'outline' : '';
?>
<button type="button" 
    class="button small <?= $buttonClass ?> task-assign-btn" 
    data-request-id="<?= esc($requestId) ?>" 
    data-request-no="<?= esc($requestNo) ?>"
    data-request-type="<?= esc($requestType) ?>"
    data-assignment-label="<?= esc($assignmentLabel) ?>"
    data-risk-level="<?= esc($riskLevel ?? '') ?>"
    data-is-reassign="<?= $isAssigned ? 'true' : 'false' ?>">
    <?= esc($buttonText) ?>
</button>

<?php if (!isset($GLOBALS['assign_modal_loaded'])): 
    $GLOBALS['assign_modal_loaded'] = true; 
?>
<!-- Assignment / Mark Risk Modal (loaded once) -->
<dialog id="task-assign-modal" class="modal">
    <header class="modal-header">
        <h2 id="assign-modal-title">Mark Risk / Assign Supervisor</h2>
        <button type="button" class="modal-close" data-modal-close aria-label="Close task assignment dialog">×</button>
    </header>
    <div class="modal-body">
        <form id="task-assign-form" class="grid">
            <input type="hidden" id="task-assign-request-id" name="request_id">
            <input type="hidden" id="task-assign-request-type" name="request_type">
            <input type="hidden" id="task-assign-action" name="action">
            <input type="hidden" id="task-assign-risk-level" name="risk_level">
            
            <!-- Risk Level (always required) -->
            <label class="full">Risk Level *
                <select id="task-assign-risk" name="risk_level" required>
                    <option value="">Select risk level...</option>
                    <option value="high">High Risk</option>
                    <option value="low">Low Risk</option>
                </select>
                <small class="muted">High Risk requests must be assigned to a Superuser / MIT-Chief - Management Information System.</small>
            </label>
            
            <!-- Assign To (only shown for High Risk) -->
            <div id="task-assign-assign-to-group">
                <label class="full">Assign To <span id="task-assign-recipient-label">Supervisor *</span>
                    <select id="task-assign-staff" name="assigned_to_user_id" data-select2 data-placeholder="Select supervisor...">
                        <option value="">Loading supervisors...</option>
                    </select>
                    <small class="error" id="task-assign-staff-error" style="display:none;"></small>
                </label>
            </div>
            
            <!-- Assignment Notes (only shown for High Risk) -->
            <div id="task-assign-notes-group">
                <label class="full">Assignment Notes (Optional)
                    <textarea id="task-assign-notes" name="assignment_notes" rows="4" maxlength="1000" placeholder="Provide context or special instructions..."></textarea>
                    <small class="muted"><span id="task-assign-note-count">0</span>/1000 characters</small>
                    <small class="error" id="task-assign-notes-error" style="display:none;"></small>
                </label>
            </div>

            <small class="error full" id="task-assign-form-error" style="display:none;color:var(--danger);"></small>
            
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button id="task-assign-submit" type="submit" class="button">Assign Supervisor</button>
            </div>
        </form>
    </div>
</dialog>

<style <?= csp_style_nonce() ?>>
/* Hide groups via JS toggling */
#task-assign-assign-to-group.hidden,
#task-assign-notes-group.hidden {
    display: none !important;
}

#task-assign-form {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}

#task-assign-assign-to-group,
#task-assign-notes-group,
#task-assign-assign-to-group label,
#task-assign-notes-group label {
    width: 100%;
    min-width: 0;
}

#task-assign-assign-to-group .select2-container {
    max-width: 100%;
    min-width: 0;
}

#task-assign-staff + .select2-container .select2-selection__rendered {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

@media (max-width: 520px) {
    #task-assign-form {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>

<script <?= csp_script_nonce() ?>>
(function() {
    if (window.taskAssignInitialized) return;
    window.taskAssignInitialized = true;

    const modal = document.getElementById('task-assign-modal');
    const form = document.getElementById('task-assign-form');
    const staffSelect = document.getElementById('task-assign-staff');
    const riskSelect = document.getElementById('task-assign-risk');
    const riskLevelInput = document.getElementById('task-assign-risk-level');
    const actionInput = document.getElementById('task-assign-action');
    const notesGroup = document.getElementById('task-assign-notes-group');
    const assignToGroup = document.getElementById('task-assign-assign-to-group');
    const notesTextarea = document.getElementById('task-assign-notes');
    const noteCount = document.getElementById('task-assign-note-count');
    const formError = document.getElementById('task-assign-form-error');
    const recipientLabel = document.getElementById('task-assign-recipient-label');
    const submitButton = document.getElementById('task-assign-submit');
    const modalTitle = document.getElementById('assign-modal-title');

    if (modal && modal.parentElement !== document.body) {
        document.body.appendChild(modal);
    }

    let activeBtn = null;

    // Load staff members (filtered by risk level when High Risk)
    function loadStaff() {
        const staffError = document.getElementById('task-assign-staff-error');
        staffError.style.display = 'none';
        staffError.textContent = '';

        const riskLevel = riskSelect ? riskSelect.value : '';
        const url = new URL('<?= site_url('staff/task-assignment/staff/available') ?>', window.location.origin);
        if (riskLevel) {
            url.searchParams.set('risk_level', riskLevel);
        }

        return fetch(url)
            .then(res => res.json())
            .then(data => {
                if (data.success && Array.isArray(data.staff) && data.staff.length > 0) {
                    staffSelect.innerHTML = '<option value="">Select supervisor...</option>';
                    data.staff.forEach(staff => {
                        const option = document.createElement('option');
                        option.value = staff.user_id;
                        option.textContent = staff.display_name || staff.full_name || 'Unknown staff member';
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

    // Toggle UI based on selected risk level
    function toggleRiskUI() {
        const risk = riskSelect ? riskSelect.value : '';
        const isHigh = risk === 'high';
        const isLow = risk === 'low';

        // Show/hide Assign To + Notes for High Risk only
        if (assignToGroup) {
            assignToGroup.classList.toggle('hidden', !isHigh);
        }
        if (notesGroup) {
            notesGroup.classList.toggle('hidden', !isHigh);
        }

        // Make staff required only for High Risk
        if (staffSelect) {
            staffSelect.required = isHigh;
        }
        if (notesTextarea) {
            notesTextarea.required = isHigh;
        }

        // Update button text
        if (submitButton) {
            const isReassign = activeBtn && activeBtn.dataset.isReassign === 'true';
            submitButton.textContent = isHigh
                ? (isReassign ? 'Reroute Supervisor' : 'Assign Supervisor')
                : 'Mark Risk';
        }
        if (modalTitle) {
            const isReassign = activeBtn && activeBtn.dataset.isReassign === 'true';
            modalTitle.textContent = isHigh
                ? (isReassign ? 'Reroute Supervisor — High Risk' : 'Assign Supervisor — High Risk')
                : 'Mark Risk — Low Risk';
        }

        // Reload staff list when risk changes (High adds Superusers)
        if (isHigh) {
            loadStaff();
        } else {
            staffSelect.innerHTML = '<option value="">Not required for Low Risk</option>';
        }
    }

    // Open modal on button click
    document.addEventListener('click', function(e) {
        const target = e.target instanceof Element ? e.target : null;
        const btn = target ? target.closest('.task-assign-btn') : null;
        if (!btn || !modal) return;
        activeBtn = btn;

        document.getElementById('task-assign-request-id').value = btn.dataset.requestId;
        document.getElementById('task-assign-request-type').value = btn.dataset.requestType;
        if (riskLevelInput) {
            riskLevelInput.value = btn.dataset.riskLevel || '';
        }
        if (riskSelect) {
            riskSelect.value = btn.dataset.riskLevel || '';
        }

        toggleRiskUI();

        const assignmentLabel = btn.dataset.assignmentLabel || 'Supervisor';
        const isReassign = btn.dataset.isReassign === 'true';
        const actionVerb = isReassign ? 'Reassign' : 'Assign';
        recipientLabel.textContent = assignmentLabel === 'Supervisor' ? 'Supervisor *' : 'Staff Member *';
        formError.style.display = 'none';
        formError.textContent = '';

        if (!modal.open) modal.showModal();
        if (riskSelect.value === 'high') loadStaff();
    });

    // Re-evaluate UI when risk level changes
    if (riskSelect) {
        riskSelect.addEventListener('change', toggleRiskUI);
    }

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

            const risk = riskSelect ? riskSelect.value : '';
            if (!risk) {
                formError.textContent = 'Please select a risk level.';
                formError.style.display = 'block';
                return;
            }

            // For Low Risk, staff assignment is not required
            if (risk === 'low' && staffSelect) {
                staffSelect.value = '';
            }
            if (risk !== 'high' && staffSelect && staffSelect.required === false && !staffSelect.value) {
                // skip staff validation for low risk
            } else if (risk === 'high' && !staffSelect.value) {
                formError.textContent = 'Please select a supervisor for High Risk requests.';
                formError.style.display = 'block';
                return;
            }

            form.dataset.submitting = 'true';
            const formSubmitButton = form.querySelector('button[type="submit"]');
            formSubmitButton.disabled = true;
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);

            // Set action based on risk
            data.action = risk === 'high' ? 'assign_supervisor' : 'mark_risk';

            // Map request types
            const typeMap = {
                'id': 'id_request',
                'repair': 'repair_request',
                'replacement': 'replacement',
                'reset': 'reset',
                'institutional_email_request': 'institutional_email_request',
                'account': 'repair_request',
                'task': 'repair_request',
                'id_request': 'id_request',
                'repair_request': 'repair_request'
            };
            if (data.request_type && typeMap[data.request_type]) {
                data.request_type = typeMap[data.request_type];
            } else if (!data.request_type) {
                data.request_type = 'repair_request';
            }

            // Remove assigned_to_user_id for low risk (not needed)
            if (risk === 'low') {
                delete data.assigned_to_user_id;
            }

            console.log('Submitting risk/assignment data:', data);

            fetch('<?= site_url('staff/task-assignment/assign') ?>', {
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
                } catch (err) {
                    throw new Error('Server returned an invalid response (HTTP ' + res.status + ').');
                }
                if (!res.ok || !result.success) {
                    throw new Error(result.message || 'Server error (HTTP ' + res.status + ').');
                }
                return result;
            })
            .then(result => {
                modal.close();
                return ictSuccess(
                    result.action === 'mark_risk' ? 'Risk Marked!' : 'Supervisor Assignment Updated!',
                    result.message || 'Operation completed successfully!'
                ).then(() => location.reload());
            })
            .catch(err => {
                console.error('Assignment error:', err);
                formError.textContent = 'Could not complete action: ' + err.message;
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
