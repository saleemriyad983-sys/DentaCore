/**
 * DENTAL PRO - Core Application JavaScript
 * Theme switching (Dark/Light), Responsive Sidebar, Toast alerts & Form helpers
 */

(function () {
    'use strict';

    const THEME_KEY = 'dental_pro_theme';

    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.setAttribute('data-bs-theme', theme);
        localStorage.setItem(THEME_KEY, theme);

        const iconEl = document.getElementById('themeIcon');
        const labelEl = document.getElementById('themeLabel');
        if (iconEl && labelEl) {
            if (theme === 'dark') {
                iconEl.textContent = '☀️';
                labelEl.textContent = 'الوضع الفاتح';
            } else {
                iconEl.textContent = '🌙';
                labelEl.textContent = 'الوضع الداكن';
            }
        }

        // Notify charts or components if theme changed
        window.dispatchEvent(new CustomEvent('dentalThemeChanged', { detail: { theme } }));
    }

    // Initialize saved theme immediately
    const savedTheme = localStorage.getItem(THEME_KEY) || 'dark';
    applyTheme(savedTheme);

    document.addEventListener('DOMContentLoaded', function () {
        // Re-sync button UI after DOM loaded
        applyTheme(localStorage.getItem(THEME_KEY) || 'dark');

        const toggleBtn = document.getElementById('themeToggleBtn');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                const current = document.documentElement.getAttribute('data-theme') || 'dark';
                applyTheme(current === 'dark' ? 'light' : 'dark');
            });
        }

        // Mobile Sidebar Toggle
        const sidebar = document.getElementById('appSidebar');
        const sidebarToggle = document.getElementById('sidebarToggleBtn');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        if (sidebar && sidebarToggle) {
            sidebarToggle.addEventListener('click', function () {
                sidebar.classList.toggle('show');
                if (sidebarOverlay) {
                    sidebarOverlay.classList.toggle('show');
                }
            });
        }

        if (sidebarOverlay && sidebar) {
            sidebarOverlay.addEventListener('click', function () {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
            });
        }

        // Auto-dismiss flash alerts after 6 seconds
        document.querySelectorAll('.alert-dismissible-auto').forEach(function (alertEl) {
            setTimeout(function () {
                alertEl.style.transition = 'opacity 0.4s ease';
                alertEl.style.opacity = '0';
                setTimeout(function () {
                    alertEl.remove();
                }, 400);
            }, 6000);
        });
    });
})();

/**
 * Helper for AJAX POST requests with CSRF token
 */
async function postWithCsrf(url, formData) {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const token = csrfMeta ? csrfMeta.getAttribute('content') : '';

    if (formData instanceof FormData) {
        if (!formData.has('csrf_token')) {
            formData.append('csrf_token', token);
        }
    }

    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': token
        },
        body: formData
    });

    return response.json();
}
