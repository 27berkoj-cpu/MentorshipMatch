<?php
// Load session, database, and field helpers.
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';
require_once __DIR__ . '/../database/field.php';
require_once __DIR__ . '/../database/optimized.php';

DBConn::check_ifmentor();

// Get the selected student ID from the request.
$studentId = filter_var(
    $_SERVER['REQUEST_METHOD'] === 'POST'
        ? ($_POST['student_id'] ?? null)
        : ($_GET['student_id'] ?? null),
    FILTER_VALIDATE_INT
);
$mentorId = (int) ($_SESSION['user']['id'] ?? 0);
$student = null;
$studentFields = [];
$error = '';

// Only allow a mentor to view a student who has requested a session with them.
if ($studentId === false || $studentId === null || $studentId < 1) {
    $error = 'Please choose a student to view their profile.';
} else {
    try {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $database = new DBConn();
        $conn = $database->get_connection();

        $request = $conn->prepare(
            'SELECT 1
               FROM session_requests
              WHERE mentor_id = ? AND student_id = ?
              LIMIT 1'
        );
        $request->bind_param('ii', $mentorId, $studentId);
        $request->execute();
        $hasRequest = $request->get_result()->fetch_assoc() !== null;
        $request->close();

        if (!$hasRequest) {
            $error = 'THis student has not requested a session with you.';
        } else {
            // Load the student's profile and selected fields.
            $getStudent = $conn->prepare(
                'SELECT student_id, first_name, last_name, email, about_me, picture_path
                   FROM studentstb
                  WHERE student_id = ?
                  LIMIT 1'
            );
            $getStudent->bind_param('i', $studentId);
            $getStudent->execute();
            $student = $getStudent->get_result()->fetch_assoc();
            $getStudent->close();

            if (!$student || $student == null) {
                $error = 'Student profile not found.';
            } else {
                $fieldLookup = new Field();
                $fieldIds = $fieldLookup->getAllFieldsById((int) $studentId, 'student');
                $fieldIds = array_values(array_unique(array_map('intval', $fieldIds)));
                $fieldIds = array_filter($fieldIds, static fn(int $id): bool => $id > 0);

                $studentFields = [];
                if ($fieldIds) {
                    $fieldList = implode(', ', $fieldIds);
                    $fieldsQuery = $conn->prepare(
                        "SELECT field FROM feilds WHERE idfields IN ($fieldList) ORDER BY field"
                    );
                    $fieldsQuery->execute();
                    $fieldsResult = $fieldsQuery->get_result();
                    while ($field = $fieldsResult->fetch_assoc()) {
                        $studentFields[] = $field['field'];
                    }
                    $fieldsQuery->close();
                }
            }
        }
        $conn->close();
    } catch (Throwable $e) {
        error_log($e->getMessage());
        $error = 'Unable to load the student profile.';
    }
}

$studentName = trim((($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')));
$picturePath = thumbnailProfileUrl(trim((string) ($student['picture_path'] ?? '')));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($studentName !== '' ? $studentName . "'s Profile" : 'Student Profile', ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="../style/style.css">
    <link rel="stylesheet" href="../style/dashboard.css">
    <link rel="stylesheet" href="../style/navbar.css">
    <link rel="stylesheet" href="../style/forms.css">
    <link rel="stylesheet" href="../style/ment-profile.css">
    <link rel="stylesheet" href="../style/report-button.css">
    <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.webp" type="image/webp">
</head>
<body>
    <!-- Mentor navigation -->
    <header class="site-header">
        <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
            <img src="../Images/Logo/MentorshipMatchLogo.webp" alt="MentorshipMatch logo" width="125" height="94">
        </a>
        <nav class="site-nav" aria-label="Mentor navigation">
            <a href="requests.php">&larr; Back to requests</a>
        </nav>
    </header>

    <!-- Student profile details or error message -->
    <main class="profile-page">
        <?php if ($error !== ''): ?>
            <div class="profiledetails">
                <p role="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                <a href="requests.php">Return to requests</a>
            </div>
        <?php elseif ($student): ?>
            <div class="profile-container">
                <img
                    class="profile-picture"
                    src="<?php echo htmlspecialchars($picturePath, ENT_QUOTES, 'UTF-8'); ?>"
                    alt="<?php echo htmlspecialchars($studentName !== '' ? $studentName . ' profile picture' : 'Student profile picture', ENT_QUOTES, 'UTF-8'); ?>"
                >
                <div class="namedetails">
                    <h1><?php echo htmlspecialchars($studentName !== '' ? $studentName : 'Student', ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p><strong>Email:</strong>
                        <?php echo htmlspecialchars((string) ($student['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>
            </div>

            <section class="profiledetails">
                <h2>About Me</h2>
                <p class="about-me">
                    <?php echo nl2br(htmlspecialchars((string) ($student['about_me'] ?? ''), ENT_QUOTES, 'UTF-8')); ?>
                </p>
            </section>

            <section class="mentor-fields">
                <h2>Fields of Interest</h2>
                <?php if (!$studentFields): ?>
                    <p>No fields listed.</p>
                <?php else: ?>
                    <ul class="mentor-field-list">
                        <?php foreach ($studentFields as $field): ?>
                            <li><?php echo htmlspecialchars($field, ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
        </section>
    <a href="report.php?id=<?= $studentId ?>&role=<?= 'student' ?>">
    <button type="button" class="report-btn">Report Student</button>
    </a>    
            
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
