<?php
/**
 * Assign Button Component
 * Shows an "Assign" button for chairpersons to assign tasks to staff
 * 
 * Parameters:
 * - $requestId: The request ID
 * - $requestNo: The request number/reference
 * - $requestType: Type of request (id, repair, reset, account)
 */

$requestId = $requestId ?? 0;
$requestNo = $requestNo ?? '';
$requestType = $requestType ?? 'task';

// Check if user can assign
$user = auth()->user();
$canAssign = $user && ($user->inGroup('mit_chairperson') || $user->inGroup('mis_chairperson') || $user->inGroup('ict_director'));

if (!$canAssign) {
    return;
}
?>

<button type="button" 
    class="button small outline task-assign-btn" 
    data-request-id="<?= esc($requestId) ?>" 
    data-request-no="<?= esc($requestNo) ?>"
    data-request-type="<?= esc($requestType) ?>">
    Assign Task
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
            
            <label class="full">Assign To Staff Member *
                <select id="task-assign-staff" name="assigned_to_user_id" required>
                    <option value="">Loading staff...</option>
                </select>
                <small class="error" id="task-assign-staff-error" style="display:none;"></small>
            </label>
            
            <label class="full">Assignment Notes (Optional)
                <textarea id="task-assign-notes" name="assignment_notes" rows="4" maxlength="1000" placeholder="Provide context or special instructions..."></textarea>
                <small class="muted"><span id="task-assign-note-count">0</span>/1000 characters</small>
                <small class="error" id="task-assign-notes-error" style="display:none;"></small>
            </label>
            
            <div class="modal-footer full">
                <button type="button" class="button secondary" data-modal-close>Cancel</button>
                <button type="submit" class="button">Assign Task</button>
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

    // Load staff members
    function loadStaff() {
        return fetch('<?= base_url('staff/task-assignment/staff/available') ?>')
            .then(res => res.json())
            .then(data => {
                if (data.success && data.staff) {
                    staffSelect.innerHTML = '<option value="">Select staff member...</option>';
                    data.staff.forEach(staff => {
                        const option = document.createElement('option');
                        option.value = staff.user_id;
                        option.textContent = staff.username;
                        staffSelect.appendChild(option);
                    });
                } else {
                    staffSelect.innerHTML = '<option value="">No staff available</option>';
                    document.getElementById('task-assign-staff-error').textContent = 'No staff members available';
                    document.getElementById('task-assign-staff-error').style.display = 'block';
                }
            })
            .catch(err => {
                console.error('Failed to load staff:', err);
                staffSelect.innerHTML = '<option value="">Error loading staff</option>';
            });
    }

    // Open modal on button click
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('task-assign-btn') || e.target.closest('.task-assign-btn')) {
            const btn = e.target.classList.contains('task-assign-btn') ? e.target : e.target.closest('.task-assign-btn');
            const requestId = btn.dataset.requestId;
            const requestNo = btn.dataset.requestNo;
            const requestType = btn.dataset.requestType;

            document.getElementById('task-assign-request-id').value = requestId;
            document.getElementById('task-assign-request-type').value = requestType;
            document.getElementById('assign-modal-title').textContent = `Assign Task - ${requestNo}`;

            loadStaff();
            if (modal) modal.showModal();
        }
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
            const formData = new FormData(this);
            const data = Object.fromEntries(formData);

            // Keep request_type for the API
            // data already has request_type from the hidden field

            fetch('<?= base_url('staff/task-assignment/assign') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    '<?= csrf_header() ?>': '<?= csrf_hash() ?>'
                },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(result => {
                if (result.success) {
                    alert(result.message);
                    location.reload();
                } else {
                    alert(result.message || 'Assignment failed');
                }
            })
            .catch(err => {
                console.error('Assignment error:', err);
                alert('An error occurred while assigning the task');
            });
        });
    }
})();
</script>
<?php endif; ?>
