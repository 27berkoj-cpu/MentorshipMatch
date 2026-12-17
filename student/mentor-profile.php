<?php
require_once __DIR__ . '/../database/session.php';
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Mentor Profile</title>
                <link rel="stylesheet" href="../style/dashboard.css">
                <link rel="stylesheet" href="../style/navbar.css">
                <link rel="stylesheet" href="../style/forms.css">  
                <link rel="stylesheet" href="../style/ment-profile.css">    
                <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.png" type="image/png"> 
        </head>
    <body>
                <header class="site-header">
            <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
                <img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94">
            </a>
            <nav class="site-nav" aria-label="Student navigation">
                <a href="student-homepage.php">Dashboard</a>
                <a class="is-current" href="browsing-system.php" aria-current="page">Find mentors</a>
                <a href="student-booking.php">Book a session</a>
                <a href="sessions.php">Sessions</a>
                <a href="students-report.php">Report</a>
                <a href="profile.php">Profile</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
                <?php endif; ?>
            </nav>
        </header>
        <section class="profile-page">

        <div class="profile-container">
            <img class="profile-picture" src="../Images/Users/mentor-profile-picture.png" alt="Mentor profile picture"> 
            <div class="namedetails">
                <h1> John Doe </h1>
                <p> john.doe@example.com </p>
            </div>
            
        </div>
        <div class="profiledetails">
                <h3>About Me</h3>
                <p class="about-me">Haec pars de me, quae omnino inutilis est — quamquam eam fere nemo umquam legit — plerumque aliis pudorem aut offensionem movet.</p>
                <h3>CC</h3>
                <p>I don't remember what CC is but I know you're gonna have to do some php here. Probably some simple inserts.</p>
        </div>
        <!-- If blah blah blah then insert: -->
        <br>
        <div class="reviews">  
            <h2>Reviews</h2>
            <div class="review">
                <h3>Jane Smith <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9734;</span> </h3>
                <p>John was an amazing mentor! He really helped me understand the concepts I was struggling with and gave me great advice for my future career. Highly recommend!</p>
            </div>

            <div class="review">
                <h3>Jane Smith <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9734;</span> </h3>
                <p>John was an amazing mentor! He really helped me understand the concepts I was struggling with and gave me great advice for my future career. Highly recommend!</p>
            </div>
            <div class="review">
                <h3>Jane Smith <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9734;</span> </h3>
                <p>John was an amazing mentor! He really helped me understand the concepts I was struggling with and gave me great advice for my future career. Highly recommend!</p>
            </div>
            <div class="review">
                <h3>Jane Smith <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9734;</span> </h3>
                <p>John was an amazing mentor! He really helped me understand the concepts I was struggling with and gave me great advice for my future career. Highly recommend!</p>
            </div>
        </div>
        <br>
        </section>

        <footer class="home-footer">
        <a class="footer-logo" href="../mainpages/index.html"><img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94"></a>
        <p>Helping students connect with guidance, experience, and opportunity.</p>
        <small>Chapter Name: Delaware Area Career Center</small><br>
        <small>Team Members: Joshua Berko, Thavael Noel, Shou Lin, Kyle Palermini</small><br>
        <small>Delaware, Ohio  2026-2027</small>
    </footer>
</body>
</html>
