(function() {
    'use strict';

    const THEME_STORAGE_KEY = 'theme-preference';
    const THEMES = {
        DARK: 'dark',
        LIGHT: 'light',
        SYSTEM: 'system'
    };

    // Get system preference
    function getSystemTheme() {
        return window.matchMedia('(prefers-color-scheme: light)').matches ? THEMES.LIGHT : THEMES.DARK;
    }

    // Get current theme
    function getCurrentTheme() {
        const stored = localStorage.getItem(THEME_STORAGE_KEY);
        if (stored && Object.values(THEMES).includes(stored)) {
            return stored;
        }
        return THEMES.SYSTEM; // Default to system
    }

    // Apply theme
    function applyTheme(theme) {
        const root = document.documentElement;
        
        if (theme === THEMES.SYSTEM) {
            root.removeAttribute('data-theme');
            // Let CSS media query handle it
            const systemTheme = getSystemTheme();
            if (systemTheme === THEMES.LIGHT) {
                root.removeAttribute('data-theme');
            } else {
                root.removeAttribute('data-theme');
            }
        } else {
            root.setAttribute('data-theme', theme);
        }
        
        localStorage.setItem(THEME_STORAGE_KEY, theme);
        updateToggleUI(theme);
    }

    // Update toggle UI
    function updateToggleUI(theme) {
        const options = document.querySelectorAll('.theme-option');
        options.forEach(option => {
            option.classList.remove('active');
            if (option.dataset.theme === theme) {
                option.classList.add('active');
            }
        });
    }

    // Initialize theme on page load
    function initTheme() {
        const theme = getCurrentTheme();
        applyTheme(theme);
        
        // Listen for system theme changes
        window.matchMedia('(prefers-color-scheme: light)').addEventListener('change', (e) => {
            if (getCurrentTheme() === THEMES.SYSTEM) {
                applyTheme(THEMES.SYSTEM);
            }
        });
    }

    // Setup theme toggle
    function setupThemeToggle() {
        const toggle = document.querySelector('.theme-toggle');
        const menu = document.querySelector('.theme-toggle-menu');
        
        if (!toggle || !menu) return;

        // Toggle menu visibility
        toggle.addEventListener('click', (e) => {
            e.stopPropagation();
            menu.classList.toggle('active');
        });

        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!toggle.contains(e.target) && !menu.contains(e.target)) {
                menu.classList.remove('active');
            }
        });

        // Handle theme option clicks
        const options = menu.querySelectorAll('.theme-option');
        options.forEach(option => {
            option.addEventListener('click', (e) => {
                e.stopPropagation();
                const theme = option.dataset.theme;
                applyTheme(theme);
                menu.classList.remove('active');
            });
        });
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            initTheme();
            setupThemeToggle();
        });
    } else {
        initTheme();
        setupThemeToggle();
    }
})();

