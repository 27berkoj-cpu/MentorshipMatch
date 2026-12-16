<?php

require_once __DIR__. '/../database/session.php';
require_once __DIR__ . '/../database/server.php'; //grab the files need to access database and the session
require_once __DIR__ . '/../web app features/searchbar.php'; // grab the file that contains the search bar function

if (
    empty($_SESSION['user'])
    || ($_SESSION['user']['role'] ?? '') !== 'student'
    || (int) ($_SESSION['user']['id'] ?? 0) <= 0
) { //redirect user to signup if they are not signed in as a student
    header('Location: ../mainpages/login.html');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); //set up database connection and load query error handling
$database = new DBConn();
$db = $database->get_connection();

$errors = []; //Make an empty array to hold errors
$mentors = []; //Make an empty array to hold the mentors
$mentorLoadError = ''; //Make an empty string to hold  errors
$searchQuery = $_GET['search'] ?? ''; //Get the search query from the URL parameter 'search', if there is no search query set it to empty.
$searchQuery = is_string($searchQuery) ? trim($searchQuery) : ''; //Validate that the search query is a string and have no whitespace at the beginning or end of the string. If it is not a string, set it to an empty string.

try {
    $mentors = findMentorsForBrowsing($db, $searchQuery);
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $mentorLoadError = 'Mentor list could not be loaded. Please try again later.';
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
    <?php SearchbarMentorBrowsing($searchQuery); ?>
    <section>
        <div class="results"> <!-- Give class results flexbox so results display in in a grid horizontally. -->
            <?php if ($mentorLoadError !== ''): ?>
                <p role="alert"><?= htmlspecialchars($mentorLoadError, ENT_QUOTES, 'UTF-8') ?></p> <!-- Display error message if there was an error loading mentors -->
            <?php elseif (empty($mentors)): ?>
                <p><?= $searchQuery !== '' ? 'No mentors match your search.' : 'There are no mentors.' ?></p>
            <?php else: ?>
                <?php foreach ($mentors as $mentor): ?> <!-- Loop through each mentor and display their name and current career -->
                    <?php
                    $mentorName = trim($mentor['first_name'] . ' ' . $mentor['last_name']);
                    $currentCareer = trim($mentor['current_career'] ?? '');
                    ?>
                    <div class="entry">
                        <img src="<?= htmlspecialchars($mentor['picture_path'] ?? '', ENT_QUOTES, 'UTF-8') ?>" alt="Profile picture" id="photo">
                        <h3><?= htmlspecialchars($mentorName, ENT_QUOTES, 'UTF-8') ?></h3>
                        <p>Current Career: <?= htmlspecialchars($currentCareer ?: 'Not provided', ENT_QUOTES, 'UTF-8') ?></p>
                        <a href="../student/mentor-profile.php">View Full Profile</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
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