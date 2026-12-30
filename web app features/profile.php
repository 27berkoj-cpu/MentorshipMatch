<?php
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';
require_once __DIR__ . '/../database/profile.php';
require_once __DIR__ . '/../database/field.php';
require_once __DIR__ . '/../database/optimized.php';

$role = $_SESSION['user']['role'] ?? $_SESSION['role'] ?? '';
$userId = (int) ($_SESSION['user']['id'] ?? 0);

if (!in_array($role, ['student', 'mentor'], true) || $userId <= 0) {
    header('Location: mainpages/login.html');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$profile = null;
$fields = [];
$reviews = [];
$loadError = '';

try {
    $profile = getProfileById($userId, $role);

    $getFields = new Field();
    $fieldIds = $getFields->getAllFieldsById($userId, $role);
    if ($fieldIds) {
        $db = (new DBConn())->get_connection();
        $fieldIds = array_values(array_unique(array_map('intval', $fieldIds)));
        $fieldIds = array_filter($fieldIds, static fn(int $id): bool => $id > 0);
        $fieldList = implode(', ', $fieldIds);
        $fieldsQuery = $db->prepare(
            "SELECT field FROM feilds WHERE idfields IN ($fieldList) ORDER BY field"
        );
        $fieldsQuery->execute();
        $fieldsResult = $fieldsQuery->get_result();
        while ($field = $fieldsResult->fetch_assoc()) {
            $fields[] = $field['field'];
        }
        $fieldsQuery->close();
        $db->close();
    }

    if ($role === 'mentor') {
        $reviews = getMentorReviews($userId);
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    $loadError = 'Unable to load profile information right now.';
}

$fullName = trim(
    (($profile['first_name'] ?? $_SESSION['user']['first_name'] ?? '') . ' ' .
     ($profile['last_name'] ?? $_SESSION['user']['last_name'] ?? ''))
);
$picturePath = thumbnailProfileUrl(trim((string) ($profile['picture_path'] ?? '')));
if ($picturePath === '') {
    $picturePath = 'Images/DefaultProfilePics/DefaultAcc1.png';
} elseif (str_starts_with($picturePath, '../')) {
    $picturePath = substr($picturePath, 3);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Profile</title>
    <link rel="stylesheet" href="style/dashboard.css">
    <link rel="stylesheet" href="style/profile.css">
    <?php if ($role === 'mentor'): ?>
        <link rel="stylesheet" href="style/ment-profile.css">
    <?php endif; ?>
    <link rel="stylesheet" href="style/navbar.css">
    <link rel="stylesheet" href="style/forms.css">
    <link rel="icon" href="Images/Logo/MentorshipMatchLogo.webp" type="image/webp">
</head>
<body>
    <header class="site-header">
        <a class="site-brand" href="mainpages/index.html" aria-label="MentorshipMatch home">
            <img src="Images/Logo/MentorshipMatchLogo.webp" alt="MentorshipMatch logo" width="125" height="94">
        </a>
        <nav class="site-nav" aria-label="<?php echo ucfirst($role); ?> navigation">
            <?php if ($role === 'student'): ?>
                <a href="student/student-homepage.php">Dashboard</a>
                <a href="student/browsing-system.php">Find mentors</a>
                <a href="student/student-booking.php">Book a session</a>
                <a href="student/sessions.php">Sessions</a>
                <a href="student/students-report.php">Report</a>
            <?php else: ?>
                <a href="mentor/mentor-homepage.php">Dashboard</a>
                <a href="mentor/requests.php">Requests</a>
                <a href="mentor/view-reviews.php">Reviews</a>
                <a href="mentor/mentor-report.php">Report</a>
            <?php endif; ?>
            <a class="is-current" href="profile.php" aria-current="page">Profile</a>
            <a class="nav-cta" href="web%20app%20features/Logout.php">Logout</a>
        </nav>
    </header>

    <main class="<?php echo $role === 'mentor' ? 'profile-page' : ''; ?>">
        <?php if ($loadError !== ''): ?>
            <p class="box2" role="alert"><?php echo htmlspecialchars($loadError); ?></p>
        <?php endif; ?>
        <?php if ($role === 'student'): ?>
            <section class="background">
                <div class="box1">
                    <img class="profile-picture" src="<?php echo htmlspecialchars($picturePath, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($fullName); ?> profile picture">
                    <h1><?php echo htmlspecialchars($fullName); ?></h1>
                </div>
            </section>
            <div class="box2">
                <h2>About me</h2>
                <p><?php echo htmlspecialchars($profile['about_me'] ?? 'Not provided'); ?></p>
                <h2>Interests</h2>
                <?php if ($fields): ?>
                    <ul><?php foreach ($fields as $field): ?><li><?php echo htmlspecialchars($field); ?></li><?php endforeach; ?></ul>
                <?php else: ?>
                    <p>No interests selected.</p>
                <?php endif; ?>
            </div>
            <div class="box3">
                <h2>Edit Profile</h2>
                <a href="editprofile.php">Edit your profile</a>
            </div>
        <?php else: ?>
            <div class="profile-container">
                <img class="profile-picture" src="<?php echo htmlspecialchars($picturePath, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($fullName); ?> profile picture">
                <div class="namedetails">
                    <h1><?php echo htmlspecialchars($fullName); ?></h1>
                    <p>Email: <?php echo htmlspecialchars($profile['email'] ?? ''); ?></p>
                    <a href="editprofile.php">Edit Profile</a>
                </div>
            </div>
            <div class="profiledetails">
                <h3>About Me</h3>
                <p><?php echo htmlspecialchars($profile['about_me'] ?? 'Not provided'); ?></p>
                <h3>Current Career</h3>
                <p><?php echo htmlspecialchars($profile['current_career'] ?? 'Not provided'); ?></p>
            </div>
            <div class="mentor-fields">
                <h2>Fields</h2>
                <?php if ($fields): ?>
                    <ul class="mentor-field-list"><?php foreach ($fields as $field): ?><li><?php echo htmlspecialchars($field); ?></li><?php endforeach; ?></ul>
                <?php else: ?>
                    <p>No fields selected.</p>
                <?php endif; ?>
            </div>
            <div class="reviews">
                <h2>Reviews</h2>
                <?php if (!$reviews): ?>
                    <p>No reviews yet.</p>
                <?php else: ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="review">
                            <h3><?php echo htmlspecialchars($review['student_name'] ?? 'Student'); ?></h3>
                            <p>Rating: <?php echo (int) $review['rating']; ?>/5</p>
                            <p><?php echo htmlspecialchars($review['review_msg'] ?? ''); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <footer class="home-footer">
        <a class="footer-logo" href="mainpages/index.html"><img src="Images/Logo/MentorshipMatchLogo.webp" alt="MentorshipMatch logo" width="125" height="94"></a>
        <p>Helping students connect with guidance, experience, and opportunity.</p>
    </footer>
</body>
</html>
