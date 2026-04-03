<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>La Guerra Palace | Luxury & Experience</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Montserrat:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <link rel="stylesheet" href="../assets/css/site.css">
    <link rel="stylesheet" href="../assets/css/animations.css">
</head>
<body>

<nav class="navbar">
    <div class="nav-container">
        <div class="logo">
            <a href="home.php">
                <span class="gold-text">LA GUERRA</span> PALACE
            </a>
        </div>
        
        <ul class="nav-menu">
            <li><a href="home.php" class="nav-link">Home</a></li>
            <li><a href="about.php" class="nav-link">About</a></li>
            <li><a href="rooms_public.php" class="nav-link">Room</a></li>
            <li><a href="gallery.php" class="nav-link">Gallery</a></li>
            <li><a href="review.php" class="nav-link">Review</a></li>
            <li><a href="faq.php" class="nav-link">Faq</a></li>
        </ul>

        <div class="nav-actions">
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="dashboard.php" class="btn-admin"><i class="fas fa-user-shield"></i> Admin</a>
                <a href="../auth/logout.php" class="btn-logout">Logout</a>
            <?php else: ?>
                <a href="../auth/login.php" class="btn-staff">Staff Login</a>
            <?php endif; ?>
        </div>
    </div>
</nav>