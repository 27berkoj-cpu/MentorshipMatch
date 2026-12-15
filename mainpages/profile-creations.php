<?php
    require_once __DIR__. '/../database/server.php';
    require_once __DIR__. '/../database/field.php';
    require_once __DIR__. '/../database/sql.php';
    require_once __DIR__ . '/../database/optimized.php';
    session_start();
    $user_id = $_SESSION['user_id'];
    if(!isset($user_id) || !$_SESSION['created']){
        header('Location: ../mainpages/index.html');
        exit;
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db_conn = new DBConn();
    $conn = $db_conn -> get_connection();
    $field_array = Field::selectField();
    $tables = ['student' => 'mentorshipmatch.studentstb', 'mentor' => 'mentorshipmatch.mentorstb'];
    $tables_field = ['student' => 'mentorshipmatch.student_field', 'mentor' => 'mentorshipmatch.mentor_field'];
    $column = ['student' => 'student_id', 'mentor' => 'mentor_id'];


    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $about = trim($_POST['about-me'] ?? '');
        $interests = array_map('intval', $_POST['ids'] ?? []);
        $tables = $tables[$_SESSION['role']];
        $tables_field = $tables_field[$_SESSION['role']];
        $column = $column[$_SESSION['role']];

        // Keep the current picture if the user does not upload a replacement.
        $statement = $conn->prepare(
            "SELECT picture_path FROM {$tables}
             WHERE {$column} = ?"
        );
        $statement->bind_param("i", $user_id);
        $statement->execute();
        $existingPicture = $statement->get_result()->fetch_assoc();
        $statement->close();

        $picture_path = $existingPicture['picture_path'] ?? null;
        $upload_error = null;

        if (
            isset($_FILES['picture']) &&
            $_FILES['picture']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            try {
                // Store the optimized WebP path for the profile.
                $images = optimizeProfileImage(
                    $_FILES['picture'],
                    $user_id,
                    $_SESSION['role']
                );
                $picture_path = $images['optimized'];
            } catch (Throwable $e) {
                $upload_error = $e->getMessage();
            }
        }

        if ($picture_path === null) {
            $picture_path = '../Images/DefaultProfilePics/DefaultAcc'. rand(1, 6);
        }

        if ($upload_error === null) {
            try{
                // Save profile details and interests together to avoid partial updates.
                $conn -> begin_transaction();
                $statement = $conn -> prepare("UPDATE {$tables} SET picture_path = ?, about_me = ? WHERE {$column} = ?");
                $statement -> bind_param("ssi", $picture_path, $about, $user_id);
                $statement -> execute();
                $statement -> close();

                $statement = $conn -> prepare("INSERT INTO {$tables_field}({$column}, idfields) VALUES(?, ?)");
                foreach($interests as $field_id){
                    $statement -> bind_param("ii", $user_id, $field_id);
                    $statement -> execute();
                }
                $statement -> close();

                $conn -> commit();
            }catch(mysqli_sql_exception $e){
                $conn -> rollback();
                // Log database details privately; show a safe message in the page.
                error_log($e->getMessage());
                $upload_error = "Unable to save profile.";
            }
        }

        if ($upload_error === null) {
            header("Location: ../{$_SESSION['role']}-homepage.html");
            exit;
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel = "stylesheet" href = "../style/profile-creation.css">
</head>
<body>
    <form method = 'POST' enctype = "multipart/form-data">
        <section class = "container" id = "picture">
            <?php
            if($_SESSION['role'] == "student"){
                ?><h2>Student Profile Creation</h2><?php
            }else{
               ?><h2>Mentor Profile Creation</h2><?php
            }?>
            <img src = "../Images/user.png" id = "photo">
            <input type = "file" id = "file" name = "picture" accept = "image/*">
            <?php if (!empty($upload_error)): ?>
                <p role="alert"><?= htmlspecialchars($upload_error) ?></p>
            <?php endif; ?>
        </section>
        <section class = "container" id = "about-me">
            <h2>About Me</h2>
            <textarea id = "about" name = "about-me" rows = "5" placeholder = "Tell us about yourself!" required></textarea>
        </section>
        <section class = "container" id = "interests">
            <?php
            if($_SESSION['role'] == "student"){
                ?><h2>Carrer Goals</h2><?php
            }else{
               ?><h2>Fields</h2><?php
            }?>
            <?php
                foreach($field_array as $field){
                    ?>
                        <label class = "interests">
                        <input type = "checkbox" name = "ids[]" value = "<?= $field -> get_id()?>">
                        <?= htmlspecialchars($field -> get_field()) ?>
                        </label>
                    <?php
                }
            ?>
        </section>
        <section>
            <input type = "submit" value = "submit">
        </section>
    </form>
    <script src = "../javascript/profile-creation.js"></script>
</body>
</html>