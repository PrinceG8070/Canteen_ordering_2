/**
 * Global Javascript Utilities
 * College Canteen Ordering & Management System
 */

function initApp() {
    // 1. Theme Management (Dark / Light Mode)
    let savedTheme = 'light';
    try {
        savedTheme = localStorage.getItem('theme') || 'light';
    } catch (e) {
        // Handle disabled localStorage gracefully
    }
    document.documentElement.setAttribute('data-theme', savedTheme);
    updateThemeToggleIcon(savedTheme);

    // Use event delegation to handle clicks on the theme toggle button robustly
    document.addEventListener('click', function(e) {
        const themeToggleBtn = e.target.closest('#theme-toggle');
        if (themeToggleBtn) {
            e.preventDefault();
            const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', newTheme);
            try {
                localStorage.setItem('theme', newTheme);
            } catch (err) {
                // Handle disabled localStorage gracefully
            }
            updateThemeToggleIcon(newTheme);
        }
    });

    // 2. Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            if (bsAlert) bsAlert.close();
        }, 5000);
    });
}

if (document.readyState !== 'loading') {
    initApp();
} else {
    document.addEventListener('DOMContentLoaded', initApp);
}

/**
 * Updates the theme toggle button icon
 * @param {string} theme 
 */
function updateThemeToggleIcon(theme) {
    const icon = document.querySelector('#theme-toggle i');
    if (!icon) return;
    if (theme === 'dark') {
        icon.className = 'bi bi-sun';
    } else {
        icon.className = 'bi bi-moon-stars';
    }
}

/**
 * Dynamic Toast Notification Builder
 * @param {string} title 
 * @param {string} message 
 * @param {string} type 'success' | 'danger' | 'warning' | 'info'
 */
let notificationTimeout = null;
let activeToastBootstrapInstance = null;

function showToast(title, message, type = 'info') {
    // 1. Find or create the persistent notification container
    let container = document.getElementById('notification-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'notification-container';
        container.className = 'toast-container'; // Keeps standard layout class
        document.body.appendChild(container);
    }

    // 2. Cancel the previous notification timeout
    if (notificationTimeout) {
        clearTimeout(notificationTimeout);
        notificationTimeout = null;
    }

    // 3. Find and remove the existing active notification element immediately
    const existing = document.getElementById('active-notification');
    if (existing) {
        if (activeToastBootstrapInstance) {
            activeToastBootstrapInstance.dispose();
            activeToastBootstrapInstance = null;
        }
        existing.remove();
    }

    // 4. Create ONE notification element
    const toastEl = document.createElement('div');
    toastEl.id = 'active-notification';
    toastEl.className = `toast toast-custom toast-${type} align-items-center border-0 show`;
    toastEl.setAttribute('role', 'alert');
    toastEl.setAttribute('aria-live', 'assertive');
    toastEl.setAttribute('aria-atomic', 'true');

    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const closeBtnClass = isDark ? 'btn-close-white' : '';

    // 5. Populate text and structure
    toastEl.innerHTML = `
        <div class="d-flex align-items-center">
            <div class="toast-body flex-grow-1">
                <strong>${title}</strong>: ${message}
            </div>
            <button type="button" class="btn-close ${closeBtnClass} me-3" data-bs-dismiss="toast" aria-label="Close" style="min-width:auto; min-height:auto;"></button>
        </div>
    `;

    container.appendChild(toastEl);

    // 6. Instantiate with autohide: false to let JS maintain the strict timer
    activeToastBootstrapInstance = new bootstrap.Toast(toastEl, { autohide: false });
    activeToastBootstrapInstance.show();

    // 7. Auto hide and remove after 3 seconds
    notificationTimeout = setTimeout(() => {
        if (activeToastBootstrapInstance) {
            activeToastBootstrapInstance.hide();
        }
        // Let Bootstrap fade animation complete before removing element
        setTimeout(() => {
            if (toastEl.parentNode) {
                toastEl.remove();
            }
        }, 150);
    }, 3000);
}

/**
 * AJAX Helper Wrapper using fetch
 * @param {string} url 
 * @param {object} data 
 * @param {function} successCallback 
 * @param {function} errorCallback 
 */
function ajaxPost(url, data, successCallback, errorCallback) {
    // Generate URLSearchParams
    const params = new URLSearchParams();
    for (const key in data) {
        params.append(key, data[key]);
    }

    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: params.toString()
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(jsonData => {
        if (successCallback) successCallback(jsonData);
    })
    .catch(error => {
        console.error('AJAX Error:', error);
        if (errorCallback) errorCallback(error);
        else showToast('System Error', 'Failed to complete transaction. Please try again.', 'danger');
    });
}
