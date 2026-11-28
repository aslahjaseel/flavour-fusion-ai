<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>

<!-- Dark Mode Styles -->
<link rel="stylesheet" href="/asdfgh/assets/css/dark-mode.css">

<!-- Dark Mode Script -->
<script src="/asdfgh/assets/js/dark-mode.js"></script>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Recipe Generator - FlavorFusion AI</title>
    
    <!-- Your main stylesheet -->
    <link rel="stylesheet" href="../style.css">
    
    <!-- AI specific styles -->
   <link rel="stylesheet" href="../ai/css/style.css">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        .ai-page {
            padding-top: 100px;
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .header h1 {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .generate-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            font-size: 1.1rem;
        }
        
        .generate-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .generate-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .save-to-collection-btn {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .save-to-collection-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 233, 123, 0.3);
        }
        
        .save-to-collection-btn.saved {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .ingredients-textarea {
            width: 100%;
            min-height: 120px;
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            margin-bottom: 1rem;
            resize: vertical;
        }
        
        .ingredients-textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .tag {
            display: inline-block;
            padding: 0.5rem 1rem;
            margin: 0.25rem;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .tag:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .recipe-result {
            margin-top: 2rem;
            transition: opacity 0.5s ease;
        }
        
        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
            margin-right: 0.5rem;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }
        
        .toast {
            background: white;
            color: #333;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 0.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 0.8rem;
            animation: slideIn 0.3s ease;
            border-left: 4px solid;
        }
        
        .toast.success { border-left-color: #43e97b; }
        .toast.error { border-left-color: #ef476f; }
        .toast.warning { border-left-color: #ffd166; }
        .toast.info { border-left-color: #4facfe; }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0%); opacity: 1; }
        }
        
        @keyframes slideOut {
            from { transform: translateX(0%); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="ai-page">
        <div class="container">
            <!-- Header -->
            <div class="header" style="text-align: center; margin-bottom: 2rem;">
                <h1>🍳 AI Recipe Generator</h1>
                <p class="subtitle">Transform your ingredients into culinary masterpieces with AI</p>
            </div>

            <!-- Main input section -->
            <div class="input-section" style="max-width: 800px; margin: 0 auto;">
                <h2 style="margin-bottom: 1rem;"><i class="fas fa-utensils"></i> What's in your kitchen?</h2>
                
                <div class="ingredient-input">
                    <form id="recipeForm" method="POST">
                        <textarea 
                            id="ingredients" 
                            name="ingredients"
                            placeholder="e.g., chicken breast, rice, garlic, tomatoes, onion"
                            class="ingredients-textarea"
                            required
                        ></textarea>
                        
                        <!-- Suggested ingredients -->
                        <div style="margin-bottom: 1rem;">
                            <span class="tag" data-ingredient="chicken"><i class="fas fa-drumstick-bite"></i> Chicken</span>
                            <span class="tag" data-ingredient="rice"><i class="fas fa-bowl-rice"></i> Rice</span>
                            <span class="tag" data-ingredient="eggs"><i class="fas fa-egg"></i> Eggs</span>
                            <span class="tag" data-ingredient="pasta"><i class="fas fa-wheat-awn"></i> Pasta</span>
                            <span class="tag" data-ingredient="tomatoes"><i class="fas fa-apple-alt"></i> Tomatoes</span>
                            <span class="tag" data-ingredient="potatoes"><i class="fas fa-carrot"></i> Potatoes</span>
                        </div>

                        <button type="submit" class="generate-btn">
                            <i class="fas fa-magic"></i> Generate Recipe
                        </button>
                    </form>
                </div>
            </div>

            <!-- Recipe result section -->
            <div id="result" class="recipe-result">
                <!-- Recipe will be displayed here -->
            </div>

            <!-- Featured recipes section -->
            <div class="featured-section" style="margin-top: 3rem;">
                <h2 style="margin-bottom: 1.5rem;"><i class="fas fa-star"></i> Popular Recipes</h2>
                <div id="featuredRecipes" class="recipes-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 1.5rem;">
                    <!-- Featured recipes will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="/asdfgh/ai/js/script.js"></script>
</body>
</html>