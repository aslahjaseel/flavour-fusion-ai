<?php
// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? 'Guest';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - FlavorFusion AI' : 'FlavorFusion AI - Smart Recipe Generator'; ?></title>
    
    <!-- CSS Stylesheets -->
    <link rel="stylesheet" href="<?php echo dirname($_SERVER['PHP_SELF']) === '/recipe-app/pages' ? '../style.css' : 'style.css'; ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Dancing+Script:wght@700&display=swap" rel="stylesheet">
    
    <!-- Additional CSS for specific pages -->
    <?php if (isset($additional_css)): ?>
        <style><?php echo $additional_css; ?></style>
    <?php endif; ?>
</head>
<body>
    <!-- Navigation -->
    <?php include 'navbar.php'; ?>

    <!-- Main Content -->
    <main id="main-content">