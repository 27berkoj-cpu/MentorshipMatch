<?php
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';
require_once __DIR__ .'/../database/profile.php';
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
        <title>Your Profile</title>
        <link rel="stylesheet" href="../style/dashboard.css">
        <link rel="stylesheet" href="../style/profile.css">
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
                <a href="student-homepage.php">Dashboard</a>
                <a href="browsing-system.php">Find mentors</a>
                <a href="student-booking.php">Book a session</a>
                <a href="sessions.php">Sessions</a>
                <a href="students-report.php">Report</a>
                <a class="is-current" href="profile.php" aria-current="page">Profile</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
                <?php endif; ?>
            </nav>
        </header>

        <main>
            <section class="background">
                <div class="box1">
                <h1>Background</h1>
                <p>Welcome to your profile page! Here you can view how you present yourself to others.</p>
                <a href="../images/Logo/MentorshipMatchLogo.png">I want there to be an image here for the pfp</a>
                </div>
            </section>

            <div class="box2">
                <h1>User's Name</h1>
                <h2> Bio</h2>
                <p>About themselves.</p>
                <h2> Interests</h2>
                <p>Things they selected as interests.</p>
                <h2> Achievements </h2>
                <p>Notable accomplishments.</p>
                <h2> Location and availability</h2>
                <p>Information about where they are located and when they are available.</p>

            </div>
        </main>

        <footer class="home-footer">
        <a class="footer-logo" href="../mainpages/index.html"><img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94"></a>
        <p>Helping students connect with guidance, experience, and opportunity.</p>
        <small>Chapter Name: Delaware Area Career Center</small><br>
        <small>Team Members: Joshua Berko, Thavael Noel, Shou Lin, Kyle Palermini</small><br>
        <small>Delaware, Ohio  2026-2027</small>
    </footer>
</body>
</html>

<!-- student/profile.html will allow students to view and edit their profiles. 
 It should contain their academic interests, career goals, education information, biography, and profile visibility settings. 
 Profile management is one of the required features. -->