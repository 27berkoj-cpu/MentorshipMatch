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
    $tables = ['student' => 'mentorshipmatch.studentstb', 'mentor' => 'mentorshipmatch.mentorstb'];
    $tables_field = ['student' => 'mentorshipmatch.student_field', 'mentor' => 'mentorshipmatch.mentor_field'];
    $column = ['student' => 'student_id', 'mentor' => 'mentor_id'];


    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $about = trim($_POST['about-me'] ?? '');
        $interests = array_map('intval', $_POST['ids'] ?? []);
        $tables = $tables[$_SESSION['role']];
        $tables_field = $tables_field[$_SESSION['role']];
        $column = $column[$_SESSION['role']];

        if(isset($_FILES['picture']) && $_FILES['picture']['error'] === UPLOAD_ERR_OK){
            $type = mime_content_type($_FILES['picture']['tmp_name']);
            $allowed = ['image/jpeg' => 'jpeg', 'image/jpg' => 'jpg', 'image/gif' => 'gif', 'image/png' => 'png'];
            
            if(isset($allowed[$type]) && $_FILES['picture']['size'] <= 3145728){
                $filename = "{$_SESSION['role']}_profile_". $user_id ."_". time() .".". $allowed[$type];
                $destination = __DIR__. '/../Images/pic_upload/'. $filename;

                if(move_uploaded_file($_FILES['picture']['tmp_name'], $destination)){
                    $picture_path = '../pic_upload/'. $filename;
                }else{
                    $picture_path = __DIR__. '/../Images/DefaultProfilePics/DefaultAcc'. rand(1, 6);
                }
            }else{
                $picture_path = __DIR__. '/../Images/DefaultProfilePics/DefaultAcc'. rand(1, 6);
            }
        }else{
            $picture_path = __DIR__. '/../Images/DefaultProfilePics/DefaultAcc'. rand(1, 6);
        }

        $conn -> begin_transaction();
        try{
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
        }catch(Exception $e){
            $conn -> rollback();
        }
        header("Location: ../{$_SESSION['role']}-homepage.html");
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
            <?php
            if($_SESSION['role'] == "student"){
                ?><h2>Student Profile Creation</h2><?php
            }else{
               ?><h2>Mentor Profile Creation</h2><?php
            }?>
            <img src = "user.png" id = "photo">
            <input type = "file" id = "file" name = "picture" accept = "image/*">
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
</body>
</html>