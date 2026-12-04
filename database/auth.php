<?php

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/server.php';

function redirectToLogin()
{
    header('Location: ../mainpages/login.html');
    exit;
}

function startSession(int $id, string $role, array $data): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = array_merge($data, ['id' => $id, 'role' => $role]);
    unset($_SESSION['student_id'], $_SESSION['mentor_id']);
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

if (!in_array($role, ['student', 'mentor'], true)) {
    redirectToLogin();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
    redirectToLogin();
}

$isStudent = $role === 'student';
$isMentor = $role === 'mentor';
$database = new DBConn();
$db = $database->get_connection();
$table = $isStudent ? 'studentstb' : 'mentorstb';

if ($action === 'signup') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $acaGoal = trim($_POST['aca_goal'] ?? '');
    $field = trim($_POST['field'] ?? '');
    $currentCareer = trim($_POST['current_career'] ?? '');

    if (
        $firstName === '' || $lastName === '' || strlen($firstName) > 255 || strlen($lastName) > 255 || strlen($password) < 8 || strlen($password) > 72 ||
        ($isStudent && ($acaGoal === '' || strlen($acaGoal) > 255)) ||
        ($isMentor && ($field === '' || strlen($field) > 255 || $currentCareer === '' || strlen($currentCareer) > 255))
    ) {
        redirectToLogin();
    }

    try {
        $check = $db->prepare("SELECT 1 FROM {$table} WHERE email = ? LIMIT 1");
        $check->bind_param('s', $email);
        $check->execute();
        $check->store_result();
        if ($check->num_rows > 0) {
            $check->close();
            redirectToLogin();
        }
        $check->close();

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        if ($isStudent) {
            $insert = $db->prepare(
                'INSERT INTO studentstb (first_name, last_name, email, password, aca_goal, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())'
            );
            $insert->bind_param('sssss', $firstName, $lastName, $email, $passwordHash, $acaGoal);
            $insert->execute();
        } else {
            $insert = $db->prepare(
                'INSERT INTO mentorstb (first_name, last_name, email, password, current_career, field, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, NOW())'
            );
            $insert->bind_param('ssssss', $firstName, $lastName, $email, $passwordHash, $currentCareer, $field);
            $insert->execute();
        }

        $newId = (int) $insert->insert_id;

        $sessionData = [
            'email' => $email,
            'first_name' => $firstName,
            'last_name' => $lastName,
        ];
        if ($isStudent) {
            $sessionData['aca_goal'] = $acaGoal;
        } else {
            $sessionData['field'] = $field;
            $sessionData['current_career'] = $currentCareer;
        }
        startSession($newId, $role, $sessionData);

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
                $role,
                $acaGoal,
                $currentCareer,
                $field,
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
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        redirectToLogin();
    }
} elseif ($action === 'login') {
    if ($password === '' || strlen($password) > 255) {
        redirectToLogin();
    }

    try {
        $query = $db->prepare("SELECT * FROM {$table} WHERE email = ? LIMIT 1");
        $query->bind_param('s', $email);
        $query->execute();
        $account = $query->get_result()->fetch_assoc();
        $query->close();
    } catch (mysqli_sql_exception $e) {
        error_log($e->getMessage());
        redirectToLogin();
    }

    if (!$account || !password_verify($password, $account['password'])) {
        redirectToLogin();
    }

    $accountId = (int) ($isStudent ? $account['student_id'] : $account['mentor_id']);

    $sessionData = [
        'email' => $account['email'],
        'first_name' => $account['first_name'],
        'last_name' => $account['last_name'],
    ];
    if ($isStudent) {
        $sessionData['aca_goal'] = $account['aca_goal'];
    } else {
        $sessionData['current_career'] = $account['current_career'];
        $sessionData['field'] = $account['field'];
    }
    startSession($accountId, $role, $sessionData);
} else {
    redirectToLogin();
}

header('Location: ' . ($isStudent ? '../student/student-homepage.html' : '../mentor/mentor-homepage.html'));
exit;