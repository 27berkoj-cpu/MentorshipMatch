<?php
// Load application configuration and security helpers.
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';
require_once __DIR__ . '/../database/email.php';
require_once __DIR__ . '/../database/csrf.php';

DBConn::check_ifmentor(); // Check if the user is a mentor, if not redirect to login page
$database = new DBConn();
$db = $database->get_connection();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mentorId = (int) $_SESSION['user']['id'];

// Get the mentor's ID from the session in order to get their requests from the database.

$statusError = '';
$requestLoadError = '';
$requests = [];
$allowedStatuses = ['accepted', 'declined'];

// Validate and process a mentor's request decision.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        $statusError = 'The security token was invalid. Please refresh and try again.';
    } else {
    $requestId = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT); //Make sure request_id is a valid integer
    $status = $_POST['status'] ?? ''; //Get status form the post data

    if (
        $requestId === false //check if the request_id is a valid integer
        || $requestId === null //check if the request_id is null
        || $requestId < 1
        || !is_string($status)
        || !in_array($status, $allowedStatuses, true) //check if the status is a valid string and is one of the allowed statuses
    ) {
        http_response_code(400);
        $statusError = 'Unable to update the request. Please refresh the page and try again.'; //if any of the above checks fail, we set an error message to be displayed to the user as an default
    } else {
        try {
            $requestDetails = null;
            if ($status === 'accepted') {
                $details = $db->prepare(
                    'SELECT r.session_datetime, r.duration, r.session_type,
                            s.email, s.first_name, s.last_name, f.field
                       FROM session_requests r
                       JOIN studentstb s ON s.student_id = r.student_id
                       JOIN feilds f ON f.idfields = r.field_id
                      WHERE r.id = ?
                        AND r.mentor_id = ?
                        AND r.status = \'pending\''
                );
                $details->bind_param('ii', $requestId, $mentorId);
                $details->execute();
                $requestDetails = $details->get_result()->fetch_assoc();
                $details->close();
            }

            // Scope the update to this mentor and pending requests to prevent unauthorized or repeated decisions.
            //We also check that the request is still pending to prevent updating a request that has already been accepted or declined.
            $update = $db->prepare(
                "UPDATE session_requests
                    SET status = ?
                  WHERE id = ?
                    AND mentor_id = ?
                    AND status = 'pending'"
            ); //Prepare SQL statement to update database with the new status of the request.
            $update->bind_param('sii', $status, $requestId, $mentorId);
            $update->execute();
            $updated = $update->affected_rows;
            $update->close();

            if ($updated !== 1) { //check to see if there multiple or no session request where changed from the SQL statement.
                //If so, we set an error message to be displayed to the user.
                //http_response_code(409);
                http_response_code(409);
                $statusError = 'This request could not be updated. It may no longer be pending.';
            } else {
                if ($status === 'accepted' && $requestDetails !== null) {
                    $studentName = trim(
                        ($requestDetails['first_name'] ?? '') . ' ' .
                        ($requestDetails['last_name'] ?? '')
                    );
                    $mentorName = trim(
                        ($_SESSION['user']['first_name'] ?? '') . ' ' .
                        ($_SESSION['user']['last_name'] ?? '')
                    );
                    sendSessionAcceptedEmail(
                        trim($requestDetails['email'] ?? ''),
                        $studentName ?: 'Student',
                        $mentorName ?: 'Mentor',
                        (string) $requestDetails['session_datetime'],
                        (int) $requestDetails['duration'],
                        (string) $requestDetails['session_type'],
                        (string) ($requestDetails['field'] ?? 'Not specified')
                    );
                }
                header('Location: requests.php');
                exit;
            }
        } catch (mysqli_sql_exception $e) { //Error handling for SQL statement.
            error_log($e->getMessage());
            //http_response_code(500);
            http_response_code(500);
            $statusError = 'The request could not be updated. Please try again later.';
        }
    }
    }
}

