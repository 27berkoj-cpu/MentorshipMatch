<?php
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php'; //Grab files in order to access the variable and session variables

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


$studentId = (int) $_SESSION['user']['id'];
$sessionId = filter_var(
    $_SERVER['REQUEST_METHOD'] === 'POST'
        ? ($_POST['session_id'] ?? null)
        : ($_GET['session_id'] ?? null),
    FILTER_VALIDATE_INT
);
$error = '';
$success = '';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = new DBConn();
$conn = $database->get_connection();
$mentor = null;

if (!$sessionId || $sessionId < 1) { //If statement is used to ensure a valid session id is in use
    $error = 'Choose an accepted session before leaving a review.';
} else {
    $getMentor = $conn->prepare( 
        'SELECT m.mentor_id, m.first_name, m.last_name
           FROM session_requests r
           JOIN mentorstb m ON m.mentor_id = r.mentor_id
          WHERE r.student_id = ? AND r.id = ? AND r.status = "accepted"
          LIMIT 1'
    ); // Get mentor info from accepted session request by student ID and session ID
    $getMentor->bind_param('ii', $studentId, $sessionId);
    $getMentor->execute();
    $mentor = $getMentor->get_result()->fetch_assoc();
    $getMentor->close();

    if (!$mentor) {
        $error = 'You can only review mentors from your accepted sessions.';
    }
}

// IMPORTANT: DO THIS: Add CSRF token generation and validation for an extra level of security.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $mentorId = (int) $mentor['mentor_id'];
    $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
    $comments = trim($_POST['comments'] ?? '');

    if ($rating === false || $rating < 1 || $rating > 5) {
        $error = 'Choose a rating from 1 to 5 stars.';
    } elseif (strlen($comments) > 60000) {
        $error = 'Your review must be 60000 characters or fewer.';
    } else {
        try {
            $noDuplicates = $conn->prepare(
                'SELECT reviews_id
                   FROM reviews
                  WHERE student_id = ? AND mentor_id = ?
                  LIMIT 1'
            );
            $noDuplicates->bind_param('ii', $studentId, $mentorId);
            $noDuplicates->execute();
            $duplicate = $noDuplicates->get_result()->fetch_assoc();
            $noDuplicates->close();

            if ($duplicate) {
                $error = 'You have already submitted a review for this mentor.';
            } else {
                $insert = $conn->prepare(
                    'INSERT INTO reviews (student_id, mentor_id, rating, review_msg)
                     VALUES (?, ?, ?, ?)'
                );
                $insert->bind_param('iiis', $studentId, $mentorId, $rating, $comments);
                $insert->execute();
                $insert->close();

                //Calculate the new average rating for the mentor
                $getReviews = $conn->prepare(
                    'SELECT AVG(rating) AS avg_rating
                       FROM reviews
                      WHERE mentor_id = ?'
                );
                $getReviews->bind_param('i', $mentorId);
                $getReviews->execute();

                $reviewData = $getReviews->get_result()->fetch_assoc();
                $getReviews->close();

                //Update the mentor's average rating in the mentors table
                $avgRating = round($reviewData['avg_rating'] ?? 0, 2); //round to 2 decimal places (the 0 is a fallback in case there are no reviews yet)
                $updateRating = $conn->prepare('UPDATE mentorstb SET rating = ? WHERE mentor_id = ?');
                $updateRating->bind_param('di', $avgRating, $mentorId);
                $updateRating->execute();
                $updateRating->close();

                $success = 'Thank you. Your review has been submitted.';
            }
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $error = 'The review could not be saved. Please try again later.';
        }
        
        
    }
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Student Reviews</title>
        <link rel="stylesheet" href="../style/style.css">
        <link rel="stylesheet" href="../style/dashboard.css">
        <link rel="stylesheet" href="../style/navbar.css">
        <link rel="stylesheet" href="../style/forms.css">
        <link rel="stylesheet" href="../style/student-reviews.css">
        <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.png" type="image/png">
    </head>
    <body class="student-review">
        <header class="site-header">
            <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
                <img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94">
            </a>
            <nav class="site-nav" aria-label="Student navigation">
                <a href="sessions.php">&larr; Back to sessions</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
                <?php endif; ?>
            </nav>
        </header>

        <main>
            <div class="review-shell">
                <div class="review-heading">
                    <h1>Tell us how your session was</h1>
                </div>

                <form class="student-reviews" method="post" action="student-reviews.php">
                    <input type="hidden" name="session_id" value="<?php echo $sessionId ? (int) $sessionId : ''; ?>">

                    <?php if ($mentor): ?>
                        <p class="review-person">Reviewing <?php echo htmlspecialchars($mentor['first_name'] . ' ' . $mentor['last_name']); ?></p>
                    <?php endif; ?>
                    <?php if ($success !== ''): ?>
                        <p role="status"><?php echo htmlspecialchars($success); ?></p>
                    <?php endif; ?>
                    <?php if ($error !== ''): ?>
                        <p role="alert"><?php echo htmlspecialchars($error); ?></p>
                    <?php endif; ?>

                    <fieldset class="star-rating">
                        <legend>Rate your experience</legend>
                        <div class="star-options">
                            <input type="radio" id="star5" name="rating" value="5">
                            <label for="star5" title="5 stars">&#9733;</label>

                            <input type="radio" id="star4" name="rating" value="4">
                            <label for="star4" title="4 stars">&#9733;</label>

                            <input type="radio" id="star3" name="rating" value="3">
                            <label for="star3" title="3 stars">&#9733;</label>

                            <input type="radio" id="star2" name="rating" value="2">
                            <label for="star2" title="2 stars">&#9733;</label>

                            <input type="radio" id="star1" name="rating" value="1" required>
                            <label for="star1" title="1 star">&#9733;</label>
                        </div>
                    </fieldset>

                    <div class="review-field">
                        <label for="review-comments">Why did you give this rating?</label>
                        <textarea id="review-comments" name="comments" maxlength="60000"
                            placeholder="Share what helped, what you learned, or how the mentor could improve."></textarea>
                    </div>

                    <div class="review-actions">
                        <button class="review-submit" type="submit">Submit review</button>
                    </div>
                </form>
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