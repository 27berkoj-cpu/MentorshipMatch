<?php
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';
if (
    empty($_SESSION['user'])
    || (int) ($_SESSION['user']['id'] ?? 0) <= 0
) {
    header('Location: ../mainpages/login.html');
    exit;
}

else if ($_SESSION['user']['role'] === 'mentor') {
    header('Location: ../mentor/mentor-homepage.php');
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
        <title>Student Dashboard</title>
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
            <nav class="site-nav" aria-label="Student navigation">
                <a class="is-current" href="student-homepage.php" aria-current="page">Dashboard</a>
                <a href="browsing-system.php">Find mentors</a>
                <a href="student-booking.php">Book a session</a>
                <a href="sessions.php">Sessions</a>
                <a href="students-report.php">Report</a>
                <a href="profile.php">Profile</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
                <?php endif; ?>
            </nav>
        </header>

       <h1 style="color: red;"><?php  echo $_SESSION['role'];?></h1>


        <footer class="home-footer">
        <a class="footer-logo" href="../mainpages/index.html"><img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94"></a>
        <p>Helping students connect with guidance, experience, and opportunity.</p>
        <small>Chapter Name: Delaware Area Career Center</small><br>
        <small>Team Members: Joshua Berko, Thavael Noel, Shou Lin, Kyle Palermini</small><br>
        <small>Delaware, Ohio  2026-2027</small>
    </footer>
</body>
</html>

<!-- student/dashboard.html will be the main page students see after logging in.
  It should show things such as recommended mentors, upcoming sessions, pending mentor requests, notifications, 
  and quick links to important parts of the application. This serves as the central hub for the student experience. -->