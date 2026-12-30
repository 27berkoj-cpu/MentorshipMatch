<?php
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';
DBConn::check_ifstudent(); // Check if the user is a student, if not redirect to login page
$database = new DBConn();
$conn = $database->get_connection();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report a User</title>
    <link rel="stylesheet" href="../style/style.css">
    <link rel="stylesheet" href="../style/dashboard.css">
    <link rel="stylesheet" href="../style/navbar.css">
    <link rel="stylesheet" href="../style/forms.css">
    <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.webp" type="image/webp">
</head>
<body>
    <header class="site-header">
        <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
            <img src="../Images/Logo/MentorshipMatchLogo.webp" alt="MentorshipMatch logo" width="125" height="94">
        </a>
        <nav class="site-nav" aria-label="Student navigation">
            <a href="student-homepage.php">Dashboard</a>
            <a href="browsing-system.php">Find mentors</a>
            <a href="student-booking.php">Book a session</a>
            <a href="sessions.php">Sessions</a>
            <a class="is-current" href="students-report.php" aria-current="page">Report</a>
            <a href="../web%20app%20features/profile.php">Profile</a>
            <?php if (isset($_SESSION['user'])): ?>
                <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
            <?php endif; ?>
        </nav>
    </header>






    <footer class="home-footer">
            <a class="footer-logo" href="../mainpages/index.html"><img src="../Images/Logo/MentorshipMatchLogo.webp" alt="MentorshipMatch logo" width="125" height="94"></a>
            <p>Helping students connect with guidance, experience, and opportunity.</p>
            <small>Chapter Name: Delaware Area Career Center</small><br>
            <small>Team Members: Joshua Berko, Thavael Noel, Shou Lin, Kyle Palermini</small><br>
            <small>Delaware, Ohio  2026-2027</small>
    </footer>
</body>
</html>