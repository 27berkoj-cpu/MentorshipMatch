<?php
//This files is for looging into the web applicaiton, it checks if credits are valid and send the user to the approiote page
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/server.php';

function redirectToLogin(string $error = 'invalid_request', string $role = '') //Function to take the role and error message and send it back to user when there is an error.
{
    $params = ['error' => $error];
    if (in_array($role, ['student', 'mentor','admin'], true)) {
        $params['role'] = $role;
    }

    header('Location: ../mainpages/login.html?' . http_build_query($params));
    exit;
}

function startSession(int $id, string $role, array $data): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = array_merge($data, ['id' => $id, 'role' => $role]);
    unset($_SESSION['student_id'], $_SESSION['mentor_id'] ,$_SESSION['admin_id']);
    $_SESSION[$role . '_id'] = $id;
    $_SESSION['role'] = $role;
    $_SESSION['created'] = true;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectToLogin();
}

$action = $_POST['action'] ?? '';
$role = $_POST['role'] ?? '';
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if ($action !== 'login' || !in_array($role, ['student', 'mentor','admin'], true)) {
    redirectToLogin();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    redirectToLogin('invalid_email', $role);
}
if ($password === '' || strlen($password) > 255) {
    redirectToLogin('invalid_credentials', $role);
}
$isAdmin = $role === 'admin';
$isMentor = $role ==='mentor';
$isStudent = $role === 'student';

if($role === 'student'){ //find a more efficient method
    $table = 'studentstb';
}
elseif($role === 'mentor'){
    $table = 'mentorstb';
}
elseif($role === 'admin'){
    $table = 'adminstb';
}
else{
    redirectToLogin('invalid_credentials',$role);
}


try {
    $database = new DBConn();
    $db = $database->get_connection();
    $query = $db->prepare("SELECT * FROM {$table} WHERE email = ? LIMIT 1");
    $query->bind_param('s', $email);
    $query->execute();
    $account = $query->get_result()->fetch_assoc();
    $query->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    redirectToLogin('account_error', $role);
}

if (!$account || !password_verify($password, $account['password'])) {
    redirectToLogin('invalid_credentials', $role);
}

$accountId = (int) $account[$role . '_id'];

$sessionData = [
    'email' => $account['email'],
    'first_name' => $account['first_name'],
    'last_name' => $account['last_name'],
];
if ($isStudent) {
    //add student_fields data
} elseif($isMentor) {
    $sessionData['current_career'] = $account['current_career'];
    //add mentor_fields data

    }
startSession($accountId, $role, $sessionData);
if($isAdmin) {
    header('Location: ../admin/admin-homepage.php');
    exit;
}
elseif($isMentor){
    header('Location: ../mentor/mentor-homepage.php');
    exit;
}
else if($isStudent){
    header('Location: ../student/student-homepage.php');
    exit;
}
exit;
