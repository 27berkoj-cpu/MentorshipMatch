<?php
    require_once __DIR__. '/../database/server.php';
    require_once __DIR__. '/../database/field.php';
    require_once __DIR__. '/../database/sql.php';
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

    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $about = trim($_POST['about-me'] ?? '');
        $interests = array_map('intval', $_POST['ids'] ?? []);

        if(isset($_FILES['picture']) && $_FILES['picture']['error'] === UPLOAD_ERR_OK){
            $type = mime_content_type($_FILES['picture']['tmp_name']);
            $allowed = ['image/jpeg' => 'jpeg', 'image/jpg' => 'jpg', 'image/gif' => 'gif', 'image/png' => 'png'];
            
            if(isset($allowed[$type]) && $_FILES['picture']['size'] <= 3145728){
                $filename = "student_profile_". $user_id ."_". time() .".". $allowed[$type];
                $destination = __DIR__. '/pic_upload/'. $filename;

                if(move_uploaded_file($_FILES['picture']['tmp_name'], $destination)){
                    $picture_path = '../pic_upload/'. $filename;
                }else{
                    $picture_path = '../pictures/defaultAcc'. rand(1, 6);
                }
            }else{
                $picture_path = '../pictures/defaultAcc'. rand(1, 6);
            }
        }else{
            $picture_path = '../pictures/defaultAcc'. rand(1, 6);
        }

        $conn -> begin_transaction();
        try{
            $statement = $conn -> prepare("UPDATE mentorshipmatch.studentstb SET picture_path = ?, about_me = ? WHERE student_id = ?");
            $statement -> bind_param("iss", $user_id, $picture_path, $about);
            $statement -> execute();
            $statement -> close();

            $statement = $conn -> prepare("INSERT INTO mentorshipmatch.student_field(student_id, idfields) VALUES(?, ?)");
            foreach($interests as $field_id){
                $statement -> bind_param("ii", $user_id, $field_id);
                $statement -> execute();
            }
            $statement -> close();

            $conn -> commit();
        }catch(Exception $e){
            $conn -> rollback();
        }
        header('Location: ../student-homepage.html');
        exit;
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <script src = "profile-creation.js" defer></script>
    <link rel = "stylesheet" href = "profile-creation.css">
</head>
<body>
    <form method = 'POST' enctype = "multipart/form-data">
        <section class = "container" id = "picture">
            <h2>Student Profile Creation</h2>
            <img src = "user.png" id = "photo">
            <input type = "file" id = "file" name = "picture" accept = "image/*">
        </section>
        <section class = "container" id = "about-me">
            <h2>About Me</h2>
            <textarea id = "about" name = "about-me" rows = "5" placeholder = "Tell us about yourself!" required></textarea>
        </section>
        <section class = "container" id = "interests">
            <h2>Careers Goals</h2>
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
</body>
</html>