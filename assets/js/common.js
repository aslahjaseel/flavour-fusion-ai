// Common JavaScript functions for all pages - saveRecipe and showNotification

// Global notification function
window.showNotification = function(message, type = 'info') {
    // Remove existing notifications
    document.querySelectorAll('.custom-notification').forEach(n => n.remove());
    
    // Create notification element
    const notification = document.createElement('div');
    notification.className = `custom-notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check' : type === 'error' ? 'exclamation' : 'info'}-circle"></i>
        <span>${message}</span>
    `;
    
    // Add styles
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 1rem 1.5rem;
        background: white;
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        display: flex;
        align-items: center;
        gap: 0.8rem;
        z-index: 9999;
        animation: slideIn 0.3s ease;
        border-left: 4px solid ${type === 'success' ? '#43e97b' : type === 'error' ? '#ef476f' : '#4facfe'};
        font-family: 'Poppins', sans-serif;
    `;
    
    document.body.appendChild(notification);
    
    // Remove after 3 seconds
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease forwards';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
};

// Global save recipe function
window.saveRecipe = function(recipeId, save) {
    const action = save ? 'save' : 'unsave';
    console.log(`Attempting to ${action} recipe ${recipeId}`);
    
   // Determine correct API path for asdfgh
let apiPath = '../api/controllers/recipes.php';
if (window.location.pathname.includes('/asdfgh/')) {
    apiPath = '/asdfgh/api/controllers/recipes.php';
}
    
    const apiUrl = `${apiPath}?action=${action}`;
    console.log('API URL:', apiUrl);
    
    // Create the data
    const data = {
        recipe_id: parseInt(recipeId)
    };
    
    // Show loading state on button
    const buttons = document.querySelectorAll(`.save-recipe-btn[data-recipe-id="${recipeId}"]`);
    buttons.forEach(btn => {
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = 'fas fa-spinner fa-spin';
        }
        btn.disabled = true;
    });
    
    // Make the fetch request
    fetch(apiUrl, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        credentials: 'include', // IMPORTANT: Include session cookies
        body: JSON.stringify(data)
    })
    .then(response => {
        console.log('Response status:', response.status);
        
        // Check if response is JSON
        const contentType = response.headers.get('content-type');
        if (!contentType || !contentType.includes('application/json')) {
            return response.text().then(text => {
                console.error('Non-JSON response:', text.substring(0, 200));
                throw new Error(`Server error (${response.status}): ${text.substring(0, 100)}`);
            });
        }
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        
        if (data.success) {
            showNotification(data.message || (save ? 'Recipe saved successfully!' : 'Recipe removed from saved'), 'success');
            
            // Update UI for all buttons with this recipe ID
            buttons.forEach(btn => {
                btn.disabled = false;
                if (save) {
                    btn.classList.add('saved');
                    const icon = btn.querySelector('i');
                    if (icon) icon.className = 'fas fa-heart';
                    btn.innerHTML = '<i class="fas fa-heart"></i> Saved';
                } else {
                    btn.classList.remove('saved');
                    const icon = btn.querySelector('i');
                    if (icon) icon.className = 'far fa-heart';
                    btn.innerHTML = '<i class="far fa-heart"></i> Save';
                }
            });
            
            // Update saved count if on saved page
            const savedCountEl = document.querySelector('.stat-number');
            if (savedCountEl) {
                const currentCount = parseInt(savedCountEl.textContent) || 0;
                if (save) {
                    savedCountEl.textContent = currentCount + 1;
                } else {
                    savedCountEl.textContent = Math.max(0, currentCount - 1);
                    
                    // Remove from saved page if visible
                    const recipeCard = document.querySelector(`.saved-recipe-card[data-recipe-id="${recipeId}"]`);
                    if (recipeCard) {
                        recipeCard.style.animation = 'fadeOut 0.3s ease forwards';
                        setTimeout(() => recipeCard.remove(), 300);
                    }
                }
            }
        } else {
            showNotification('Failed: ' + (data.message || 'Unknown error'), 'error');
            
            // Revert UI on error
            buttons.forEach(btn => {
                btn.disabled = false;
                const icon = btn.querySelector('i');
                if (icon) {
                    icon.className = save ? 'far fa-heart' : 'fas fa-heart';
                }
            });
        }
    })
    .catch(error => {
        console.error('Fetch error:', error);
        showNotification('Network error: ' + error.message, 'error');
        
        // Revert UI on network error
        buttons.forEach(btn => {
            btn.disabled = false;
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = save ? 'far fa-heart' : 'fas fa-heart';
            }
        });
    });
};

// Initialize save buttons
window.initSaveButtons = function() {
    console.log('Initializing save buttons...');
    
    document.querySelectorAll('.save-recipe-btn').forEach(btn => {
        // Remove existing event listeners
        const newBtn = btn.cloneNode(true);
        btn.parentNode.replaceChild(newBtn, btn);
        
        // Add click event
        newBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const recipeId = this.dataset.recipeId;
            const isSaved = this.classList.contains('saved');
            
            console.log(`Save button clicked: recipe ${recipeId}, currently saved: ${isSaved}`);
            
            // Toggle UI immediately for better UX
            if (isSaved) {
                this.classList.remove('saved');
                const icon = this.querySelector('i');
                if (icon) icon.className = 'far fa-heart';
                this.innerHTML = '<i class="far fa-heart"></i> Save';
            } else {
                this.classList.add('saved');
                const icon = this.querySelector('i');
                if (icon) icon.className = 'fas fa-heart';
                this.innerHTML = '<i class="fas fa-heart"></i> Saving...';
            }
            
            // Send request (true = save, false = unsave)
            saveRecipe(recipeId, !isSaved);
        });
    });
    
    console.log(`Found ${document.querySelectorAll('.save-recipe-btn').length} save buttons`);
};

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, initializing common.js...');
    initSaveButtons();
    
    // Add CSS animations
    if (!document.querySelector('#common-styles')) {
        const style = document.createElement('style');
        style.id = 'common-styles';
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
            @keyframes fadeOut {
                from { opacity: 1; transform: scale(1); }
                to { opacity: 0; transform: scale(0.9); }
            }
            .save-recipe-btn.saved {
                background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%) !important;
                color: white !important;
                border: none !important;
            }
            .save-recipe-btn:disabled {
                opacity: 0.6;
                cursor: not-allowed;
            }
            .fa-spin {
                animation: fa-spin 1s infinite linear;
            }
            @keyframes fa-spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
        `;
        document.head.appendChild(style);
    }
});

// Debug function
window.testSaveAPI = function(recipeId = 1) {
    console.log('Testing save API for recipe', recipeId);
    saveRecipe(recipeId, true);
};