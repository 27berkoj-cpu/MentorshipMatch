<?php
    session_start();
    require_once __DIR__. '/../database/server.php';
    require_once __DIR__. '/../database/field.php';
    require_once __DIR__. '/../database/sql.php';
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
        $interests = array_map('intval', $_POST['ids'] ?? []);#calls the intval() function to make sure every single value passed through is an integer.

        if(isset($_FILES['picture']) && $_FILES['picture']['error'] === UPLOAD_ERR_OK){#this also checks if the user didn't insert a file.
            $type = mime_content_type($_FILES['picture']['tmp_name']);
            $allowed = ['image/jpeg' => 'jpeg', 'image/jpg' => 'jpg', 'image/gif' => 'gif', 'image/png' => 'png'];
            
            if(isset($allowed[$type]) && $_FILES['picture']['size'] <= 3145728){#This protects against any unintended file insertions.
                $filename = "mentor_profile_". $user_id ."_". time() .".". $allowed[$type];
                $destination = __DIR__. '/pic_upload/'. $filename;

                if(move_uploaded_file($_FILES['picture']['tmp_name'], $destination)){
                    $picture_path = '../pic_upload/'. $filename;
                }else{#these else statements makes sure that $picture_path isn't not declared.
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
            $statement = $conn -> prepare("UPDATE mentorshipmatch.mentorstb SET picture_path = ?, about_me = ? WHERE mentor_id = ?");
            $statement -> bind_param("iss", $user_id, $picture_path, $about);
            $statement -> execute();
            $statement -> close();

            $statement = $conn -> prepare("INSERT INTO mentorshipmatch.mentor_field(mentor_id, idfields) VALUES(?, ?)");
            foreach($interests as $field_id){
                $statement -> bind_param("ii", $user_id, $field_id);
                $statement -> execute();
            }
            $statement -> close();

            $conn -> commit();
        }catch(Exception $e){
            $conn -> rollback();
        }
        header('Location: ../mentor/mentor-homepage.html');
        exit;
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <script src = "../javascript/profile-creation.js" defer></script>
    <link rel = "stylesheet" href = "../style/profile-creation.css">
</head>
<body>
    <form method = 'POST' enctype = "multipart/form-data">
        <section class = "container" id = "picture">
            <h2>Mentor Profile Creation</h2>
            <img src = "user.png" id = "photo">
            <input type = "file" id = "file" name = "picture" accept = "image/*"> <!--This tag helps the user select any photo files faster. This does NOT protect against any wrong file insertions.-->
        </section>
        <section class = "container" id = "about-me">
            <h2>About Me</h2>
            <textarea id = "about" name = "about-me" rows = "5" placeholder = "Tell us about yourself!" required></textarea>
        </section>
        <section class = "container" id = "interests">
            <h2>Fields</h2>
            <?php
                foreach($field_array as $field){
                    ?>
                        <label class = "interests">
                        <input type = "checkbox" name = "ids[]" value = "<?= $field -> get_id()?>"><!--The name collects the id of every single checkbox the user checks into the id array.-->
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