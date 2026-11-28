// Dark Mode Manager
class DarkModeManager {
    constructor() {
        this.init();
    }

    init() {
        // Load saved preference
        this.loadPreference();
        
        // Listen for system preference changes
        this.listenForSystemChanges();
        
        // Apply theme based on saved preference or system
        this.applyTheme();
        
        // Create toggle button if not exists
        this.createToggleButton();
    }

    loadPreference() {
        // Check localStorage first
        const savedTheme = localStorage.getItem('theme_preference');
        
        if (savedTheme) {
            this.preference = savedTheme;
        } else {
            // Default to 'auto' (follow system)
            this.preference = 'auto';
        }
    }

    listenForSystemChanges() {
        // Listen for system theme changes
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
            if (this.preference === 'auto') {
                this.applySystemTheme();
            }
        });
    }

    applySystemTheme() {
        const isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        
        if (isDark) {
            document.body.classList.add('dark-mode');
        } else {
            document.body.classList.remove('dark-mode');
        }
    }

    applyTheme() {
        if (this.preference === 'dark') {
            document.body.classList.add('dark-mode');
        } else if (this.preference === 'light') {
            document.body.classList.remove('dark-mode');
        } else {
            // Auto mode - follow system
            this.applySystemTheme();
        }
        
        // Update toggle button icon
        this.updateToggleIcon();
        
        // Save to database if user is logged in
        this.saveToDatabase();
    }

    setTheme(theme) {
        this.preference = theme;
        localStorage.setItem('theme_preference', theme);
        this.applyTheme();
        
        // Show notification
        this.showNotification(`Theme changed to ${theme === 'auto' ? 'auto (follow system)' : theme} mode`, 'success');
    }

    updateToggleIcon() {
        const toggleBtn = document.getElementById('themeToggle');
        if (!toggleBtn) return;
        
        if (this.preference === 'dark') {
            toggleBtn.innerHTML = '<i class="fas fa-sun"></i>';
            toggleBtn.title = 'Switch to Light Mode';
        } else if (this.preference === 'light') {
            toggleBtn.innerHTML = '<i class="fas fa-moon"></i>';
            toggleBtn.title = 'Switch to Dark Mode';
        } else {
            // Auto mode - show system indicator
            const isDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            toggleBtn.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
            toggleBtn.title = 'Auto mode (follows system)';
        }
    }

    saveToDatabase() {
        // Only save if user is logged in and preference changed
        const isLoggedIn = document.body.dataset.userId && document.body.dataset.userId !== '';
        
        if (isLoggedIn && this.preference !== this.lastSavedPreference) {
            fetch('/asdfgh/api/settings/theme.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    theme_preference: this.preference
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.lastSavedPreference = this.preference;
                }
            })
            .catch(error => console.error('Failed to save theme preference:', error));
        }
    }

    createToggleButton() {
        // Check if toggle button already exists
        if (document.getElementById('themeToggle')) return;
        
        // Find navbar user-profile section
        const userProfile = document.querySelector('.user-profile');
        
        if (userProfile) {
            const toggleBtn = document.createElement('button');
            toggleBtn.id = 'themeToggle';
            toggleBtn.className = 'theme-toggle';
            toggleBtn.setAttribute('aria-label', 'Toggle theme');
            toggleBtn.innerHTML = '<i class="fas fa-moon"></i>';
            toggleBtn.onclick = () => this.cycleTheme();
            
            // Insert before user profile content
            userProfile.insertBefore(toggleBtn, userProfile.firstChild);
        }
    }

    cycleTheme() {
        const themes = ['light', 'dark', 'auto'];
        const currentIndex = themes.indexOf(this.preference);
        const nextIndex = (currentIndex + 1) % themes.length;
        this.setTheme(themes[nextIndex]);
    }

    showNotification(message, type) {
        // Use existing showNotification function or create one
        if (typeof window.showNotification === 'function') {
            window.showNotification(message, type);
        } else {
            console.log(message);
        }
    }
}

// Initialize dark mode when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.darkMode = new DarkModeManager();
    
    // Add user ID to body for reference
    const userIdElement = document.querySelector('[data-user-id]');
    if (userIdElement) {
        document.body.dataset.userId = userIdElement.dataset.userId;
    }
});