<?php


require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';

if (
    empty($_SESSION['user'])
    || ($_SESSION['user']['role'] ?? '') !== 'student'
    || (int) ($_SESSION['user']['id'] ?? 0) <= 0
) {
    header('Location: ../mainpages/login.html');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = new DBConn();
$db = $database->get_connection();

$errors = [];
$mentors = [];
$mentorLoadError = '';
$bookingError = '';
$bookingSaved = false;
$emailSent = false;
$mentorId = '';
$sessionDate = '';
$duration = 0;
$sessionType = '';
$status = 'pending';

// Making sure the slots are in 15 minute intervals, rounded up to the next quarter hour.
$nextSlot = date('Y-m-d\TH:i', (int) (ceil(time() / 900) * 900));

// Load mentors once so the list can be displayed and submitted IDs can be checked.
try {
    $mentorQuery = $db->prepare(
        'SELECT mentor_id AS id, first_name, last_name, email, current_career, rating
         FROM mentorstb
         ORDER BY first_name, last_name'
    );
    $mentorQuery->execute();
    $result = $mentorQuery->get_result();
    while ($mentor = $result->fetch_assoc()) {
        $mentors[] = $mentor;
    }
    $result->free();
    $mentorQuery->close();
    $mentorFields = [];
                    $query = $db->prepare('SELECT mentorfield_id, mf_mentor, mf_field FROM mentor_field
                    JOIN field ON field_id = mf.field_id 
                    ORDER BY field_name');
    $fieldId = (int) ($_POST['field_id'] ?? 0);
    if(!isset($mentorFields[$mentorId][$fieldId])){
        $errors[] = "Choose a valid field of focus";
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $mentorLoadError = 'Mentor list could not be loaded. Please try again later.';
}

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    // Read the submitted values; the mentor ID is validated against the loaded records below.
    $mentorId = trim($_POST['mentor_id'] ?? '');
    $sessionDate = trim($_POST['sessiondate'] ?? '');
    $duration = filter_input(INPUT_POST, 'duration', FILTER_VALIDATE_INT);
    $sessionType = trim($_POST['sessiontype'] ?? '');

    // A datetime-local value must be present and parse as a valid date/time.
    if (empty($sessionDate)) {
        $errors[] = "Session date and time is required.";
    } elseif (!strtotime($sessionDate)) {
        $errors[] = "Valid session date and time is required.";
    }

    if ($duration === false || $duration === null || !in_array($duration, [15, 20, 30, 45, 60, 90, 120], true)) {
        $errors[] = "Valid session duration is required.";
    }

    if (!in_array($sessionType, ['Video call', 'Chat Session'], true)) {
        $errors[] = "Session type is required.";
    }

    // Do not trust an ID just because it was submitted by the browser.
    $mentorIds = array_map('strval', array_column($mentors, 'id'));
    if ($mentorId === '' || !in_array($mentorId, $mentorIds, true)) {
        $errors[] = "Choose a valid mentor.";
    }

    if (empty($errors)) {
        $selectedMentor = null;
        foreach ($mentors as $mentor) {
            if ((string) $mentor['id'] === $mentorId) {
                $selectedMentor = $mentor;
                break;
            }
        }

        try {
            // Prepared statement required: submitted booking values are bound below.
            $insert = $db->prepare(
                'INSERT INTO session_requests
                    (student_id, mentor_id, session_datetime, duration, session_type, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?,NOW())'
            );
            $studentId = (int) $_SESSION['user']['id'];
            $mentorId = (int) $mentorId;
            $sessionDateTime = str_replace('T', ' ', $sessionDate);
            // Bind the booking values so submitted data cannot alter the SQL statement.
            $insert->bind_param(
                    'iisiss',
                    $studentId,
                    $mentorId,
                    $sessionDateTime,
                    $duration,
                    $sessionType,
                    $status
                );
            $insert->execute();
            $insert->close();
            $bookingSaved = true;
        } catch (mysqli_sql_exception $e) {
            error_log($e->getMessage());
            $bookingError = 'Your session request could not be saved. Please try again later.';
        }

        

        if ($bookingSaved && $selectedMentor !== null) {
            $emailScript = __DIR__ . '/../web app features/session-notification.py';
            $python = getenv('MENTORSHIPMATCH_PYTHON') ?: 'python';
            $recipientEmail = $_SESSION['user']['email'] ?? '';
            $studentName = trim(
                ($_SESSION['user']['first_name'] ?? '') . ' ' .
                ($_SESSION['user']['last_name'] ?? '')
            );
            
            if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                error_log('Unable to send booking email: the signed-in student has no valid email address.');
            } elseif (!function_exists('proc_open')) {
                error_log('Unable to send booking email: PHP proc_open is unavailable.');
            } else {
                // Pass booking data separately so shell metacharacters aren't interpreted.
                $process = proc_open([
                    $python,
                    $emailScript,
                    $recipientEmail,
                    $studentName ?: 'Student',
                    trim($selectedMentor['first_name'] . ' ' . $selectedMentor['last_name']),
                    $sessionDate,
                    (string) $duration,
                    $sessionType,
                    trim($selectedMentor['current_career'] ?? ''),
                    trim($selectedMentor['field'] ?? ''),
                ], [
                    0 => ['pipe', 'r'],
                    1 => ['pipe', 'w'],
                    2 => ['pipe', 'w'],
                ], $pipes); 

                if (is_resource($process)) {
                    fclose($pipes[0]);
                    $emailOutput = stream_get_contents($pipes[1]);
                    $emailError = stream_get_contents($pipes[2]);
                    fclose($pipes[1]);
                    fclose($pipes[2]);
                    $emailSent = proc_close($process) === 0;
                    if (!$emailSent) {
                        error_log(trim($emailError . ' ' . $emailOutput));
                    }
                } else {
                    error_log('Unable to start the Python process for the booking email.');
                }
            }

            $mentorEmail = trim($selectedMentor['email'] ?? '');
            $studentEmail = trim($_SESSION['user']['email'] ?? '');
            $studentName = trim(
                ($_SESSION['user']['first_name'] ?? '') . ' ' .
                ($_SESSION['user']['last_name'] ?? '')
            );
            $mentorName = trim($selectedMentor['first_name'] . ' ' . $selectedMentor['last_name']);
            $baseUrl = rtrim(
                getenv('MENTORSHIPMATCH_BASE_URL') ?: 'http://localhost/adp2/MentorshipMatch',
                '/'
            );
            $requestsUrl = $baseUrl . '/mentor/requests.php';

            if (!filter_var($mentorEmail, FILTER_VALIDATE_EMAIL)) {
                error_log('Unable to notify mentor: the selected mentor has no valid email address.');
            } elseif (!filter_var($studentEmail, FILTER_VALIDATE_EMAIL)) {
                error_log('Unable to notify mentor: the signed-in student has no valid email address.');
            } elseif (!function_exists('proc_open')) {
                error_log('Unable to notify mentor: PHP proc_open is unavailable.');
            } else {
                $emailScript = __DIR__ . '/../web app features/session-notification.py';
                $python = getenv('MENTORSHIPMATCH_PYTHON') ?: 'python';
                $process = proc_open([
                    $python,
                    $emailScript,
                    '--mentor-notification',
                    $mentorEmail,
                    $mentorName,
                    $studentName,
                    $studentEmail,
                    $sessionDate,
                    (string) $duration,
                    $sessionType,
                    $requestsUrl,
                ], [
                    0 => ['pipe', 'r'],
                    1 => ['pipe', 'w'],
                    2 => ['pipe', 'w'],
                ], $pipes);

                if (is_resource($process)) {
                    fclose($pipes[0]);
                    $emailOutput = stream_get_contents($pipes[1]);
                    $emailError = stream_get_contents($pipes[2]);
                    fclose($pipes[1]);
                    fclose($pipes[2]);

                    if (proc_close($process) !== 0) {
                        error_log('Unable to send mentor booking notification: ' . trim($emailError . ' ' . $emailOutput));
                    }
                } else {
                    error_log('Unable to start the Python process for the mentor booking notification.');
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Student Booking</title>
        <link rel="stylesheet" href="../style/style.css">
        <link rel="stylesheet" href="../style/dashboard.css">
        <link rel="stylesheet" href="../style/navbar.css">
        <link rel="stylesheet" href="../style/forms.css?v=1">    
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
                <a class="is-current" href="student-booking.php" aria-current="page">Book a session</a>
                <a href="sessions.php">Sessions</a>
                <a href="students-report.php">Report</a>
                <a href="profile.php">Profile</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
                <?php endif; ?>
            </nav>
        </header>

        <form class="booking-form" method="POST" action="">
            <h1>Request a mentoring session</h1>

            <?php if ($mentorLoadError !== ''): ?>
                <div class="error-message" role="alert" style="color: #b00020; margin-bottom: 1rem; font-weight: bold;">
                    <p><?php echo htmlspecialchars($mentorLoadError, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="error-message" style="color: #b00020; margin-bottom: 1rem; font-weight: bold;">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($bookingError !== ''): ?>
                <div class="error-message" role="alert" style="color: #b00020; margin-bottom: 1rem; font-weight: bold;">
                    <p><?php echo htmlspecialchars($bookingError, ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php elseif ($bookingSaved): ?>
                <div class="success-message" style="color: #0a7f3e; margin-bottom: 1rem; font-weight: bold;">
                    <p>Session request saved successfully.</p>
                    <?php if ($emailSent): ?>
                        <p role="status">Your confirmation email was sent successfully.</p>
                    <?php else: ?>
                        <p role="status">The request was saved, but the confirmation email could not be sent.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="booking-field">
               <label for="mentor_id">Choose a mentor</label>
               <select id="mentor_id" name="mentor_id" required>
                    <option value="" disabled <?php echo $mentorId === '' ? 'selected' : ''; ?>>Select a mentor</option>
                    <!-- Keep the chosen mentor selected if the form has validation errors. -->
                    <?php foreach ($mentors as $mentor): ?>
                        <?php
                            $fullName = trim($mentor['first_name'] . ' ' . $mentor['last_name']);
                            $currentCareer = trim($mentor['current_career'] ?? '');
                            $details = array_filter([
                                $currentCareer === '' ? '' : 'Career: ' . $currentCareer,
                            ]);
                            $label = $fullName . ($details ? ' - ' . implode(' | ', $details) : '');
                        ?>
                        <option value="<?php echo htmlspecialchars((string) $mentor['id'], ENT_QUOTES, 'UTF-8'); ?>"
                            <?php echo $mentorId === (string) $mentor['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
               </select>
               <?php if ($mentorLoadError === '' && empty($mentors)): ?>
                   <p>No mentors are currently available.</p>
               <?php endif; ?>
            </div>
            <div class="booking-field">
                <label for="field">Choose a field of focus</label>
                <select id="field" name="field" required>
                    <option value="" disabled selected>Select a field</option>
                    <?php foreach ($mentorFields[$mentorId] ?? [] as $id => $name): ?>
                        <option value="<?php echo (int) $id; ?>"<?php echo $fieldId == (int) $id ? 'selected' : '';?>>
                        <?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8')?>
                        </option>
                    <?php endforeach; ?>
                </select>

            </div>
            <div class="booking-field">
                <label for="sessiondate">Choose a date or time</label>
                <input type="datetime-local" id="sessiondate" name="sessiondate" step="900"
                        min="<?php echo $nextSlot; ?>" 
                        value="<?php echo htmlspecialchars($sessionDate !== '' ? $sessionDate : $nextSlot, ENT_QUOTES, 'UTF-8'); ?>" required>
                        <!-- The minimum date/time is the next available 15-minute slot. -->
            </div>
            <div class="booking-field">
                <label for="duration">Duration</label>
                <select id="duration" name="duration" required>
                    <option value="" disabled selected>Select a duration</option>
                    <option value="15">15 minutes</option>
                    <option value="20">20 minutes</option>
                    <option value="30">30 minutes</option>
                    <option value="45">45 minutes</option>
                    <option value="60">1 hour</option>
                    <option value="90">1 hour and 30 minutes</option>
                    <option value="120">2 hours</option>
                </select>
            </div>
            <div class="booking-field">
                <label for="sessiontype">Session type</label>
                <select id="sessiontype" name="sessiontype" required>
                    <option value="" disabled selected>Select a session type</option>
                    <option value="Video call">Video call</option>
                    <option value="Chat Session">Chat Session</option>
                </select>
            </div>
            <input type="submit" value="Request session">
        </form>

        <footer class="home-footer">
        <a class="footer-logo" href="../mainpages/index.html"><img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94"></a>
        <p>Helping students connect with guidance, experience, and opportunity.</p>
        <small>Chapter Name: Delaware Area Career Center</small><br>
        <small>Team Members: Joshua Berko, Thavael Noel, Shou Lin, Kyle Palermini</small><br>
        <small>Delaware, Ohio  2026-2027</small>
    </footer>
</body>
</html>

<!-- student/student-booking.html will display the booking interface for students.
 It should show the selected mentor's availability and allow the student to choose a time slot and confirm the booking. -->