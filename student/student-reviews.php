<?php
    session_start();
    require_once './database/server.php';
    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $dbConn = new DBConn();
        $conn = $dbConn -> get_connection();
        $user_id = $_SESSION['student_id'];
        $mentor_id = $_SESSION['mentor_id'];#make sure that this is grabbed from the session between student and mentor
        $rating = trim($_POST['rating'] ?? '');
        $comments = trim($_POST['comments'] ?? '');
        $conn -> begin_transaction();
        try{
            $statement = $conn -> prepare("INSERT INTO mentorshipmatch.student_review(student_id, rating, review_msg) VALUES(?, ?, ?) WHERE mentor_id = ?");
            $statement -> bind_param("iis", $user_id, $rating, $comments, $mentor_id);
            $statement -> execute();
            $statement -> close();

            $conn -> commit();
        }catch(Exception $e){
            $conn -> rollback();
        }
        exit;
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
        <link rel="icon" href="../Images/Logo/MentorshipMatchLogo.png" type="image/png">
    </head>
    <body class="student-review">
        <header class="site-header">
            <a class="site-brand" href="../mainpages/index.html" aria-label="MentorshipMatch home">
                <img src="../Images/Logo/MentorshipMatchLogo.png" alt="MentorshipMatch logo" width="125" height="94">
            </a>
            <nav class="site-nav" aria-label="Student navigation">
                <a href="student-homepage.html">Dashboard</a>
                <a href="mentors.html">Find mentors</a>
                <a href="student-booking.php">Book a session</a>
                <a href="sessions.php">Sessions</a>
                <a href="messages.html">Messages</a>
                <a href="student-notfications.html">Notifications</a>
                <a class="is-current" href="student-reviews.php" aria-current="page">Reviews</a>
                <a href="profile.html">Profile</a>
            </nav>
        </header>

        <main>
            <div class="review-shell">
                <div class="review-heading">
                    <h1>Tell us how your session was</h1>
                </div>

                <form class="student-reviews" method="post" action="student-reviews.php">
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
                        <label for="review-comments">What stood out about the session?</label>
                        <textarea id="review-comments" name="comments" maxlength="600"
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