<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <h3>FlavorFusion AI</h3>
                <p>Your personal AI-powered recipe assistant. Transform ingredients into delicious meals with smart suggestions and nutrition analysis.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-pinterest"></i></a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="<?php echo dirname($_SERVER['PHP_SELF']) === '/recipe-app/pages' ? '../index.php' : 'index.php'; ?>">Home</a></li>
                    <li><a href="recipe-generator.php">Recipe Generator</a></li>
                    <li><a href="recipe-search.php">Search Recipes</a></li>
                    <li><a href="saved-recipes.php">Saved Recipes</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Features</h3>
                <ul class="footer-links">
                    <li><a href="#">AI Recipe Generation</a></li>
                    <li><a href="#">Nutrition Analysis</a></li>
                    <li><a href="#">Meal Planning</a></li>
                    <li><a href="#">Shopping Lists</a></li>
                    <li><a href="#">Recipe Collections</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Contact Us</h3>
                <ul class="footer-links">
                    <li><i class="fas fa-envelope"></i> support@flavorfusion.ai</li>
                    <li><i class="fas fa-phone"></i> +1 (555) 123-4567</li>
                    <li><i class="fas fa-map-marker-alt"></i> 123 Food Street, Kitchen City</li>
                </ul>
            </div>
        </div>
        
        <div class="copyright">
            <p>&copy; <?php echo date('Y'); ?> FlavorFusion AI. All rights reserved.</p>
            <p class="footer-links">
                <a href="#">Privacy Policy</a> | 
                <a href="#">Terms of Service</a> | 
                <a href="#">Cookie Policy</a>
            </p>
        </div>
    </div>
</footer>

<style>
    .footer {
        background: #121826;
        color: white;
        padding: 3rem 2rem;
        margin-top: 3rem;
    }
    
    .container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .footer-content {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 2rem;
        margin-bottom: 2rem;
    }
    
    .footer-section h3 {
        margin-bottom: 1rem;
        color: white;
    }
    
    .footer-section p {
        color: #cbd5e0;
        line-height: 1.6;
        margin-bottom: 1rem;
    }
    
    .social-links {
        display: flex;
        gap: 1rem;
    }
    
    .social-links a {
        width: 40px;
        height: 40px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        text-decoration: none;
        transition: background 0.3s ease;
    }
    
    .social-links a:hover {
        background: #667eea;
    }
    
    .footer-links {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    
    .footer-links li {
        margin-bottom: 0.8rem;
    }
    
    .footer-links a {
        color: #cbd5e0;
        text-decoration: none;
        transition: color 0.3s ease;
    }
    
    .footer-links a:hover {
        color: white;
    }
    
    .footer-links i {
        width: 20px;
        margin-right: 0.5rem;
        color: #667eea;
    }
    
    .copyright {
        text-align: center;
        padding-top: 2rem;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        color: #cbd5e0;
    }
    
    .footer-links {
        margin-top: 0.5rem;
    }
    
    .footer-links a {
        color: #cbd5e0;
        text-decoration: none;
        margin: 0 0.5rem;
    }
    
    .footer-links a:hover {
        color: white;
    }
    
    @media (max-width: 768px) {
        .footer-content {
            grid-template-columns: 1fr;
        }
    }
</style>