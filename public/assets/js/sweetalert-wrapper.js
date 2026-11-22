/**
 * SweetAlert2 Wrapper for ICT-IOMS
 * Provides consistent alert/notification styling across the application
 */

window.ictAlert = function(options) {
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
    const defaults = {
        toast: true,
        position: 'top-end',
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

    return Swal.fire({...defaults, ...options});
};

// Backward compatibility - convert standard alert() to SweetAlert2
window.originalAlert = window.alert;
window.alert = function(message) {
    return ictAlert({
        text: message,
        icon: 'info'
    });
};

// Backward compatibility - convert standard confirm() to SweetAlert2
window.originalConfirm = window.confirm;
window.confirm = function(message) {
    return ictConfirm({
        text: message,
        icon: 'question'
    }).then(result => result.isConfirmed);
};
