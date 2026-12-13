/**
 * SweetAlert2 Wrapper for ICT-IOMS
 * Provides consistent alert/notification styling across the application
 */

const originalAlert = window.alert.bind(window);
const originalConfirm = window.confirm.bind(window);

window.ictAlert = function(options) {
    if (!window.Swal) {
        originalAlert(options.text || options.title || 'Notice');
        return Promise.resolve();
    }

    const defaults = {
        icon: 'info',
        confirmButtonColor: '#087b43',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'OK',
        customClass: {
            confirmButton: 'button',
            cancelButton: 'button secondary',
            popup: 'ict-alert-popup'
        },
        buttonsStyling: false
    };

    return Swal.fire({...defaults, ...options});
};

window.ictConfirm = function(options) {
    if (!window.Swal) {
        return Promise.resolve({
            isConfirmed: originalConfirm(options.text || options.title || 'Are you sure?')
        });
    }

    const defaults = {
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#087b43',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes',
        cancelButtonText: 'Cancel',
        customClass: {
            confirmButton: 'button',
            cancelButton: 'button secondary',
            popup: 'ict-alert-popup'
        },
        buttonsStyling: false
    };

    return Swal.fire({...defaults, ...options});
};

window.ictSuccess = function(title, text) {
    return ictAlert({
        icon: 'success',
        title: title || 'Success',
        text: text
    });
};

window.ictError = function(title, text) {
    return ictAlert({
        icon: 'error',
        title: title || 'Error',
        text: text
    });
};

window.ictNotify = function(options) {
    if (!window.Swal) {
        originalAlert(options.text || options.title || 'Notice');
        return Promise.resolve();
    }

    const defaults = {
        toast: true,
        position: 'bottom-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        customClass: {
            popup: 'ict-toast'
        },
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
    };

    return Swal.fire({
        ...defaults,
        ...options,
        toast: true,
        position: 'bottom-end'
    });
};

// Backward compatibility - convert standard alert() to SweetAlert2
window.originalAlert = originalAlert;
window.alert = function(message) {
    return ictAlert({
        text: message,
        icon: 'info'
    });
};

// Backward compatibility - convert standard confirm() to SweetAlert2
window.originalConfirm = originalConfirm;
window.confirm = function(message) {
    return ictConfirm({
        text: message,
        icon: 'question'
    }).then(result => result.isConfirmed);
};
