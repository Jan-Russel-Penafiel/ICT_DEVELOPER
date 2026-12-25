<div class="filter-print-controls">
    <label for="<?= esc($prefix) ?>completed-filter" class="filter-label">
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
        </svg>
        <select id="<?= esc($prefix) ?>completed-filter" class="filter-dropdown" aria-label="Report period">
            <option value="all" <?= $dateFilter === 'all' ? 'selected' : '' ?>><?= $prefix === '' ? 'All Completed' : 'All ID Tasks' ?></option>
            <option value="daily" <?= $dateFilter === 'daily' ? 'selected' : '' ?>>By Date</option>
            <option value="weekly" <?= $dateFilter === 'weekly' ? 'selected' : '' ?>>By Week</option>
            <option value="monthly" <?= $dateFilter === 'monthly' ? 'selected' : '' ?>>By Month</option>
        </select>
    </label>

    <div class="date-picker-container" style="display: none;">
        <input type="date" aria-label="Report date" id="<?= esc($prefix) ?>day-picker" class="date-picker-input" />
    </div>

    <!-- Week Picker (shown when 'By Week' is selected) -->
    <div id="<?= esc($prefix) ?>week-picker-container" class="date-picker-container" style="display: none;">
        <label for="<?= esc($prefix) ?>week-picker" class="filter-label">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <input type="week" aria-label="Report week" id="<?= esc($prefix) ?>week-picker" class="date-picker-input" />
        </label>
    </div>

    <!-- Month Picker (shown when 'By Month' is selected) -->
    <div id="<?= esc($prefix) ?>month-picker-container" class="date-picker-container" style="display: none;">
        <label for="<?= esc($prefix) ?>month-picker" class="filter-label">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <input type="month" aria-label="Report month" id="<?= esc($prefix) ?>month-picker" class="date-picker-input" />
        </label>
    </div>

    <button type="button" id="<?= esc($prefix) ?>print-completed-tasks" class="button small outline print-btn" <?= ! empty($disabled) ? 'disabled' : '' ?>>
        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
        </svg>
        Print
    </button>
</div>
