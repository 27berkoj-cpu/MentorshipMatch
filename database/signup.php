<?php
require_once __DIR__ . "/session.php";
require_once __DIR__ . "/server.php";

function redirectToSignup(string $error = "invalid_request", string $role = ""): void
{
    $params = [
        "error" => $error,
        "mode" => "signup",
    ];
    if (in_array($role, ["student", "mentor"], true)) {
        $params["role"] = $role;
    }


    header("Location: ../mainpages/login.html?" . http_build_query($params));
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    redirectToSignup();
}

$email     = strtolower(trim($_POST["email"] ?? ""));
$password  = $_POST["password"] ?? "";
$type      = $_POST["account_type"] ?? "";
$firstName = trim($_POST["first_name"] ?? "");
$lastName  = trim($_POST["last_name"] ?? "");

$currentCareer = "";
if ($type === "mentor") {
    $currentCareer = trim($_POST["current_career"] ?? "");

    if ($currentCareer === "" || strlen($currentCareer) > 255) {
        redirectToSignup("invalid_career", $type);
    }
}


if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255 || strlen($password) < 8 || strlen($password) > 72) {
    redirectToSignup("invalid_signup", $type);
}

if ($firstName === "" || $lastName === "" || strlen($firstName) > 255 || strlen($lastName) > 255) {
    redirectToSignup("invalid_signup", $type);
}



if ($type === "student") {
    $table = "studentstb";
} elseif ($type === "mentor") {
    $table = "mentorstb";
} elseif ($type === "admin"){
    $table = "adminstb";
} else {
    redirectToSignup("invalid_request");
}

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $db_conn = new DBConn();
    $conn = $db_conn->get_connection();
    $emailCheck = $conn->prepare("SELECT 1 FROM `$table` WHERE email = ? LIMIT 1");
    $emailCheck->bind_param("s", $email);
    $emailCheck->execute();
    $emailCheck->store_result();
    $emailExists = $emailCheck->num_rows > 0;
    $emailCheck->close();

    if ($emailExists) {
        redirectToSignup("email_exists", $type);
    }
    
    if ($type === "mentor") {
        $stmt = $conn->prepare("INSERT INTO `$table` (first_name, last_name, email, password, current_career, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("sssss", $firstName, $lastName, $email, $hash, $currentCareer);
    } elseif ($type === "student") {
        $stmt = $conn->prepare("INSERT INTO `$table` (first_name, last_name, email, password, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssss", $firstName, $lastName, $email, $hash);
    }
    $stmt->execute();
    $userId = (int) $stmt->insert_id;
    $stmt->close();

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $userId,
        'email' => $email,
        'first_name' => $firstName,
        'last_name' => $lastName,
        'role' => $type,
    ];
    unset($_SESSION['student_id'], $_SESSION['mentor_id']);
    $_SESSION[$type . '_id'] = $userId;
    $_SESSION['role'] = $type;
    $_SESSION['created'] = true;

    if (!function_exists('proc_open')) {
        error_log('Unable to send account creation email: PHP proc_open is unavailable.');
    } else {
        $emailScript = __DIR__ . '/../web app features/accountcreation.py';
        $python = getenv('MENTORSHIPMATCH_PYTHON') ?: 'python';
        $process = proc_open([
            $python,
            $emailScript,
            $email,
            trim($firstName . ' ' . $lastName),
            $type,
            '',
            '',
            '',
        ], [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);

        if (is_resource($process)) {
            fclose($pipes[0]);
            $emailOutput = stream_get_contents($pipes[1]);
            $emailError = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);

            if (proc_close($process) !== 0) {
                error_log('Unable to send account creation email: ' . trim($emailError . ' ' . $emailOutput));
            }
        } else {
            error_log('Unable to start the Python process for the account creation email.');
        }
    }

    if ($type === 'student') {
        header('Location: ../student/student-homepage.html');
    } else {
        header('Location: ../mentor/mentor-homepage.html');
    }
    exit;
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    if ($e->getCode() == 1062) {
        redirectToSignup("email_exists", $type);
    } else {
        redirectToSignup("account_error", $type);
    }
}