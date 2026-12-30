<?php
    require_once __DIR__. '/../database/session.php';
    require_once __DIR__. '/../database/server.php';
    require_once __DIR__. '/../database/field.php';
    require_once __DIR__. '/../database/sql.php';
    require_once __DIR__ . '/../database/optimized.php';
    require_once __DIR__ . '/../database/email.php';

    $role = $_SESSION['role'] ?? '';
    $user_id = (int) ($_SESSION['user']['id'] ?? 0);

    if (
    empty($_SESSION['created']) ||
    $user_id <= 0 ||
    !in_array($role, ['student', 'mentor'], true) // I added the user_id greater than 0  to ensure that the user ID is valid. To prevent sql injections
    ) {
    header('Location: ../mainpages/index.html');
    exit;
    }
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db_conn = new DBConn();
    $conn = $db_conn -> get_connection();
    $field_array = Field::selectField();
    $tables = ['student' => '`4237754_mentorshipmatch`.studentstb', 'mentor' => '`4237754_mentorshipmatch`.mentorstb'];
    $tables_field = ['student' => '`4237754_mentorshipmatch`.student_fields', 'mentor' => '`4237754_mentorshipmatch`.mentor_field'];
    $column = ['student' => 'student_id', 'mentor' => 'mentor_id'];
    $junction_columns = [
        'student' => ['sf_student', 'sf_field'],
        'mentor' => ['mf_mentor', 'mf_field'],
    ];


    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $about = trim($_POST['about-me'] ?? '');
        $interests = array_map('intval', $_POST['ids'] ?? []);
        $tables = $tables[$role];
        $tables_field = $tables_field[$role];
        $column = $column[$role];
        [$junctionUserColumn, $junctionFieldColumn] = $junction_columns[$role];

        
        $statement = $conn->prepare( // Check if the user already has a profile picture in the database.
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
                    $role
                );
                $picture_path = $images['optimized'];
            } catch (Throwable $e) {
                $upload_error = $e->getMessage();
            }
        }

        if ($picture_path === null) {
            $picture_path = '../Images/DefaultProfilePics/DefaultAcc' . rand(1, 6) . '.png';
        }

        if ($upload_error === null) {
            try{
                // Save profile details and interests together to avoid partial updates.
                $conn -> begin_transaction();
                $statement = $conn -> prepare("UPDATE {$tables} SET picture_path = ?, about_me = ? WHERE {$column} = ?");
                $statement -> bind_param("ssi", $picture_path, $about, $user_id);
                $statement -> execute();
                $statement -> close();

                $statement = $conn -> prepare(
                    "INSERT INTO {$tables_field}({$junctionUserColumn}, {$junctionFieldColumn}) VALUES(?, ?)"
                );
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
            $_SESSION['user']['about-me'] = $about;
            $_SESSION['user']['picture-path'] = $picture_path;
            $_SESSION['user']['fields'] = array_values(array_unique(array_map('intval', $interests)));
           
            $query = $conn->prepare(
                "SELECT f.field
                 FROM `4237754_mentorshipmatch`.feilds f
                 JOIN {$tables_field} j ON j.{$junctionFieldColumn} = f.idfields
                 WHERE j.{$junctionUserColumn} = ?
                 ORDER BY f.field"
            );
            // Get the selected fields for the user to include in the account creation email.
            $query->bind_param('i', $user_id);
            $query->execute();
            $fieldNames = [];
            $fieldResult = $query->get_result();
            // Collect each field name so it can be placed in the account email.
            while ($field = $fieldResult->fetch_assoc()) { //can't do foreach because the array does not exist yet, so we have to loop through the result set and build the array of field names.
                $fieldNames[] = $field['field'];
            }
            $fieldResult->free();
            $query->close();

            // .
            $selectedFields = implode(', ', $fieldNames); //Connect all the field names into a single string to be used in the email.
            $userName = trim( // Get the user's full name for the email.
                ($_SESSION['user']['first_name'] ?? '') . ' ' .
                ($_SESSION['user']['last_name'] ?? '')
            );
            sendAccountCreationEmail( 
                $_SESSION['user']['email'] ?? '',
                $userName ?: 'Member',
                $role,
                $role === 'student' ? $selectedFields : '',
                $role === 'mentor' ? ($_SESSION['user']['current_career'] ?? '') : '',
                $role === 'mentor' ? $selectedFields : ''
            );

            $homepage = $role === 'student'
                ? '../student/student-homepage.php'
                : '../mentor/mentor-homepage.php';
            header("Location: {$homepage}");
            exit;
        }
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Your Profile</title>
    <script src = "../javascript/profile-creation.js" defer></script>
    <link rel = "stylesheet" href = "../styles/profile-creation.css">
</head>
<body>
    <form method = 'POST' enctype = "multipart/form-data">
        <section class = "container" id = "picture">
            <?php
            if($role == "student"){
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
            <textarea id = "about" name = "about-me" rows = "5" placeholder = "Tell us about yourself! Include your school, age and academic interests!" required></textarea>
        </section>
        <section class = "container" id = "interests">
            <?php
            if($role == "student"){
                ?><h2>What Careers Interest You?</h2><?php
            }else{
               ?><h2>What Fields Do You Work In?</h2><?php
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