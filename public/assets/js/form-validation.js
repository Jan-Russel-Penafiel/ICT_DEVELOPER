(() => {
    'use strict';

    const names = new Set(['first_name', 'last_name', 'middle_name', 'full_name', 'client_name',
        'requester_name', 'received_by', 'conforme_client_name']);
    const phones = new Set(['phone_number', 'contact_number', 'contact_no']);

    function validPhone(value) {
        const digits = value.replace(/\D/g, '').length;
        return value.length <= 30 && digits >= 3 && digits <= 15
            && /^\+?(?:\([0-9]+\)|[0-9])(?:[ .-]?(?:\([0-9]+\)|[0-9]))*$/.test(value);
    }

    function fieldError(field, fields) {
        const value = field.value.trim();
        const key = field.name;
        if (field.value && !/[^\s\p{Cf}]/u.test(value)) return 'Enter a value instead of only spaces.';
        if (key === 'password_confirm' && field.value !== fields.password?.value) return 'The passwords must match.';
        if (key === 'received_by' && fields.status?.value === 'released' && !value) return 'Enter the receiver’s name.';
        if (key === 'service_type_others_specify' && fields.service_type_others?.checked && !value) {
            return 'Specify the other type of service.';
        }
        if (!value) return '';
        if (field.maxLength > 0 && value.length > field.maxLength) return 'Use at most ' + field.maxLength + ' characters.';
        if (names.has(key) && !/^(?=.*\p{L})[\p{L}\p{M}\p{Zs}.'’ʼ‐‑-]+$/u.test(value)) {
            return 'Enter a name using letters, spaces, apostrophes, periods or hyphens.';
        }
        if (phones.has(key) && !validPhone(value)) return 'Enter a phone number with 3 to 15 digits.';
        if (key === 'contact' && !validPhone(value) && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            return 'Enter a valid contact email address or phone number.';
        }
        if (key === 'student_no' && !/^(?=.*[0-9])[a-zA-Z0-9][a-zA-Z0-9 ./_-]*$/.test(value)) {
            return 'Enter a student number such as 2026-00001.';
        }
        if (key === 'username' && !/^[\p{L}\p{M}\p{N} ._'-]+$/u.test(value)) {
            return 'Use letters, digits, spaces, periods, underscores, apostrophes or hyphens.';
        }
        if (key === 'account_email' && !/@sksu\.edu\.ph$/i.test(value)) return 'Use your @sksu.edu.ph email address.';
        if (key === 'email_domain' && !/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i.test(value)) {
            return 'Enter an email domain such as sksu.edu.ph, without @ or a URL.';
        }
        if (key === 'school_year') {
            const years = /^([1-9]\d{3})(?: *[-–/] *([1-9]\d{3}))?$/.exec(value);
            if (!years || Number(years[1]) >= 9999 || (years[2] && Number(years[2]) !== Number(years[1]) + 1)) {
                return 'Enter a school year such as 2026 or 2026-2027.';
            }
        }
        if (key === 'closes_at' && value <= fields.opens_at.value) return 'Closing time must be after opening time.';
        if (key === 'release_date' && value < fields.opens_at.value.slice(0, 10)) {
            return 'Release date cannot be earlier than the registration opening date.';
        }
        if (key === 'date_to' && value < fields.date_from.value) return 'The end date must be on or after the start date.';
        if (key === 'photo' && field.files.length) {
            const file = field.files[0];
            if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 5 * 1024 * 1024 || !file.size) {
                return 'Choose a non-empty JPG or PNG image up to 5 MB.';
            }
        }
        if (key === 'completed_ids' && field.files.length) {
            const file = field.files[0];
            if (!/\.(csv|xlsx)$/i.test(file.name) || !file.size || file.size > 1024 * 1024) {
                return 'Choose a non-empty CSV or XLSX file up to 1 MB.';
            }
        }
        if (key === 'google_form_url' && !/^https:\/\/(?:forms\.gle\/[A-Za-z0-9_-]+|docs\.google\.com\/forms\/(?:u\/[0-9]+\/)?d\/(?:e\/)?[A-Za-z0-9_-]+\/viewform)\/?(?:\?[A-Za-z0-9._%&=+/-]+)?$/.test(value)) {
            return 'Use the Google Forms responder link from forms.gle or docs.google.com.';
        }
        if (key === 'google_form_id' && !fields.google_form_url?.value.trim()) {
            return 'Enter the Google Forms responder link for this form ID.';
        }
        if (key === 'google_form_id' && !/^[A-Za-z0-9_-]{10,200}$/.test(value)
            && !/^https:\/\/docs\.google\.com\/forms\/(?:u\/[0-9]+\/)?d\/[A-Za-z0-9_-]{10,200}\/edit\/?(?:[?#]\S*)?$/.test(value)) {
            return 'Paste the Google Forms editor URL ending in /edit or the form ID between /d/ and /edit.';
        }
        if (['replacement_fee', 'acquisition_cost'].includes(key) && !/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/.test(value)) {
            return 'Enter an amount from 0 to 99,999,999.99 with up to two decimal places.';
        }
        if (key.startsWith('answers[') && field.type === 'number'
            && (value.length > 50 || !/^-?(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)$/.test(value))) {
            return 'Enter a number of up to 50 characters without an exponent.';
        }

        if (field.dataset.key === 'options') {
            const options = value.split(/\r?\n/).map(item => item.trim()).filter(Boolean);
            if (options.length > 30 || options.some(item => [...item].length > 100) || new Set(options).size !== options.length) {
                return 'Enter up to 30 distinct choices of up to 100 characters each.';
            }
        }
        return '';
    }

    // Capture before AJAX, confirmation dialogs and submit-button loading states.
    document.addEventListener('submit', event => {
        const form = event.target;
        const fields = form.elements;
        const categories = form.querySelectorAll('input[type="checkbox"][name^="service_type_"]:enabled');
        for (const field of fields) {
            if (!field.willValidate || !field.name || typeof field.value !== 'string') continue;
            const missingCategory = field === categories[0] && !Array.from(categories).some(input => input.checked);
            const message = missingCategory ? 'Select at least one type of service.' : fieldError(field, fields);
            if (!message) continue;

            event.preventDefault();
            event.stopImmediatePropagation();
            const details = field.closest('details');
            if (details) details.open = true;
            field.setCustomValidity(message);
            field.reportValidity();
            // Re-evaluate dependent fields on the next submit, even after a modal reset.
            field.setCustomValidity('');
            return;
        }
    }, true);
})();
