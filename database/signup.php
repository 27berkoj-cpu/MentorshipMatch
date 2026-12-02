<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/server.php";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email     = strtolower(trim($_POST["email"] ?? ""));
    $password  = $_POST["password"] ?? "";
    $type      = $_POST["account_type"] ?? "";
    $firstName = trim($_POST["first_name"] ?? "");
    $lastName  = trim($_POST["last_name"] ?? "");

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255 || strlen($password) < 8 || strlen($password) > 72) {
        echo "Enter a valid email and a password of 8 to 72 characters.";
        exit;
    }

    if ($firstName === "" || $lastName === "" || strlen($firstName) > 255 || strlen($lastName) > 255) {
        echo "Enter your first and last name.";
        exit;
    }

    if ($type === "student") {
        $table = "studentstb";
    } elseif ($type === "mentor") {
        $table = "mentorstb";
    } else {
        echo "Please choose whether you are signing up as a student or a mentor.";
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $db_conn = new DBConn();
        $conn = $db_conn -> get_connection();
        $stmt = $conn->prepare("INSERT INTO `$table` (first_name, last_name, email, password, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssss", $firstName, $lastName, $email, $hash);
        $stmt->execute();
        $userId = (int) $stmt->insert_id; // Get the ID of the newly inserted user
        $stmt->close();
        //
        session_regenerate_id(true);  //I had to regenerate the session id to precent uncessary login in screens --Joshua
        $_SESSION['user'] = [
            'id' => $userId,
            'email' => $email,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'role' => $type,
        ];
        // $_SESSION['user_id'] = $userId;
        // $_SESSION['role'] = $type;
        // User id set as a global variable to be used in other pages to identify the user and their role. 
        if ($type === 'student') {
            header('Location: ../student/student-homepage.html');
        } else {
            header('Location: ../mentor/mentor-homepage.html');
        }
        exit;
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        if ($e->getCode() == 1062) {
            echo "That email is already registered.";
        } else {
            echo "Something went wrong.";
        }
    }
    if($type === "student"){
        header('Location: ' . ($type ? '../student/student-homepage.html' : '../mentor/mentor-homepage.html'));
        exit;
    }
    header('Location: ' . ($type ? '../mentor/mentor-homepage.html' : '../student/student-homepage.html'));
    exit;
}
?>