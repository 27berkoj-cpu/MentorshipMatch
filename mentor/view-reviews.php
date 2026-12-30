<?php
// Load session and database configuration.
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';
DBConn::check_ifmentor(); // Check if the user is a mentor, if not redirect to login page
$database = new DBConn();
$conn = $database->get_connection();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mentorId = (int) $_SESSION['user']['id'];
$reviews = [];
$reviewsError = '';

// Load reviews submitted for the signed-in mentor.
try {
    $query = $conn->prepare(
        'SELECT r.reviews_id, r.rating, r.review_msg, r.created_at,
                CONCAT_WS(\' \', s.first_name, s.last_name) AS student_name
           FROM reviews r
           JOIN studentstb s ON s.student_id = r.student_id
          WHERE r.mentor_id = ?
          ORDER BY r.created_at DESC'
    );
    $query->bind_param('i', $mentorId);
    $query->execute();
    $reviews = $query->get_result()->fetch_all(MYSQLI_ASSOC);
    $query->close();
} catch (Throwable $e) {
    error_log($e->getMessage());
    $reviewsError = 'Unable to load reviews right now.';
}

?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Mentor Reviews</title>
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
                <a href="mentor-homepage.php">Dashboard</a>
                <a href="requests.php">Requests</a>
                <a class="is-current" href="view-reviews.php" aria-current="page">Reviews</a>
                <a href="mentor-report.php">Report</a>
                <a href="../web%20app%20features/profile.php">Profile</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
                <?php endif; ?>
            </nav>
        </header>

        <!-- Mentor review list -->
        <main>
            <h1 style="color: black;">Your Reviews</h1>
            <?php if ($reviewsError !== ''): ?>
                <p role="alert"><?php echo htmlspecialchars($reviewsError); ?></p>
            <?php elseif (!$reviews): ?>
                <p style="color: black;">You do not have any reviews yet.</p>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <article>
                        <h2><?php echo htmlspecialchars($review['student_name']); ?></h2>
                        <p><strong>Rating:</strong> <?php echo (int) $review['rating']; ?> / 5</p>
                        <?php if (trim((string) $review['review_msg']) !== ''): ?>
                            <p><?php echo htmlspecialchars($review['review_msg']); ?></p>
                        <?php endif; ?>
                        <small><?php echo htmlspecialchars((string) $review['created_at']); ?></small>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </main>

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

<!-- mentor/schedule.html will allow mentors to set their availability. 
 Mentors should be able to create available time slots that students can use when booking sessions. 
 This makes the session-booking system actually functional. -->