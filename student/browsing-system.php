<?php

require_once __DIR__. '/../database/session.php';
require_once __DIR__ . '/../database/server.php'; //grab the files need to access database and the session

if (
    empty($_SESSION['user'])
    || ($_SESSION['user']['role'] ?? '') !== 'student'
    || (int) ($_SESSION['user']['id'] ?? 0) <= 0
) { //redirect user to signup if they are not signed in as a student
    header('Location: ../mainpages/login.html');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // Enable MySQLi exceptions before creating a connection.
require_once __DIR__ . '/../web app features/searchbar.php';

$searchQuery = $_GET['search'] ?? '';
$searchQuery = is_string($searchQuery) ? trim($searchQuery) : '';

$field = $_GET['field'] ?? 'all';
$field = is_string($field) && array_key_exists($field, SEARCH_FIELDS_BROWSING_SYSTEM) ? $field : 'all';

$errors = []; //Make an empty array to hold errors
$mentors = []; //Make an empty array to hold the mentors
$mentorLoadError = ''; //Make an empty string to hold errors
$db = null;

try {
    $database = new DBConn();
    $db = $database->get_connection();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $mentorLoadError = 'Database unavailable. Please try again later.';
}

if ($db !== null) {
    try {
        $mentors = findMentorsForBrowsing($db, $searchQuery, $field);
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $mentorLoadError = 'Mentor list could not be loaded. Please try again later.';
    }
}

function mentorBrowsingPictureUrl(?string $picturePath): string
{
    $picturePath = trim($picturePath ?? '');
    $default = '../Images/DefaultProfilePics/DefaultAcc1.png';

    if ($picturePath === '') {
        return $default;
    }
    if (preg_match('/^(?:https?:)?\/\//i', $picturePath) === 1 || str_starts_with($picturePath, 'data:image/')) {
        return $picturePath;
    }
    if (str_starts_with($picturePath, '/')) {
        return $picturePath;
    }
    if (str_starts_with($picturePath, './Images/')) {
        return '../' . substr($picturePath, 2);
    }
    if (str_starts_with($picturePath, '../')) {
        return $picturePath;
    }
    if (str_starts_with($picturePath, 'Images/')) {
        return '../' . $picturePath;
    }

    return $picturePath;
}

?><!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Find Mentors</title>
        <link rel="stylesheet" href="../style/style.css">
        <link rel="stylesheet" href="../style/dashboard.css">
        <link rel="stylesheet" href="../style/navbar.css?v=2">
        <link rel="stylesheet" href="../style/forms.css">
        <link rel="stylesheet" href="../style/searchpage.css?v=2">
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

    <main class="browsing-box">
    <?php SearchbarMentorBrowsing($searchQuery, $field); ?>
    <section>
        <div class="results"> <!-- Give class results flexbox so results display in in a grid horizontally. -->
            <?php if ($mentorLoadError !== ''): ?>
                <p role="alert"><?= htmlspecialchars($mentorLoadError, ENT_QUOTES, 'UTF-8') ?></p> <!-- Display error message if there was an error loading mentors -->
            <?php elseif (empty($mentors)): ?>
                <p>There are no mentors</p> <!-- Display message if there are no mentors -->
            <?php else: ?>
                <?php foreach ($mentors as $mentor): ?> <!-- Loop through each mentor and display their name and current career -->
                    <?php
                    $mentorName = trim($mentor['first_name'] . ' ' . $mentor['last_name']);
                    $currentCareer = trim($mentor['current_career'] ?? '');
                    $pictureUrl = mentorBrowsingPictureUrl($mentor['picture_path'] ?? null);
                    ?>
                    <div class="entry">
                        <img class="mentor-photo" src="<?= htmlspecialchars($pictureUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($mentorName ?: 'Mentor', ENT_QUOTES, 'UTF-8') ?> profile picture" onerror="this.onerror=null;this.src='../Images/DefaultProfilePics/DefaultAcc1.png';">
                        <h3><?= htmlspecialchars($mentorName, ENT_QUOTES, 'UTF-8') ?></h3>
                        <p>Current Career: <?= htmlspecialchars($currentCareer ?: 'Not provided', ENT_QUOTES, 'UTF-8') ?></p>
                        <a href="../student/mentor-profile.php?mentor_id=<?= htmlspecialchars($mentor['id'] ?? '', ENT_QUOTES, 'UTF-8') ?>">View Full Profile</a>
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