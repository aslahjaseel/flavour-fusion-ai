// Main JavaScript for Recipe App

document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    initTooltips();
    
    // Initialize form validations
    initForms();
    
    // Initialize recipe interactions
    initRecipeInteractions();
    
    // Initialize serving selector
    initServingSelector();
    
    // Initialize animations
    initAnimations();
});

// Tooltips
function initTooltips() {
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(el => {
        el.addEventListener('mouseenter', showTooltip);
        el.addEventListener('mouseleave', hideTooltip);
    });
}

function showTooltip(e) {
    const tooltip = e.target.getAttribute('data-tooltip');
    const tooltipEl = document.createElement('div');
    tooltipEl.className = 'tooltip';
    tooltipEl.textContent = tooltip;
    
    const rect = e.target.getBoundingClientRect();
    tooltipEl.style.left = rect.left + rect.width / 2 + 'px';
    tooltipEl.style.top = rect.top - 40 + 'px';
    
    document.body.appendChild(tooltipEl);
}

function hideTooltip() {
    const tooltip = document.querySelector('.tooltip');
    if (tooltip) {
        tooltip.remove();
    }
}

// Form Validations
function initForms() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', validateForm);
    });
}

function validateForm(e) {
    const form = e.target;
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            isValid = false;
            field.style.borderColor = '#ef476f';
            
            // Add error message
            let errorMsg = field.parentElement.querySelector('.error-message');
            if (!errorMsg) {
                errorMsg = document.createElement('div');
                errorMsg.className = 'error-message';
                errorMsg.textContent = 'This field is required';
                errorMsg.style.color = '#ef476f';
                errorMsg.style.fontSize = '0.8rem';
                errorMsg.style.marginTop = '0.3rem';
                field.parentElement.appendChild(errorMsg);
            }
        } else {
            field.style.borderColor = '#e2e8f0';
            const errorMsg = field.parentElement.querySelector('.error-message');
            if (errorMsg) {
                errorMsg.remove();
            }
        }
    });
    
    if (!isValid) {
        e.preventDefault();
        showNotification('Please fill in all required fields', 'error');
    }
}

// Recipe Interactions
function initRecipeInteractions() {
    // Save recipe buttons
    const saveButtons = document.querySelectorAll('.save-recipe-btn');
    saveButtons.forEach(btn => {
        btn.addEventListener('click', toggleSaveRecipe);
    });
    
    // Like recipe buttons
    const likeButtons = document.querySelectorAll('.like-recipe-btn');
    likeButtons.forEach(btn => {
        btn.addEventListener('click', toggleLikeRecipe);
    });
}

function toggleSaveRecipe(e) {
    const btn = e.target.closest('.save-recipe-btn');
    const recipeId = btn.dataset.recipeId;
    
    btn.classList.toggle('active');
    const isSaved = btn.classList.contains('active');
    
    // Update icon
    const icon = btn.querySelector('i');
    icon.className = isSaved ? 'fas fa-heart' : 'far fa-heart';
    
    // Show notification
    showNotification(
        isSaved ? 'Recipe saved to your collection!' : 'Recipe removed from collection',
        'success'
    );
    
    // Send AJAX request to save/unsave
    saveRecipeToDB(recipeId, isSaved);
}

function toggleLikeRecipe(e) {
    const btn = e.target.closest('.like-recipe-btn');
    btn.classList.toggle('active');
    
    const icon = btn.querySelector('i');
    const countEl = btn.querySelector('.like-count');
    
    if (btn.classList.contains('active')) {
        icon.className = 'fas fa-thumbs-up';
        countEl.textContent = parseInt(countEl.textContent) + 1;
    } else {
        icon.className = 'far fa-thumbs-up';
        countEl.textContent = parseInt(countEl.textContent) - 1;
    }
}

// Serving Selector
function initServingSelector() {
    const servingsContainers = document.querySelectorAll('.servings-selector');
    servingsContainers.forEach(container => {
        const minusBtn = container.querySelector('.servings-minus');
        const plusBtn = container.querySelector('.servings-plus');
        const countEl = container.querySelector('.servings-count');
        const hiddenInput = container.querySelector('input[name="servings"]');
        
        let count = parseInt(countEl.textContent);
        
        minusBtn.addEventListener('click', () => {
            if (count > 1) {
                count--;
                updateServingCount(count, countEl, hiddenInput);
            }
        });
        
        plusBtn.addEventListener('click', () => {
            if (count < 20) {
                count++;
                updateServingCount(count, countEl, hiddenInput);
            }
        });
    });
}

function updateServingCount(count, countEl, hiddenInput) {
    countEl.textContent = count;
    if (hiddenInput) {
        hiddenInput.value = count;
    }
    
    // Update ingredient quantities if on recipe page
    updateIngredientQuantities(count);
}

