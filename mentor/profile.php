<?php
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php'; //Grab files in order to access the variable and session variables
if ( //If statements are use to redirect the user if they are not the intended to view this page and for protection
    empty($_SESSION['user'])
    || (int) ($_SESSION['user']['id'] ?? 0) <= 0
) {
    header('Location: ../mainpages/login.html');
    exit;
}

else if ($_SESSION['user']['role'] === 'student') {
    header('Location: ../student/student-homepage.php');
    exit;
}
else if ($_SESSION['user']['role'] === 'admin') {
    header('Location: ../admin/dashboard.html');
    exit;
}

?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Your Profile</title>
            <link rel="stylesheet" href="../style/style.css">
        <link rel="stylesheet" href="../style/dashboard.css">
        <link rel="stylesheet" href="../style/navbar.css">
        <link rel="stylesheet" href="../style/forms.css">    
        <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.png" type="image/png"> 
    </head>
    <body>
        <header class="site-header">
            <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
                <img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94">
            </a>
            <nav class="site-nav" aria-label="Mentor navigation">
                <a href="mentor-homepage.php">Dashboard</a>
                <a href="requests.php">Requests</a>
                <a href="view-reviews.php">Reviews</a>
                <a href="mentor-report.php">Report</a>
                <a class="is-current" href="profile.php" aria-current="page">Profile</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
                <?php endif; ?>
            </nav>
        </header>
        <footer class="home-footer">
        <a class="footer-logo" href="../mainpages/index.html">
            <img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94">
        </a>
        <p>Helping students connect with guidance, experience, and opportunity.</p>
        <small>Chapter Name: Delaware Area Career Center</small><br>
        <small>Team Members: Joshua Berko, Thavael Noel, Shou Lin, Kyle Palermini</small><br>
        <small>Delaware, Ohio  2026-2027</small>
    </footer>
</body>
</html>

<!-- mentor/profile.php will contain the mentor's professional profile.
It should include their profession, expertise, company or organization if applicable, biography, career experience, and availability. 
 Students will see this information when browsing mentors. -->