// Load requests assigned to the signed-in mentor.
try {
    // Load only requests assigned to the signed-in mentor.
    //Gets the session request info, puts the students last name together,
    //links the session requests to the student details, filters by the mentors ID,
    //and orders the requests from newest to oldest.
    $query = $db->prepare(
        'SELECT r.id, r.student_id, r.session_datetime AS datetime, r.duration,
                r.session_type AS type, r.status,
                CONCAT_WS(\' \', s.first_name, s.last_name) AS student
           FROM session_requests r
           JOIN studentstb s ON s.student_id = r.student_id
          WHERE r.mentor_id = ?
          ORDER BY r.created_at DESC'
    ); //Prepare SQL statement to get all teh session requests for the mentors based on their mentor_id.

    $query->bind_param('i', $mentorId);
    $query->execute();
    $requests = $query->get_result()->fetch_all(MYSQLI_ASSOC);
    $query->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    //http_response_code(500);
    $requestLoadError = 'Unable to load session requests right now. Please try again later.';
}

// Format request details for display.
function formatDate($date) {
    return date('F j, Y', strtotime($date));
}
function formatTime($date) {
    return date('g:i A', strtotime($date));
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
    // Returns the formatted duration string based on the number of minutes.
    return $durations[$minutes] ?? $minutes . ' minutes';
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Mentor Requests</title>
            <link rel="stylesheet" href="../style/style.css">
        <link rel="stylesheet" href="../style/dashboard.css">
        <link rel="stylesheet" href="../style/navbar.css">
        <link rel="stylesheet" href="../style/forms.css"> 
        <link rel="stylesheet" href="../style/mentors-request.css">   
        <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.webp" type="image/webp"> 
    </head>
    <body class="request-page">
        <!-- Mentor navigation -->
        <header class="site-header">
            <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
                <img src="../Images/Logo/MentorshipMatchLogo.webp" alt="MentorshipMatch logo" width="125" height="94">
            </a>
            <nav class="site-nav" aria-label="Mentor navigation">
                <a href="mentor-homepage.php">Dashboard</a>
                <a class="is-current" href="requests.php" aria-current="page">Requests</a>
                <a href="view-reviews.php">Reviews</a>
                <a href="mentor-report.php">Report</a>
                <a href="../web%20app%20features/profile.php">Profile</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
                <?php endif; ?>
            </nav>
        </header>

        <!-- Request list and status messages -->
        <main class="request-box">
            <h1 class="page-title">Your Requests</h1>
            <?php if ($statusError !== ''): ?>
                <p class="request-error" role="alert"><?php echo htmlspecialchars($statusError, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <?php if ($requestLoadError !== ''): ?>
                <p class="request-error" role="alert"><?php echo htmlspecialchars($requestLoadError, ENT_QUOTES, 'UTF-8'); ?></p>
            <?php endif; ?>
            <div class="sessions-request">
                <?php foreach ($requests as $request): ?> <!--Use a foreach loop to show all the requested sessions-->
                <div class="grid-item">

                    <div class="request-card-header">
                        <h3>
                            <a href="../mentor/student-profile.php?student_id=<?php echo (int) $request['student_id']; ?>">
                                <?php echo htmlspecialchars($request['student'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        </h3>

                        <?php $displayStatus = ucfirst(strtolower($request['status'])); ?>
                        <span class="request-status status-<?php echo htmlspecialchars(strtolower($displayStatus), ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars($displayStatus, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>

                    <div class="request-details">
                        <p>
                            <strong>Date:</strong>
                            <?php echo htmlspecialchars(formatDate($request['datetime']), ENT_QUOTES, 'UTF-8'); ?>
                        </p>

                        <p>
                            <strong>Time:</strong>
                            <?php echo htmlspecialchars(formatTime($request['datetime']), ENT_QUOTES, 'UTF-8'); ?>
                        </p>

                        <p>
                            <strong>Duration:</strong>
                            <?php echo htmlspecialchars(formatDuration((int) $request['duration']), ENT_QUOTES, 'UTF-8'); ?>
                        </p>

                        <p>
                            <strong>Type:</strong> <?php echo htmlspecialchars($request['type'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                        <p>
                            <a href="../mentor/student-profile.php?student_id=<?php echo (int) $request['student_id']; ?>">
                            View Student's Profile
                            </a>
                        </p>
                    </div>

                    <?php if (strtolower($request['status']) === 'pending'): ?>
                        <!-- Decisions are available only while a request is pending. -->
                        <form class="request-actions" method="post" action="requests.php">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="request_id" value="<?php echo (int) $request['id']; ?>">
                            <?php foreach ($allowedStatuses as $status): ?>
                                <button class="request-action" type="submit" name="status" value="<?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php echo htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8'); ?>
                                </button>
                            <?php endforeach; ?>
                        </form>
                    <?php endif; ?>
                </div>

            <?php endforeach; ?>

                <?php if ($requestLoadError === '' && empty($requests)): ?>
                    <p>No session requests yet.</p>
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