function updateIngredientQuantities(servings) {
    const ingredientEls = document.querySelectorAll('[data-base-quantity]');
    ingredientEls.forEach(el => {
        const baseQuantity = parseFloat(el.dataset.baseQuantity);
        const newQuantity = baseQuantity * servings;
        
        // Format quantity nicely
        let displayQuantity;
        if (newQuantity >= 1) {
            displayQuantity = newQuantity % 1 === 0 ? newQuantity : newQuantity.toFixed(2);
        } else {
            // Convert to fractions for small quantities
            const fractions = {
                0.125: '⅛',
                0.25: '¼',
                0.333: '⅓',
                0.5: '½',
                0.666: '⅔',
                0.75: '¾'
            };
            displayQuantity = fractions[newQuantity.toFixed(3)] || newQuantity;
        }
        
        el.textContent = displayQuantity;
    });
}

// Animations
function initAnimations() {
    // Add animation on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-in');
            }
        });
    }, observerOptions);
    
    // Observe elements to animate
    const elementsToAnimate = document.querySelectorAll('.feature-card, .recipe-card, .step');
    elementsToAnimate.forEach(el => {
        observer.observe(el);
    });
}

// Notification System
function showNotification(message, type = 'info') {
    // Remove existing notifications
    const existing = document.querySelector('.notification');
    if (existing) {
        existing.remove();
    }
    
    // Create notification
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <i class="fas fa-${getNotificationIcon(type)}"></i>
        <span>${message}</span>
        <button class="notification-close">&times;</button>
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
        border-left: 4px solid ${getNotificationColor(type)};
    `;
    
    // Add animation keyframes
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    `;
    document.head.appendChild(style);
    
    // Add close button functionality
    const closeBtn = notification.querySelector('.notification-close');
    closeBtn.addEventListener('click', () => {
        notification.style.animation = 'slideOut 0.3s ease forwards';
        setTimeout(() => notification.remove(), 300);
    });
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.style.animation = 'slideOut 0.3s ease forwards';
            setTimeout(() => notification.remove(), 300);
        }
    }, 5000);
    
    document.body.appendChild(notification);
}

function getNotificationIcon(type) {
    const icons = {
        'success': 'check-circle',
        'error': 'exclamation-circle',
        'info': 'info-circle',
        'warning': 'exclamation-triangle'
    };
    return icons[type] || 'info-circle';
}

function getNotificationColor(type) {
    const colors = {
        'success': '#43e97b',
        'error': '#ef476f',
        'info': '#4facfe',
        'warning': '#ffd166'
    };
    return colors[type] || '#4facfe';
}

// AJAX Functions
function saveRecipeToDB(recipeId, save) {
    // This would typically make an AJAX call to your PHP backend
    const formData = new FormData();
    formData.append('recipe_id', recipeId);
    formData.append('action', save ? 'save' : 'unsave');
    
    // Example fetch request (uncomment and adjust for your API)
    /*
    fetch('/api/recipes/save.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            showNotification('Failed to save recipe', 'error');
            // Revert button state
            const btn = document.querySelector(`[data-recipe-id="${recipeId}"]`);
            btn.classList.toggle('active');
            const icon = btn.querySelector('i');
            icon.className = save ? 'far fa-heart' : 'fas fa-heart';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showNotification('Network error', 'error');
    });
    */
}

// Search functionality
function initSearch() {
    const searchInput = document.querySelector('.search-input');
    if (searchInput) {
        searchInput.addEventListener('input', debounce(searchRecipes, 300));
    }
}

function searchRecipes(e) {
    const query = e.target.value.trim();
    if (query.length < 2) return;
    
    // Show loading state
    const searchResults = document.querySelector('.search-results');
    if (searchResults) {
        searchResults.innerHTML = '<div class="loading">Searching...</div>';
    }
    
    // Make AJAX request
    fetch(`/api/recipes/search.php?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => displaySearchResults(data))
        .catch(error => console.error('Search error:', error));
}

function displaySearchResults(data) {
    const resultsContainer = document.querySelector('.search-results');
    if (!resultsContainer) return;
    
    if (data.recipes && data.recipes.length > 0) {
        let html = '';
        data.recipes.forEach(recipe => {
            html += `
                <div class="search-result-item">
                    <h4>${recipe.title}</h4>
                    <p>${recipe.description || ''}</p>
                </div>
            `;
        });
        resultsContainer.innerHTML = html;
    } else {
        resultsContainer.innerHTML = '<div class="no-results">No recipes found</div>';
    }
}

// Utility: Debounce function
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Add CSS for loading states
const loadingStyles = `
.loading {
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 2rem;
    color: var(--text-light);
}

.loading::after {
    content: '';
    width: 20px;
    height: 20px;
    border: 3px solid #e2e8f0;
    border-top-color: var(--primary);
    border-radius: 50%;
    margin-left: 10px;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

.no-results {
    padding: 2rem;
    text-align: center;
    color: var(--text-light);
}

.tooltip {
    position: absolute;
    background: var(--bg-dark);
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 5px;
    font-size: 0.8rem;
    z-index: 10000;
    transform: translateX(-50%);
}

.tooltip::after {
    content: '';
    position: absolute;
    bottom: -5px;
    left: 50%;
    transform: translateX(-50%);
    border-width: 5px 5px 0;
    border-style: solid;
    border-color: var(--bg-dark) transparent transparent;
}
`;

// Inject loading styles
const styleSheet = document.createElement('style');
styleSheet.textContent = loadingStyles;
document.head.appendChild(styleSheet);