<?php
// Load session, database, profile, and field helpers.
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';
require_once __DIR__ . '/../database/profile.php';
require_once __DIR__ . '/../database/field.php';
require_once __DIR__ . '/../database/optimized.php';

DBConn::check_ifstudent(); // Check if the user is a student, if not redirect to login page
$mentorId = isset($_GET['mentor_id']) ? (int) $_GET['mentor_id'] : null;
$errors = "";
$mentor = null;
$mentorReviews = [];
$mentorFields = [];
$fieldsError = "";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Load the selected mentor's profile, reviews, and fields.
if ($mentorId !== null && $mentorId > 0) {
    $mentor = getProfileById($mentorId, 'mentor');
    try {
        $mentorReviews = getMentorReviews($mentorId);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $errors = 'Unable to load reviews right now.';
    }

    try {
        $db = (new DBConn())->get_connection();
        $fieldsQuery = $db->prepare(
            'SELECT f.field
             FROM mentor_field mf
             JOIN feilds f ON f.idfields = mf.mf_field
             WHERE mf.mf_mentor = ?
             ORDER BY f.field'
        );
        $fieldsQuery->bind_param('i', $mentorId);
        $fieldsQuery->execute();
        $fieldsResult = $fieldsQuery->get_result();
        while ($field = $fieldsResult->fetch_assoc()) {
            $mentorFields[] = $field['field'];
        }
        $fieldsQuery->close();
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $fieldsError = 'Unable to load fields right now.';
    }
}


?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars(($mentor['first_name'] ?? '') . ' ' . ($mentor['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>'s Profile</title>
                <link rel="stylesheet" href="../style/style.css">
                <link rel="stylesheet" href="../style/dashboard.css">
                <link rel="stylesheet" href="../style/navbar.css">
                <link rel="stylesheet" href="../style/forms.css">  
                <link rel="stylesheet" href="../style/ment-profile.css">
                <link rel="stylesheet" href="../style/report-button.css">
                <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.webp" type="image/webp"> 
        </head>
    <body>
            <!-- Student nav bar -->
        <header class="site-header">
            <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
                <img src="../Images/Logo/MentorshipMatchLogo.webp" alt="MentorshipMatch logo" width="125" height="94">
            </a>
            <nav class="site-nav" aria-label="Student navigation">
                <a href="browsing-system.php">&larr; Back to mentors browsing</a>
            </nav>
        </header>
        <!-- Mentor profile details -->
        <section class="profile-page">

        <div class="profile-container">
            <img class="profile-picture" src="<?php echo htmlspecialchars(thumbnailProfileUrl((string) ($mentor['picture_path'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" alt="Mentor profile picture"> 
            <div class="namedetails">
            <h1><?php echo htmlspecialchars(($mentor['first_name'] ?? '') . ' ' . ($mentor['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>                <p> My Email:<?php echo htmlspecialchars($mentor['email'] ?? '', ENT_QUOTES, 'UTF-8') ?> </p>
            </div>
            
        </div>
        <div class="profiledetails">
                <h3>About Me</h3>
                <p class="about-me"> <?php echo htmlspecialchars($mentor['about_me'] ?? '', ENT_QUOTES, 'UTF-8') ?> </p>
                <h3>Current Career</h3>
                <p> <?php echo htmlspecialchars($mentor['current_career'] ?? '', ENT_QUOTES, 'UTF-8') ?> </p>
        </div>
        <br>
        <div class="reviews">
            <h2>Reviews</h2>
            <?php if ($errors !== ''): ?>
                <p role="alert"><?php echo htmlspecialchars($errors, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php elseif (!$mentorReviews): ?>
                <p>No reviews yet.</p>
            <?php else: ?>
                <?php foreach ($mentorReviews as $review): ?>
                    <div class="review">
                        <h3>Student's Name: <?php echo htmlspecialchars($review['student_name'] ?? 'Student', ENT_QUOTES, 'UTF-8'); ?></h3>
                        <?php
                        $rating = max(0, min(5, (int) ($review['rating'] ?? 0)));
                        ?>
                        <div class="review-stars" role="img" aria-label="<?php echo $rating; ?> out of 5 stars">
                            <?php for ($star = 1; $star <= 5; $star++): ?>
                                <?php if ($star <= $rating): ?>
                                    <span aria-hidden="true" class="star-filled">&#9733;</span>
                                <?php else: ?>
                                    <span aria-hidden="true" class="star-empty">&#9734;</span>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                        <?php if (trim((string) ($review['review_msg'] ?? '')) !== ''): ?>
                            <p><?php echo htmlspecialchars($review['review_msg'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class = "mentor-fields">
            <h2>My Fields</h2>
            <?php if ($fieldsError !== ''): ?>
                <p role="alert"><?php echo htmlspecialchars($fieldsError, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php elseif (!$mentorFields): ?>
                <p>No fields listed.</p>
            <?php else: ?>
                <ul class="mentor-field-list">
                    <?php foreach ($mentorFields as $field): ?>
                        <li><?php echo htmlspecialchars($field, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <br>
        <a href="../web app features/report.php $studentId ?>&role=<?= 'mentor' ?>">
        <button type="button">Report Mentor</button>
        </a> 
        </section>

        <!-- Page footer -->
        <footer class="home-footer">
        <a class="footer-logo" href="../mainpages/index.html"><img src="../Images/Logo/MentorshipMatchLogo.webp" alt="MentorshipMatch logo" width="125" height="94"></a>
        <p>Helping students connect with guidance, experience, and opportunity.</p>
        <small>Chapter Name: Delaware Area Career Center</small><br>
        <small>Team Members: Joshua Berko, Thavael Noel, Shou Lin, Kyle Palermini</small><br>
        <small>Delaware, Ohio  2026-2027</small>
    </footer>
</body>
</html>
