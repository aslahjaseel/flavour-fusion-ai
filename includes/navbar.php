<?php
$current_page = basename($_SERVER['PHP_SELF']);
// Simple absolute path detection
$base_url = '/asdfgh/';
?>
<nav class="navbar">
    <div class="navbar-container">
        <a href="<?php echo $base_url; ?>index.php" class="logo">
            <i class="fas fa-utensils"></i>
            FlavorFusion AI
        </a>
        
        <button class="mobile-menu-btn" id="mobileMenuBtn">
            <i class="fas fa-bars"></i>
        </button>
        
        <div class="nav-links-wrapper" id="navLinksWrapper">
            <ul class="nav-links">
                <!-- Home -->
                <li><a href="<?php echo $base_url; ?>index.php" 
                       class="<?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i> Home
                </a></li>
                
                <?php if (isset($_SESSION['user_id'])): ?>
                    <!-- Main Features -->
                    <li class="nav-dropdown">
                        <a href="#" class="dropdown-toggle">
                            <i class="fas fa-magic"></i> Recipes <i class="fas fa-chevron-down"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="<?php echo $base_url; ?>pages/ai-recipe-generator.php">
                                <i class="fas fa-robot"></i> AI Chef
                            </a></li>
                            <li><a href="<?php echo $base_url; ?>pages/recipe-generator.php">
                                <i class="fas fa-magic"></i> Generate
                            </a></li>
                            <li><a href="<?php echo $base_url; ?>pages/recipe-search.php">
                                <i class="fas fa-search"></i> Search
                            </a></li>
                            <li><a href="<?php echo $base_url; ?>pages/create-recipe.php">
                                <i class="fas fa-plus-circle"></i> Create Recipe
                            </a></li>
                        </ul>
                    </li>
                    
                    <!-- Meal Planning -->
                    <li class="nav-dropdown">
                        <a href="#" class="dropdown-toggle">
                            <i class="fas fa-calendar-alt"></i> Plan <i class="fas fa-chevron-down"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="<?php echo $base_url; ?>pages/meal-plan.php">
                                <i class="fas fa-calendar-week"></i> Meal Plan
                            </a></li>
                            <li><a href="<?php echo $base_url; ?>pages/shopping-lists.php">
                                <i class="fas fa-shopping-cart"></i> Shopping Lists
                            </a></li>
                        </ul>
                    </li>
                    
                    <!-- Social (Direct links - no dropdown to avoid confusion) -->
                    <li><a href="<?php echo $base_url; ?>pages/social/friends.php">
                        <i class="fas fa-users"></i> Friends
                    </a></li>
                    <li><a href="<?php echo $base_url; ?>pages/social/feed.php">
                        <i class="fas fa-stream"></i> Feed
                    </a></li>
                    <li><a href="<?php echo $base_url; ?>pages/social/messages.php">
                        <i class="fas fa-comments"></i> Messages
                    </a></li>
                                       
                    <!-- My Stuff -->
                    <li class="nav-dropdown">
                        <a href="#" class="dropdown-toggle">
                            <i class="fas fa-user"></i> My Stuff <i class="fas fa-chevron-down"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a href="<?php echo $base_url; ?>pages/dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a></li>
                            <li><a href="<?php echo $base_url; ?>pages/saved-recipes.php">
                                <i class="fas fa-heart"></i> Saved Recipes
                            </a></li>
                            <li><a href="<?php echo $base_url; ?>pages/profile.php">
                                <i class="fas fa-id-card"></i> My Profile
                            </a></li>
                        </ul>
                    </li>
                    
                    <!-- Admin -->
                    <?php if ($_SESSION['user_id'] == 1): ?>
                        <li><a href="<?php echo $base_url; ?>pages/admin.php" 
                               class="<?php echo ($current_page == 'admin.php') ? 'active' : ''; ?>">
                            <i class="fas fa-crown"></i> Admin
                        </a></li>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <!-- Guest Links -->
                    <li><a href="<?php echo $base_url; ?>pages/ai-recipe-generator.php">
                        <i class="fas fa-robot"></i> AI Chef
                    </a></li>
                    <li><a href="<?php echo $base_url; ?>pages/recipe-generator.php">
                        <i class="fas fa-magic"></i> Generate
                    </a></li>
                    <li><a href="<?php echo $base_url; ?>pages/recipe-search.php">
                        <i class="fas fa-search"></i> Search
                    </a></li>
                    <li><a href="<?php echo $base_url; ?>pages/login.php">Login</a></li>
                    <li><a href="<?php echo $base_url; ?>pages/register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
        
        <div class="user-profile">
            <?php if (isset($_SESSION['user_id'])): ?>
                <button class="theme-toggle" id="themeToggle">
                    <i class="fas fa-moon"></i>
                </button>
                <div class="avatar">
                    <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
                </div>
                <div class="user-info">
                    <span class="username"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></span>
                    <a href="<?php echo $base_url; ?>pages/logout.php">Logout</a>
                </div>
            <?php else: ?>
                <a href="<?php echo $base_url; ?>pages/login.php" class="btn btn-primary btn-sm">Login</a>
                <a href="<?php echo $base_url; ?>pages/register.php" class="btn btn-secondary btn-sm">Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<style>
    .navbar {
        background: white;
        padding: 0.8rem 2rem;
        position: fixed;
        width: 100%;
        top: 0;
        z-index: 1000;
        box-shadow: 0 2px 20px rgba(0,0,0,0.1);
    }
    
    .navbar-container {
        max-width: 1400px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .logo {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration: none;
        font-size: 1.3rem;
        font-weight: 700;
        color: #667eea;
    }
    
    .mobile-menu-btn {
        display: none;
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        color: #667eea;
    }
    
    .nav-links-wrapper {
        flex: 1;
        display: flex;
        justify-content: center;
    }
    
    .nav-links {
        display: flex;
        gap: 0.3rem;
        list-style: none;
        margin: 0;
        padding: 0;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .nav-links a {
        text-decoration: none;
        color: #333;
        padding: 0.5rem 0.8rem;
        border-radius: 25px;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        gap: 0.4rem;
        font-size: 0.9rem;
    }
    
    .nav-links a:hover {
        background: #f8f9fa;
        color: #667eea;
    }
    
    .nav-links a.active {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    /* Dropdown */
    .nav-dropdown {
        position: relative;
    }
    
    .dropdown-toggle {
        cursor: pointer;
    }
    
    .dropdown-toggle .fa-chevron-down {
        font-size: 0.7rem;
        transition: transform 0.3s ease;
    }
    
    .nav-dropdown:hover .dropdown-toggle .fa-chevron-down {
        transform: rotate(180deg);
    }
    
    .dropdown-menu {
        position: absolute;
        top: 100%;
        left: 0;
        background: white;
        min-width: 180px;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        z-index: 1000;
        padding: 0.5rem 0;
        list-style: none;
        margin-top: 0.5rem;
    }
    
    .nav-dropdown:hover .dropdown-menu {
        opacity: 1;
        visibility: visible;
        margin-top: 0;
    }
    
    .dropdown-menu a {
        padding: 0.6rem 1rem;
        white-space: nowrap;
        border-radius: 0;
    }
    
    /* User Profile */
    .user-profile {
        display: flex;
        align-items: center;
        gap: 0.8rem;
    }
    
    .avatar {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
    }
    
    .user-info {
        display: flex;
        flex-direction: column;
    }
    
    .username {
        font-weight: 600;
        font-size: 0.85rem;
    }
    
    .theme-toggle {
        background: none;
        border: none;
        cursor: pointer;
        font-size: 1.2rem;
        padding: 0.5rem;
        border-radius: 50%;
        transition: all 0.3s ease;
    }
    
    .theme-toggle:hover {
        background: #f8f9fa;
    }
    
    .btn {
        padding: 0.4rem 0.8rem;
        border-radius: 25px;
        text-decoration: none;
        font-size: 0.85rem;
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    
    .btn-secondary {
        background: #f8f9fa;
        color: #333;
        border: 1px solid #dee2e6;
    }
    
    /* Dark Mode */
    body.dark-mode .navbar {
        background: #1e293b;
    }
    
    body.dark-mode .nav-links a {
        color: #cbd5e1;
    }
    
    body.dark-mode .nav-links a:hover {
        background: #334155;
    }
    
    body.dark-mode .dropdown-menu {
        background: #1e293b;
    }
    
    body.dark-mode .theme-toggle:hover {
        background: #334155;
    }
    
    /* Mobile */
    @media (max-width: 900px) {
        .mobile-menu-btn {
            display: block;
        }
        
        .nav-links-wrapper {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            z-index: 999;
        }
        
        body.dark-mode .nav-links-wrapper {
            background: #1e293b;
        }
        
        .nav-links-wrapper.active {
            max-height: 500px;
        }
        
        .nav-links {
            flex-direction: column;
            padding: 1rem;
        }
        
        .nav-links li {
            width: 100%;
        }
        
        .nav-links a {
            width: 100%;
            justify-content: flex-start;
        }
        
        .dropdown-menu {
            position: static;
            opacity: 1;
            visibility: visible;
            box-shadow: none;
            padding-left: 2rem;
            display: none;
        }
        
        .nav-dropdown.active .dropdown-menu {
            display: block;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Mobile menu
        const mobileBtn = document.getElementById('mobileMenuBtn');
        const navWrapper = document.getElementById('navLinksWrapper');
        if (mobileBtn) {
            mobileBtn.onclick = () => navWrapper.classList.toggle('active');
        }
        
        // Mobile dropdowns
        document.querySelectorAll('.nav-dropdown').forEach(dropdown => {
            const toggle = dropdown.querySelector('.dropdown-toggle');
            toggle.onclick = (e) => {
                if (window.innerWidth <= 900) {
                    e.preventDefault();
                    dropdown.classList.toggle('active');
                }
            };
        });
        
        // Theme toggle
        const themeToggle = document.getElementById('themeToggle');
        if (themeToggle) {
            themeToggle.onclick = () => {
                document.body.classList.toggle('dark-mode');
                const isDark = document.body.classList.contains('dark-mode');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
                themeToggle.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
            };
            if (localStorage.getItem('theme') === 'dark') {
                document.body.classList.add('dark-mode');
                themeToggle.innerHTML = '<i class="fas fa-sun"></i>';
            }
        }
    });
</script>