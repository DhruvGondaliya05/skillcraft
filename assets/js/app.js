/* ==========================================================================
   SKILLCRAFT — MAIN JAVASCRIPT
   Clean helper functions for Dark Mode and UI interactivity.
   ========================================================================== */

// 1. Dark Mode Management
function initTheme() {
    const savedTheme = localStorage.getItem('skillcraft_theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
    document.documentElement.setAttribute('data-bs-theme', savedTheme);
    updateThemeIcon(savedTheme);
}

function toggleTheme() {
    const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
    const newTheme = (currentTheme === 'light') ? 'dark' : 'light';
    
    document.documentElement.setAttribute('data-theme', newTheme);
    document.documentElement.setAttribute('data-bs-theme', newTheme);
    localStorage.setItem('skillcraft_theme', newTheme);
    updateThemeIcon(newTheme);
}

function updateThemeIcon(theme) {
    const themeIcon = document.getElementById('themeIcon');
    if (themeIcon) {
        if (theme === 'dark') {
            themeIcon.className = 'fa-solid fa-sun text-warning';
        } else {
            themeIcon.className = 'fa-solid fa-moon text-muted';
        }
    }
    const themeDropdownIcon = document.getElementById('themeDropdownIcon');
    const themeDropdownLabel = document.getElementById('themeDropdownLabel');
    if (themeDropdownIcon) {
        if (theme === 'dark') {
            themeDropdownIcon.className = 'fa-solid fa-sun me-2 text-warning';
            if (themeDropdownLabel) themeDropdownLabel.textContent = 'Dark';
        } else {
            themeDropdownIcon.className = 'fa-solid fa-moon me-2 text-muted';
            if (themeDropdownLabel) themeDropdownLabel.textContent = 'Light';
        }
    }
}

// 2. Initialize on Page Load
document.addEventListener('DOMContentLoaded', function () {
    // Initialize Theme immediately
    initTheme();

    // Auto-dismiss alerts after 5 seconds if present
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Initialize Bootstrap Tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
