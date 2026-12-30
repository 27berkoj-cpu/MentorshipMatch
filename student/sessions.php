<?php
// Load session and database configuration.
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';

DBConn::check_ifstudent(); // Check if the user is a student, if not redirect to login page
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = new DBConn();
$db = $database->get_connection();

$sessions = [];
$sessionsError = '';
$studentId = (int) $_SESSION['user']['id'];

// Load the signed-in student's session requests.
try {
    $query = $db->prepare(
        'SELECT CONCAT_WS(\' \', m.first_name, m.last_name) AS mentor,
                m.mentor_id AS mentor_id,
                r.id AS session_id,
                r.session_datetime AS datetime, r.duration,
                r.session_type AS type, r.status
           FROM session_requests r
           JOIN mentorstb m ON m.mentor_id = r.mentor_id
          WHERE r.student_id = ?
          ORDER BY r.session_datetime ASC'
    );
    if (!$query) {
        throw new RuntimeException('Unable to prepare session query: ' . $db->error);
    }
    $query->bind_param('i', $studentId);
    $query->execute();
    $sessions = $query->get_result()->fetch_all(MYSQLI_ASSOC);
    $query->close();
} catch (Throwable $e) {
    error_log($e->getMessage());
    $sessionsError = 'Unable to load your sessions right now. Please try again later.';
}

function formatDate($date) {
    return date('F j, Y', strtotime($date));
    // Formats date in "Month Day, Year" format
}
function formatTime($date) {
    return date('g:i A', strtotime($date)); 
    // Formats time in 12-hour format with AM/PM
}
function formatDuration($minutes) {
    $durations = [
        15 => '15 minutes',
        20 => '20 minutes',
        30 => '30 minutes',
        45 => '45 minutes',
        60 => '1 hour',
        90 => '1 hour and 30 minutes',
        120 => '2 hours',
    ];

    return $durations[$minutes] ?? $minutes . ' minutes';
}
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Student Sessions</title>
        <link rel="stylesheet" href="../style/style.css">
        <link rel="stylesheet" href="../style/dashboard.css">
        <link rel="stylesheet" href="../style/navbar.css">
        <link rel="stylesheet" href="../style/forms.css">
        <link rel="stylesheet" href="../style/session.css">
        <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.webp" type="image/webp"> 
    </head>
    <body>
        <!-- Student nav bar -->
        <header class="site-header">
            <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
                <img src="../Images/Logo/MentorshipMatchLogo.webp" alt="MentorshipMatch logo" width="125" height="94">
            </a>
            <nav class="site-nav" aria-label="Student navigation">
                <a href="student-homepage.php">Dashboard</a>
                <a href="browsing-system.php">Find mentors</a>
                <a href="student-booking.php">Book a session</a>
                <a class="is-current" href="sessions.php" aria-current="page">Sessions</a>
                <a href="students-report.php">Report</a>
                <a href="../web%20app%20features/profile.php">Profile</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
                <?php endif; ?>
            </nav>
        </header>
       
    <!-- Student session list -->
    <main class="sessions-box">

        <h1 class="session-title">Your Sessions</h1>

        <?php if ($sessionsError !== ''): ?>
            <p class="request-error" role="alert"><?php echo htmlspecialchars($sessionsError); ?></p>
        <?php endif; ?>
        <div class="session-booked">

            <?php foreach ($sessions as $session): ?>

                <div class="grid-item">

                    <div class="session-card-header">
                        <h3><?php echo htmlspecialchars($session['mentor']); ?></h3>

                        <span class="session-status">
                            <?php echo htmlspecialchars(ucfirst($session['status'])); ?>
                        </span>
                    </div>

                    <div class="session-details">
                        <p>
                            <strong>Date:</strong>
                            <?php echo htmlspecialchars(formatDate($session['datetime'])); ?>
                        </p>

                        <p>
                            <strong>Time:</strong>
                            <?php echo htmlspecialchars(formatTime($session['datetime'])); ?>
                        </p>

                        <p>
                            <strong>Duration:</strong>
                            <?php echo htmlspecialchars(formatDuration((int) $session['duration'])); ?>
                        </p>

                        <p>
                            <strong>Type:</strong> <?php echo htmlspecialchars($session['type']); ?>
                        </p>
                    </div>
                        <?php if ($session['status'] === 'accepted'): ?>
                            <div class="review-section">
                                <p>
                                    <strong>Done with your session?</strong>
                                    <br>
                                    <small><a href="../student/student-reviews.php?session_id=<?php echo (int) $session['session_id']; ?>">Leave a review</a></small>
                                </p>
                            </div>
                        <?php endif; ?>
                </div>

            <?php endforeach; ?>

            <?php if (!$sessions && $sessionsError === ''): ?>
                <p>You don't have any session requests yet.</p>
            <?php endif; ?>

        </div>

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

<!-- student/sessions.php will manage a student's mentorship sessions.
 It should show upcoming and previous sessions, the mentor, date/time, session status, and options to book or cancel sessions. 
 Session booking is explicitly listed as a required feature. -->