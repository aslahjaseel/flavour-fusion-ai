<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FlavourFusion AI - Smart Recipe Generator</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Dancing+Script:wght@700&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1 class="hero-title">
                <span class="gradient-text">FlavourFusion AI</span>
                <br>Your Personal Recipe Assistant
            </h1>
            <p class="hero-subtitle">Transform your ingredients into delicious meals with AI-powered recipe generation</p>
            
            <?php if (!isset($_SESSION['user_id'])): ?>
                <div class="hero-buttons">
                    <a href="pages/register.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-utensils"></i> Get Started Free
                    </a>
                    <a href="pages/login.php" class="btn btn-secondary btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </a>
                </div>
            <?php else: ?>
                <div class="hero-buttons">
                    <a href="pages/recipe-generator.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-magic"></i> Generate Recipes
                    </a>
                    <a href="pages/recipe-search.php" class="btn btn-secondary btn-lg">
                        <i class="fas fa-search"></i> Search Recipes
                    </a>
                </div>
            <?php endif; ?>
        </div>
        <div class="hero-image">
            <div class="floating-ingredients">
                <div class="ingredient" style="--i:1"><i class="fas fa-carrot"></i></div>
                <div class="ingredient" style="--i:2"><i class="fas fa-drumstick-bite"></i></div>
                <div class="ingredient" style="--i:3"><i class="fas fa-cheese"></i></div>
                <div class="ingredient" style="--i:4"><i class="fas fa-leaf"></i></div>
                <div class="ingredient" style="--i:5"><i class="fas fa-pepper-hot"></i></div>
                <div class="ingredient" style="--i:6"><i class="fas fa-fish"></i></div>
                <div class="ingredient" style="--i:7"><i class="fas fa-egg"></i></div>
                <div class="ingredient" style="--i:8"><i class="fas fa-bread-slice"></i></div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">Amazing Features</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon ai">
                        <i class="fas fa-robot"></i>
                    </div>
                    <h3>AI Recipe Generator</h3>
                    <p>Generate personalized recipes from ingredients you have at home</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon nutrition">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <h3>Nutrition Analysis</h3>
                    <p>Get detailed nutritional information for every recipe</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon save">
                        <i class="fas fa-heart"></i>
                    </div>
                    <h3>Save & Organize</h3>
                    <p>Save your favorite recipes and access them anytime</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon meal">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h3>Meal Planning</h3>
                    <p>Plan your meals for the week with AI suggestions</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="how-it-works">
        <div class="container">
            <h2 class="section-title">How It Works</h2>
            <div class="steps">
                <div class="step">
                    <div class="step-number">1</div>
                    <h3>Enter Ingredients</h3>
                    <p>Tell us what ingredients you have available</p>
                </div>
                <div class="step">
                    <div class="step-number">2</div>
                    <h3>AI Magic</h3>
                    <p>Our AI analyzes and generates perfect recipes</p>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <h3>Get Recipes</h3>
                    <p>Receive detailed recipes with instructions</p>
                </div>
                <div class="step">
                    <div class="step-number">4</div>
                    <h3>Cook & Enjoy</h3>
                    <p>Follow step-by-step instructions and enjoy!</p>
                </div>
            </div>
        </div>
    </section>

    <?php include 'includes/footer.php'; ?>
    <script src="script.js"></script>
</body>
</html>