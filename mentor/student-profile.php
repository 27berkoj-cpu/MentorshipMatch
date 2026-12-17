<?php 
//This file is used for the mentors too see the student profile who requested them, this is helpful for the mentors to accept request from students 
//Who are genuinely interested in a field of work that the mentor can teach
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php'; //Grab files in order to access the variable and session variables
require_once __DIR__ . '/../database/profile.php'; //Get the functions to grab a user's profile infomation.

if ( //If statements are use to redirect the user if they are not the intended to view this page and for protection
    empty($_SESSION['user'])
    || (int) ($_SESSION['user']['id'] ?? 0) <= 0
) {
    header('Location: ../mainpages/login.html');
    exit;
}

else if ($_SESSION['user']['role'] === 'student') {
    header('Location: ../student/student-homepage.php');
    exit;
}
else if ($_SESSION['user']['role'] === 'admin') {
    header('Location: ../admin/dashboard.html');
    exit;
}

$studentId = filter_var(
    $_SESSION['REQUEST_METHOD'] === 'POST'
    ? ($_POST['student_id'] ?? null)
    : ($_GET['student_id'] ?? null),
    FILTER_VALIDATE_INT
);
$error = '';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database =  new DBConn();
$conn = $database->get_connection();

if(!$studentId || $studentId < 1){ //If statement is used to check if a student is selected
    $error = 'Please choose a student before view a student profile';
}else{ //Query used to get the student and their info
    $getStudent = $conn->prepare('SELECT s.student_id, s.first_name, s.last_name, s.email, s.about_me 
    FROM studentstb s
    WHERE s.student_id = ?
    LIMIT 1
    ');
    $getStudent->bind_param('i',$studentId);
    $getStudent->execute();
    $student = $getStudent->get_result()->fetch_assoc();
    $getStudent -> close();
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']);?>'s Profile</title>
    <link rel="stylesheet" href="../style/navbar.css">
</head>
<body>
    <header class="site-header">
        <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
            <img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94">
        </a>
        <nav class="site-nav" aria-label="Mentor navigation">
            <a href="mentor-homepage.php">Dashboard</a>
            <a class="nav-cta" href="requests.php">Back to Requests</a>
            <a href="view-reviews.php">Reviews</a>
            <a href="mentor-report.php">Report</a>
            <a href="profile.php">Profile</a>
            <?php if (isset($_SESSION['user'])): ?>
                <a class="nav-cta" href="../web%20app%20features/Logout.php">Logout</a>
            <?php endif; ?>
        </nav>
    </header>
</body>
</html>