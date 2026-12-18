<?php
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';

$mentorId = filter_var($_GET['mentor_id'] ?? null, FILTER_VALIDATE_INT);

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

$errors = "";
$mentor = null;
$mentorFields = [];
$mentorReviews = [];
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$database = new DBConn();
$conn = $database->get_connection();

if($mentorId === null || $mentorId < 1){
    $errors = "Invalid mentor ID.";
} else {
    try {
        $query = $conn->prepare(
            'SELECT first_name, last_name, email, current_career, picture_path, about_me
             FROM mentorstb
             WHERE mentor_id = ?'
        );
        $query->bind_param('i', $mentorId);
        $query->execute();
        $mentor = $query->get_result()->fetch_assoc();
        $query->close();
        $getMentorFields = $conn->prepare(
            'SELECT f.field_name
             FROM mentor_fields mf
             JOIN fields f ON mf.field_id = f.field_id
             WHERE mf.mentor_id = ?'
        );
        $getMentorFields->bind_param('i', $mentorId);
        $getMentorFields->execute();
        $mentorFields = $getMentorFields->get_result()->fetch_all(MYSQLI_ASSOC);
        $getMentorFields->close();

        $getMentorReviews = $conn->prepare(
            'SELECT r.rating, r.comment, s.first_name AS student_first_name, s.last_name AS student_last_name
             FROM reviews r
             JOIN studentstb s ON r.student_id = s.student_id
             WHERE r.mentor_id = ?'
        );
        $getMentorReviews->bind_param('i', $mentorId);
        $getMentorReviews->execute();
        $mentorReviews = $getMentorReviews->get_result()->fetch_all(MYSQLI_ASSOC);
        $getMentorReviews->close();

        if (!$mentor) {
            $errors = "Mentor not found.";
        }
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        $errors = "An error occurred while fetching the mentor profile. Please try again later.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars(($mentor['first_name'] ?? '') . ' ' . ($mentor['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?> Profile</title>
                <link rel="stylesheet" href="../style/dashboard.css">
                <link rel="stylesheet" href="../style/navbar.css">
                <link rel="stylesheet" href="../style/forms.css">  
                <link rel="stylesheet" href="../style/ment-profile.css">    
                <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.png" type="image/png"> 
        </head>
    <body>
        <header class="site-header">
            <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
                <img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94">
            </a>
            <nav class="site-nav" aria-label="Student navigation">
                <a href="browsing-system.php">&larr; Back to mentors browsing</a>
            </nav>
        </header>
        <section class="profile-page">

        <div class="profile-container">
            <img class="profile-picture" src="<?php echo htmlspecialchars($mentor['picture_path'] ?? '', ENT_QUOTES, 'UTF-8') ?>" alt="Mentor profile picture"> 
            <div class="namedetails">
            <h1><?php echo htmlspecialchars(($mentor['first_name'] ?? '') . ' ' . ($mentor['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>                <p> <?php echo htmlspecialchars($mentor['email'] ?? '', ENT_QUOTES, 'UTF-8') ?> </p>
            </div>
            
        </div>
        <div class="profiledetails">
                <h3>About Me</h3>
                <p class="about-me"> <?php echo htmlspecialchars($mentor['about_me'] ?? '', ENT_QUOTES, 'UTF-8') ?> </p>
                <h3>Current Career</h3>
                <p> <?php echo htmlspecialchars($mentor['current_career'] ?? '', ENT_QUOTES, 'UTF-8') ?> </p>
        </div>
        <!-- If blah blah blah then insert: -->
        <br>
        <div class="reviews">  
            <h2>Reviews</h2>
            <?php foreach ($mentorReviews as $review): ?>
                <div class="review">
                    <h3><?php echo htmlspecialchars($review['student_first_name'] ?? '') . ' ' . htmlspecialchars($review['student_last_name'] ?? '') ?> < </h3>
                    <p><?php echo htmlspecialchars($review['comment'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <br>
                <h3>Jane Smith <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9734;</span> </h3>
                <p>John was an amazing mentor! He really helped me understand the concepts I was struggling with and gave me great advice for my future career. Highly recommend!</p>
            </div>
            <div class="review">
                <h3>Jane Smith <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9734;</span> </h3>
                <p>John was an amazing mentor! He really helped me understand the concepts I was struggling with and gave me great advice for my future career. Highly recommend!</p>
            </div>
            <div class="review">
                <h3>Jane Smith <span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9733;</span><span>&#9734;</span> </h3>
                <p>John was an amazing mentor! He really helped me understand the concepts I was struggling with and gave me great advice for my future career. Highly recommend!</p>
            </div>
        </div>
        <br>
        </section>

        <footer class="home-footer">
        <a class="footer-logo" href="../mainpages/index.html"><img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94"></a>
        <p>Helping students connect with guidance, experience, and opportunity.</p>
        <small>Chapter Name: Delaware Area Career Center</small><br>
        <small>Team Members: Joshua Berko, Thavael Noel, Shou Lin, Kyle Palermini</small><br>
        <small>Delaware, Ohio  2026-2027</small>
    </footer>
</body>
</html>
