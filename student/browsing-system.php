<?php

require_once __DIR__. '/../database/session.php';
require_once __DIR__ . '/../database/server.php'; //grab the files need to access database and the session

if(empty($_SESSION['user']) || ($_SESSION['user']['role']) !== 'student'){ //redirect user to signup if they are not signed in as a student
    header('Location: ../mainpages/login.html');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); //set up database connection and load query error handling
$database = new DBConn();
$db = $database->get_connection();

$errors = [];
$mentors = [];
$mentorLoadError = '';

try{ //continue from this 12/14
    $query $db-> prepare(SELECT CONTACT_WS(\'\',m.first_name,m.last_name) AS mentor, m.curret_career as current career
    FROM mentorstb '));
    if (!$query){
        throw new RuntimeException('Unable to prepare session query: ' . $db->error);
    }
}




?><!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Find Mentors</title>
        <link rel="stylesheet" href="../style/style.css">
        <link rel="stylesheet" href="../style/dashboard.css">
        <link rel="stylesheet" href="../style/navbar.css">
        <link rel="stylesheet" href="../style/forms.css">
        <link rel="stylesheet" href="../style/searchpage.css">
        <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.png" type="image/png"> 
    </head>
    <body>
        <header class="site-header">
            <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
                <img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94">
            </a>
            <nav class="site-nav" aria-label="Student navigation">
                <a href="student-homepage.html">Dashboard</a>
                <a class="is-current" href="browsing-system.php" aria-current="page">Find mentors</a>
                <a href="student-booking.php">Book a session</a>
                <a href="sessions.php">Sessions</a>
                <a href="students-report.php">Report</a>
                <a href="profile.html">Profile</a>
            </nav>
        </header>

    <main class="browsing-box">
    <div class="searchbar">
        <input class="search" type="text" placeholder="Search...">
        <button class="search button" type="submit">Search</button>
    </div>
    <section>
        <div class="results"> <!-- Give class results flexbox so results display in in a grid horizontally. -->
            <!-- Display results here -->
            <!-- Example result -->
            <div class="entry">            
                <img src="../Images/index.html/heroimage.JPG" alt=Profile Picture id = photo width=70px height=70x>
                <h3>Mentor Name:</h3>
                <p>Current Career:</p> 
                <a href="../student/mentor-profile.php">View Full Profile</a>
            </div> 
            
        </div>
    </section>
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

<!-- student/mentors.html will allow students to browse available mentors. 
 It should include a search bar, filters, mentor cards, areas of expertise, career fields, and possibly availability. 
 This is important because the scenario specifically requires students to be able to browse and request mentors. -->