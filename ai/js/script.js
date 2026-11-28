// Modern JavaScript with enhanced features
class RecipeGenerator {
    constructor() {
        console.log('RecipeGenerator initializing...');
        this.initializeElements();
        this.attachEventListeners();
        this.loadFeaturedRecipes();
        this.toastContainer = this.createToastContainer();
    }

    initializeElements() {
        console.log('Initializing elements...');
        this.form = document.getElementById('recipeForm');
        this.ingredientsInput = document.getElementById('ingredients');
        this.resultDiv = document.getElementById('result');
        this.generateBtn = document.querySelector('.generate-btn');
        this.suggestedTags = document.querySelectorAll('.tag');
        
        console.log('Form found:', this.form);
        console.log('Ingredients input found:', this.ingredientsInput);
        console.log('Generate button found:', this.generateBtn);
        console.log('Result div found:', this.resultDiv);
    }

    attachEventListeners() {
        console.log('Attaching event listeners...');
        
        // Form submission
        this.form.addEventListener('submit', (e) => {
            console.log('Form submitted');
            this.handleSubmit(e);
        });

        // Suggested ingredients
        this.suggestedTags?.forEach(tag => {
            tag.addEventListener('click', () => {
                console.log('Tag clicked:', tag.dataset.ingredient);
                this.addIngredientTag(tag);
            });
        });

        // Real-time validation
        this.ingredientsInput.addEventListener('input', () => this.validateInput());
    }

    async handleSubmit(e) {
        e.preventDefault();
        console.log('handleSubmit called');

        const ingredients = this.ingredientsInput.value.trim();
        console.log('Ingredients entered:', ingredients);

        if (!ingredients) {
            this.showToast('Please enter some ingredients!', 'warning');
            this.ingredientsInput.focus();
            return;
        }

        // Show loading state
        this.setLoadingState(true);

        try {
            const formData = new FormData();
            formData.append('ingredients', ingredients);

            const url = '/asdfgh/ai/generate.php';
            console.log('Fetching URL:', url);
            console.log('Form data:', Object.fromEntries(formData));

            const response = await fetch(url, {
                method: 'POST',
                body: formData
            });

            console.log('Response status:', response.status);

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            console.log('Response data:', data);
            
            if (data.error) {
                throw new Error(data.error);
            }
            
            // Display recipe from the response
            this.displayRecipe(data.recipe, ingredients, data);
            
            // Show success message
            this.showToast('Recipe generated successfully!', 'success');
            
            // Refresh featured recipes
            this.loadFeaturedRecipes();

        } catch (error) {
            console.error('Error in handleSubmit:', error);
            this.showToast(error.message || 'Failed to generate recipe. Please try again.', 'error');
        } finally {
            this.setLoadingState(false);
        }
    }

    displayRecipe(recipeText, ingredients, additionalData = {}) {
        console.log('Displaying recipe');
        
        // Parse the recipe to extract components
        const recipeName = additionalData.recipe_name || 'Delicious Recipe';
        const cookingTime = additionalData.cooking_time || '30 mins';
        const calories = additionalData.calories || '350 kcal';
        
        // Format the recipe text with proper line breaks
        const formattedRecipe = recipeText.replace(/\n/g, '<br>');
        
        // Create HTML with save button for FlavorFusion
        const html = `
            <div class="recipe-card" style="background: white; border-radius: 20px; padding: 2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                <div class="recipe-header" style="margin-bottom: 1.5rem;">
                    <h2 style="font-size: 2rem; margin-bottom: 0.5rem; color: #333;">${recipeName}</h2>
                    <div class="recipe-meta" style="display: flex; gap: 1rem; color: #666;">
                        <span><i class="fas fa-clock"></i> ${cookingTime}</span>
                        <span><i class="fas fa-fire"></i> ${calories}</span>
                    </div>
                </div>
                
                <div class="recipe-content">
                    <div class="ingredients-list" style="margin-bottom: 1.5rem;">
                        <h3 style="margin-bottom: 0.5rem;"><i class="fas fa-shopping-basket"></i> Your Ingredients</h3>
                        <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                            <strong>${ingredients}</strong>
                        </div>
                    </div>

                    <div class="recipe-text" style="line-height: 1.8;">
                        ${formattedRecipe}
                    </div>

                    <div class="recipe-actions" style="display: flex; gap: 1rem; margin-top: 2rem; flex-wrap: wrap;">
                        <button class="action-btn" onclick="recipeGenerator.printRecipe()" style="padding: 0.8rem 1.5rem; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 25px; cursor: pointer;">
                            <i class="fas fa-print"></i> Print
                        </button>
                        <button class="action-btn" onclick="recipeGenerator.copyRecipe()" style="padding: 0.8rem 1.5rem; background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 25px; cursor: pointer;">
                            <i class="fas fa-copy"></i> Copy
                        </button>
                        <button class="save-to-collection-btn" onclick="saveAIToCollection({
                            title: '${recipeName.replace(/'/g, "\\'")}',
                            description: 'AI generated recipe with ${ingredients}',
                            instructions: '${recipeText.replace(/'/g, "\\'").replace(/\n/g, '\\n')}',
                            ingredients: '${ingredients.replace(/'/g, "\\'")}',
                            cooking_time: '${cookingTime}',
                            calories: '${calories}'
                        })">
                            <i class="fas fa-heart"></i> Save to My Collection
                        </button>
                    </div>
                </div>
            </div>
        `;

        // Animate the result
        this.resultDiv.style.opacity = '0';
        this.resultDiv.innerHTML = html;
        
        setTimeout(() => {
            this.resultDiv.style.opacity = '1';
            this.resultDiv.style.transition = 'opacity 0.5s ease';
        }, 100);

        // Scroll to result
        this.resultDiv.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    setLoadingState(isLoading) {
        const btn = this.generateBtn;
        if (isLoading) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span> Generating Recipe...';
            this.ingredientsInput.disabled = true;
        } else {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-magic"></i> Generate Recipe';
            this.ingredientsInput.disabled = false;
        }
    }

