
<?php
//This file is for users who are logging in, their creds are run through the database and there is also error handling for both security and if the user makes a mistake like wrong password
//Get the seesion and the server infomation that will allow us  change the session and acess the database
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/server.php';
require_once __DIR__ . '/field.php';
//The function is used to redirect the user to the login if somethine goes wrong and also take them to the same page as they were before
function redirectToLogin(string $error = 'invalid_request', string $role = '')
{
    $params = ['error' => $error];
    if (in_array($role, ['student', 'mentor','admin'], true)) {
        $params['role'] = $role;
    }

    header('Location: ../mainpages/login.html?' . http_build_query($params));
    exit;
}
//This function updates the session to the appriote user, this includes adding their id and role
function startSession(int $id, string $role, array $data): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = array_merge($data, ['id' => $id, 'role' => $role]);
    unset($_SESSION['student_id'], $_SESSION['mentor_id'] ,$_SESSION['admin_id']);
    $_SESSION[$role . '_id'] = $id;
    $_SESSION['role'] = $role;
    $_SESSION['created'] = true;
}
//We redirect the user back to login in the event that the form is not on POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectToLogin();
}

$action = $_POST['action'] ?? ''; //Action is used to see if the user is logining in or signing up (The web app saves whether the user is logging in or signing up in login.html)
$role = $_POST['role'] ?? ''; //Role is to see if the user is a student, mentor, or admin (There is hidden radio buttons on login.html that saves this info)
$email = strtolower(trim($_POST['email'] ?? '')); //We get the email and password from the form in login.html
$password = $_POST['password'] ?? '';

if ($action !== 'login' || !in_array($role, ['student', 'mentor','admin'], true)) { //If the user is not loginig in or is not a student, mentor or admin we send them back to login
    redirectToLogin();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) { //If the email is not valid or too long we send them back to login with the approite error message
    redirectToLogin('invalid_email', $role);
}
if ($password === '' || strlen($password) > 255) { //If the passowrd is empty or too long we redirect them back to login with the appriote error message
    redirectToLogin('invalid_credentials', $role);
}
$isAdmin = $role === 'admin'; //we set a variable to what role the user is logging in as to set the appriote table to that user
$isMentor = $role ==='mentor';
$isStudent = $role === 'student';
//we set a table variable that would be used in the query, the table is dependedt on what role to user is loging in as.
if($role === 'student'){ 
    $table = 'studentstb';
}
elseif($role === 'mentor'){
    $table = 'mentorstb';
}
elseif($role === 'admin'){
    $table = 'adminstb';
}
else{ //We also use this as an opprunity to check again if the user is logging in as a student mentor or admin
    redirectToLogin('invalid_credentials',$role);
}


try { //Query to get the user from the email they inputted, we use email becuase it is set as a unique key so there is only one account with one email
    $database = new DBConn();
    $db = $database->get_connection();
    $query = $db->prepare("SELECT * FROM {$table} WHERE email = ? LIMIT 1");
    $query->bind_param('s', $email);
    $query->execute();
    $account = $query->get_result()->fetch_assoc();  //we set the account to a variable to autheicate the user credintails
    $query->close();
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    redirectToLogin('account_error', $role);
}

if (!$account || !password_verify($password, $account['password'])) { //We verify theg passowrd the user inputted and checked to see if the account is valid
    redirectToLogin('invalid_credentials', $role);
}

$accountId = (int) $account[$role . '_id'];

$sessionData = [ //we update the session based on the info we have on the user from the database
    'email' => $account['email'],
    'first_name' => $account['first_name'],
    'last_name' => $account['last_name'],
    'picture-path' => $account['picture_path'],
    'about-me' => $account['about_me'],
];
if ($isStudent || $isMentor) {
    $fieldLookup = new Field();
    $sessionData['fields'] = $fieldLookup->getAllFieldsById($accountId, $role); //Add the fields to the session by using a function on field.php
}
if ($isMentor) {
    $sessionData['current_career'] = $account['current_career']; //we also add the mentor's current career and rating to the session\
    $sessionData['rating'] = $account['rating'];
}
startSession($accountId, $role, $sessionData);
if($isAdmin) { //If login is succesful we redirect the user to the appriote homepage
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