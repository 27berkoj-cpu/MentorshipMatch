<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/server.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$database = new DBConn();
$db = $database->get_connection();

const MAX_LEN = 255;
const REQUESTS_TABLE = '`mentorshipmatch`.`mentor_requests`';

function db(): mysqli {
    global $db;
    return $db;
}

function run(string $sql, array $params = []): mysqli_stmt {
    $st = db()->prepare($sql);
    if ($params) {
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) ? 'i' : 's';
        }
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    return $st;
}

function rows(string $sql, array $params = []): array {
    return run($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

function row(string $sql, array $params = []): ?array {
    return run($sql, $params)->get_result()->fetch_assoc() ?: null;
}

function respond(int $code, array $body): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($body);
    exit;
}

function fail(int $code, string $msg, array $details = []): never {
    $body = ['error' => $msg];
    if ($details) {
        $body['details'] = $details;
    }
    respond($code, $body);
}

function jsonBody(): array {
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($data) ? $data : [];
}

function schema(string $role): array {
    if ($role === 'student') {
        return [
            'table'    => '`mentorshipmatch`.`studentstb`',
            'pk'       => 'student_id',
            'editable' => ['first_name', 'last_name', 'aca_goal'],
            'required' => ['first_name', 'last_name', 'aca_goal'],
            'public'   => ['first_name', 'last_name', 'aca_goal'],
        ];
    }
    return [
        'table'    => '`mentorshipmatch`.`mentorstb`',
        'pk'       => 'mentor_id',
        'editable' => ['first_name', 'last_name', 'field', 'current_career'],
        'required' => ['first_name', 'last_name', 'field', 'current_career'],
        'public'   => ['first_name', 'last_name', 'field', 'current_career', 'rating'],
    ];
}

function currentUser(): array {
    $role = $_SESSION['role'] ?? ($_SESSION['user']['role'] ?? null);
    if (!in_array($role, ['student', 'mentor'], true)) {
        fail(401, 'Authentication required');
    }

    $id = $_SESSION[$role . '_id'] ?? ($_SESSION['user']['id'] ?? null);
    if (!$id) {
        fail(401, 'Authentication required');
    }

    $s = schema($role);
    $user = row("SELECT `{$s['pk']}` AS id FROM {$s['table']} WHERE `{$s['pk']}` = ?", [(int)$id]);
    if (!$user) {
        fail(401, 'Invalid session');
    }

    return ['id' => (int)$user['id'], 'role' => $role];
}

function loadProfile(string $role, int $id, bool $isSelf): ?array {
    $s = schema($role);
    $cols = $isSelf ? array_merge($s['public'], ['email', 'created_at']) : $s['public'];
    $select = implode(', ', array_map(fn($c) => "`$c`", array_unique($cols)));

    $profile = row(
        "SELECT `{$s['pk']}` AS id, $select FROM {$s['table']} WHERE `{$s['pk']}` = ? LIMIT 1",
        [$id]
    );
    if ($profile) {
        $profile['role'] = $role;
    }
    return $profile;
}

function isComplete(array $profile, array $required): bool {
    foreach ($required as $col) {
        if (!isset($profile[$col]) || trim((string)$profile[$col]) === '') {
            return false;
        }
    }
    return true;
}

function validate(array $input, array $s, bool $requireAll): array {
    $clean  = [];
    $errors = [];

    foreach ($s['editable'] as $col) {
        if (!array_key_exists($col, $input)) {
            if ($requireAll) {
                $errors[$col] = 'This field is required';
            }
            continue;
        }

        $value = $input[$col];
        if (!is_string($value)) {
            $errors[$col] = 'Must be a string';
            continue;
        }

        $value = trim($value);
        if ($value === '') {
            $errors[$col] = 'Cannot be empty';
        } elseif (mb_strlen($value) > MAX_LEN) {
            $errors[$col] = 'Must be ' . MAX_LEN . ' characters or fewer';
        } else {
            $clean[$col] = $value;
        }
    }

    foreach (array_diff(array_keys($input), $s['editable']) as $col) {
        $errors[(string)$col] = 'Field is not editable';
    }

    if ($errors) {
        fail(422, 'Validation failed', $errors);
    }
    if (!$clean) {
        fail(422, 'No fields provided');
    }
    return $clean;
}

function canViewOther(array $me, string $targetRole, int $targetId): bool {
    if ($targetRole === 'mentor') {
        return true;
    }
    if ($me['role'] !== 'mentor') {
        return false;
    }
    return row(
        'SELECT 1 AS ok FROM ' . REQUESTS_TABLE . ' WHERE mentor_id = ? AND student_id = ? LIMIT 1',
        [$me['id'], $targetId]
    ) !== null;
}

function readOwn(array $me): void {
    $profile = loadProfile($me['role'], $me['id'], true);
    if (!$profile) {
        fail(404, 'Profile not found');
    }
    $profile['complete'] = isComplete($profile, schema($me['role'])['required']);
    respond(200, ['profile' => $profile]);
}

function readOther(array $me, string $targetRole, int $targetId): void {
    if ($targetId <= 0) {
        fail(422, 'Invalid id');
    }
    if ($targetRole === $me['role'] && $targetId === $me['id']) {
        readOwn($me);
    }
    if (!canViewOther($me, $targetRole, $targetId)) {
        fail(403, 'You do not have access to this profile');
    }

    $profile = loadProfile($targetRole, $targetId, false);
    if (!$profile) {
        fail(404, 'Profile not found');
    }
    respond(200, ['profile' => $profile]);
}

function saveProfile(array $me, array $s, array $data, int $code): void {
    $set      = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($data)));
    $params   = array_values($data);
    $params[] = $me['id'];

    run("UPDATE {$s['table']} SET $set WHERE `{$s['pk']}` = ?", $params);

    if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
        foreach ($data as $col => $value) {
            $_SESSION['user'][$col] = $value;
        }
    }

    $profile = loadProfile($me['role'], $me['id'], true);
    $profile['complete'] = isComplete($profile, $s['required']);
    respond($code, ['profile' => $profile]);
}

function createProfile(array $me): void {
    $s = schema($me['role']);
    $existing = loadProfile($me['role'], $me['id'], true);
    if (!$existing) {
        fail(404, 'Account not found');
    }
    if (isComplete($existing, $s['required'])) {
        fail(409, 'Profile already exists; use PUT to update it');
    }
    saveProfile($me, $s, validate(jsonBody(), $s, true), 201);
}

function updateProfile(array $me): void {
    $s = schema($me['role']);
    if (!loadProfile($me['role'], $me['id'], true)) {
        fail(404, 'Account not found');
    }
    saveProfile($me, $s, validate(jsonBody(), $s, false), 200);
}

try {
    $method = $_SERVER['REQUEST_METHOD'];
    $path   = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
    $path   = preg_replace('#^.*/' . preg_quote(basename(__FILE__), '#') . '#i', '', $path) ?: '/';
    $path   = rtrim($path, '/') ?: '/';
    $me     = currentUser();

    if ($path === '/profile' || $path === '/') {
        if ($method === 'GET')                        readOwn($me);
        if ($method === 'POST')                       createProfile($me);
        if ($method === 'PUT' || $method === 'PATCH') updateProfile($me);
        fail(405, 'Method not allowed');
    }

    if (preg_match('#^/profile/(student|mentor)/(\d+)$#', $path, $m)) {
        if ($method !== 'GET') {
            fail(405, 'Method not allowed');
        }
        readOther($me, $m[1], (int)$m[2]);
    }

    fail(404, 'Route not found');
} catch (Throwable $e) {
    error_log($e->getMessage());
    fail(500, 'Server error');
}
?>