    validateInput() {
        const value = this.ingredientsInput.value;
        const wordCount = value.split(',').filter(w => w.trim()).length;
        
        if (wordCount > 10) {
            this.showToast('Too many ingredients! Keep it under 10 for best results.', 'warning');
        }
    }

    addIngredientTag(tag) {
        const ingredient = tag.dataset.ingredient;
        const currentValue = this.ingredientsInput.value;
        
        if (currentValue) {
            this.ingredientsInput.value = currentValue + ', ' + ingredient;
        } else {
            this.ingredientsInput.value = ingredient;
        }
        
        // Animate the tag
        tag.style.animation = 'pulse 0.3s ease';
        setTimeout(() => {
            tag.style.animation = '';
        }, 300);
        
        this.ingredientsInput.focus();
    }

    async loadFeaturedRecipes() {
        console.log('Loading featured recipes...');
        try {
            const url = '/asdfgh/ai/get_featured.php';
            console.log('Fetching featured from:', url);
            
            const response = await fetch(url);
            console.log('Featured response status:', response.status);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const recipes = await response.json();
            console.log('Featured recipes data:', recipes);
            
            this.displayFeaturedRecipes(recipes);
        } catch (error) {
            console.error('Failed to load featured recipes:', error);
        }
    }

    displayFeaturedRecipes(recipes) {
        const container = document.getElementById('featuredRecipes');
        if (!container) {
            console.error('Featured recipes container not found');
            return;
        }

        if (!recipes || recipes.length === 0) {
            console.log('No featured recipes to display');
            container.innerHTML = '<p class="no-recipes">No recipes yet. Generate your first recipe!</p>';
            return;
        }

        console.log('Displaying', recipes.length, 'featured recipes');

        const html = recipes.map(recipe => `
            <div class="featured-card" style="background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.1); cursor: pointer;" onclick="window.location.href='recipe-detail.php?id=${recipe.id}'">
                <div class="featured-card-image" style="height: 150px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-utensils" style="font-size: 3rem; color: rgba(255,255,255,0.5);"></i>
                </div>
                <div class="featured-card-content" style="padding: 1.5rem;">
                    <h3 style="margin-bottom: 0.5rem;">${recipe.recipe_title}</h3>
                    <p style="color: #666; margin-bottom: 1rem;">${recipe.ingredients}</p>
                    <div class="featured-card-footer" style="display: flex; gap: 1rem; color: #999; font-size: 0.9rem;">
                        <span><i class="fas fa-clock"></i> ${recipe.cooking_time}</span>
                        <span><i class="fas fa-fire"></i> ${recipe.calories}</span>
                    </div>
                </div>
            </div>
        `).join('');

        container.innerHTML = html;
    }

    createToastContainer() {
        const container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
        return container;
    }

    showToast(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        
        let icon = 'info-circle';
        if (type === 'success') icon = 'check-circle';
        if (type === 'error') icon = 'exclamation-circle';
        if (type === 'warning') icon = 'exclamation-triangle';
        
        toast.innerHTML = `<i class="fas fa-${icon}"></i> ${message}`;
        
        this.toastContainer.appendChild(toast);
        
        setTimeout(() => {
            toast.style.animation = 'slideIn 0.3s ease reverse';
            setTimeout(() => {
                this.toastContainer.removeChild(toast);
            }, 300);
        }, 3000);
    }

    printRecipe() {
        const recipeContent = this.resultDiv.innerHTML;
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <html>
                <head>
                    <title>Print Recipe</title>
                    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
                    <style>
                        body { font-family: 'Poppins', sans-serif; padding: 2rem; }
                        .recipe-card { max-width: 800px; margin: 0 auto; }
                        .no-print { display: none; }
                    </style>
                </head>
                <body>
                    <div class="recipe-card">
                        ${recipeContent}
                    </div>
                    <script>
                        window.onload = function() { window.print(); window.close(); }
                    <\/script>
                </body>
            </html>
        `);
        printWindow.document.close();
    }

    copyRecipe() {
        const recipeText = this.resultDiv.innerText;
        navigator.clipboard.writeText(recipeText).then(() => {
            this.showToast('Recipe copied to clipboard!', 'success');
        }).catch(() => {
            this.showToast('Failed to copy recipe', 'error');
        });
    }
}

// Save to collection function - MOVED OUTSIDE THE CLASS
function saveAIToCollection(recipeData) {
    console.log('Saving recipe to collection:', recipeData);
    
    // First check if user is logged in
    fetch('/asdfgh/api/ai/check-login.php')
        .then(response => response.json())
        .then(data => {
            if (!data.logged_in) {
                alert('Please login to save recipes');
                window.location.href = '/asdfgh/pages/login.php';
                return;
            }
            
            // User is logged in, proceed with save
            return fetch('/asdfgh/api/ai/save-ai-recipe.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(recipeData)
            });
        })
        .then(response => {
            if (response) return response.json();
        })
        .then(data => {
            if (data) {
                console.log('Save response:', data);
                if (data.success) {
                    alert('Recipe saved to your collection!');
                } else {
                    alert('Failed to save recipe: ' + (data.message || 'Unknown error'));
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Network error: ' + error.message);
        });
}

// Initialize the app
document.addEventListener('DOMContentLoaded', () => {
    console.log('DOM loaded, initializing RecipeGenerator');
    window.recipeGenerator = new RecipeGenerator();
});