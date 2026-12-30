<?php
// Load database access and session configuration.
require_once __DIR__ . '/../database/server.php';
require_once __DIR__ . '/../database/session.php'; //
DBConn::check_ifmentor(); // Check if the user is a mentor, if not redirect to login page

// Create a database connection for dashboard data.
$database = new DBConn();
$conn = $database->get_connection();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Mentor Dashboard</title>
        <link rel="stylesheet" href="../style/style.css">
        <link rel="stylesheet" href="../style/dashboard.css">
        <link rel="stylesheet" href="../style/navbar.css">
        <link rel="stylesheet" href="../style/forms.css">   
        <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.webp" type="image/webp">  
    </head>
    <body>
        <!-- Mentor navigation -->
        <header class="site-header">
            <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
                <img src="../Images/Logo/MentorshipMatchLogo.webp" alt="MentorshipMatch logo" width="125" height="94">
            </a>
            <nav class="site-nav" aria-label="Mentor navigation">
                <a class="is-current" href="mentor-homepage.php" aria-current="page">Dashboard</a>
                <a href="requests.php">Requests</a>
                <a href="view-reviews.php">Reviews</a>
                <a href="mentor-report.php">Report</a>
                <a href="../web%20app%20features/profile.php">Profile</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
                <?php endif; ?>
            </nav>
        </header>
        <!-- Page footer -->
        <footer class="home-footer">
        <a class="footer-logo" href="../mainpages/index.html">
            <img src="../Images/Logo/MentorshipMatchLogo.webp" alt="MentorshipMatch logo" width="125" height="94">
        </a>
        <p>Helping students connect with guidance, experience, and opportunity.</p>
        <small>Chapter Name: Delaware Area Career Center</small><br>
        <small>Team Members: Joshua Berko, Thavael Noel, Shou Lin, Kyle Palermini</small><br>
        <small>Delaware, Ohio  2026-2027</small>
    </footer>
</body>
</html>

<!-- mentor/dashboard.html will be the mentor's main dashboard. 
 It should show pending student requests, upcoming sessions, notifications, and useful statistics.
  The mentor needs a dedicated interface rather than simply using the student interface. -->