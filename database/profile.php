<?php
declare(strict_types=1);

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/server.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$db = (new DBConn())->get_connection();

const MAX_LEN = 255;
const REQUESTS_TABLE = '`4237754_mentorshipmatch`.`mentor_requests`';

// Runs a prepared query.
function run(string $sql, array $params = []): mysqli_stmt {
    global $db;
    $st = $db->prepare($sql);
    if ($params) {
        $st->bind_param(implode('', array_map(fn($p) => is_int($p) ? 'i' : 's', $params)), ...$params);
    }
    $st->execute();
    return $st;
}

// Returns the first row of a query or null.
function row(string $sql, array $params = []): ?array {
    return run($sql, $params)->get_result()->fetch_assoc() ?: null;
}

// Sends a JSON response and exits.
function respond(int $code, array $body): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($body);
    exit;
}

// Sends a JSON error response.
function fail(int $code, string $msg, array $details = []): never {
    respond($code, ['error' => $msg] + ($details ? ['details' => $details] : []));
}

// Returns the decoded JSON request body.
function jsonBody(): array {
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($data) ? $data : [];
}

// Returns the table and column settings for a role.
function schema(string $role): array {
    if ($role === 'student') {
        $fields = ['first_name', 'last_name', 'aca_goal'];
        return [
            'table'    => '`4237754_mentorshipmatch`.`studentstb`',
            'pk'       => 'student_id',
            'editable' => $fields,
            'required' => $fields,
            'public'   => $fields,
        ];
    }
    $fields = ['first_name', 'last_name', 'field', 'current_career'];
    return [
        'table'    => '`4237754_mentorshipmatch`.`mentorstb`',
        'pk'       => 'mentor_id',
        'editable' => $fields,
        'required' => $fields,
        'public'   => [...$fields, 'rating'],
    ];
}

// Gets the logged-in user from the session.
function currentUser(): array {
    $role = $_SESSION['role'] ?? $_SESSION['user']['role'] ?? null;
    if (!in_array($role, ['student', 'mentor'], true)) {
        fail(401, 'Authentication required');
    }

    $id = $_SESSION[$role . '_id'] ?? $_SESSION['user']['id'] ?? null;
    if ((int) $id <= 0) {
        fail(401, 'Authentication required');
    }

    $s = schema($role);
    $user = row("SELECT `{$s['pk']}` AS id FROM {$s['table']} WHERE `{$s['pk']}` = ?", [(int)$id]);
    $user or fail(401, 'Invalid session');

    return ['id' => (int)$user['id'], 'role' => $role];
}

// Loads a profile from the database.
function loadProfile(string $role, int $id, bool $isSelf): ?array {
    $s = schema($role);
    $cols = $isSelf ? [...$s['public'], 'email', 'created_at'] : $s['public'];
    $select = implode(', ', array_map(fn($c) => "`$c`", array_unique($cols)));

    $profile = row("SELECT `{$s['pk']}` AS id, $select FROM {$s['table']} WHERE `{$s['pk']}` = ? LIMIT 1", [$id]);
    if ($profile) {
        $profile['role'] = $role;
    }
    return $profile;
}

// Checks that all required fields are filled in.
function isComplete(array $profile, array $required): bool {
    foreach ($required as $col) {
        if (trim((string)($profile[$col] ?? '')) === '') {
            return false;
        }
    }
    return true;
}

// Validates and cleans the submitted fields.
function validate(array $input, array $s, bool $requireAll): array {
    $clean = $errors = [];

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
        } elseif (($value = trim($value)) === '') {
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

    $errors && fail(422, 'Validation failed', $errors);
    $clean or fail(422, 'No fields provided');
    return $clean;
}

// Checks if the user is allowed to view another profile.
function canViewOther(array $me, string $targetRole, int $targetId): bool {
    if ($targetRole === 'mentor') {
        return true;
    }
    return $me['role'] === 'mentor' && row(
        'SELECT 1 AS ok FROM ' . REQUESTS_TABLE . ' WHERE mentor_id = ? AND student_id = ? LIMIT 1',
        [$me['id'], $targetId]
    ) !== null;
}

// Returns a profile as JSON.
function readProfile(array $me, string $role, int $id): void {
    $id > 0 or fail(422, 'Invalid id');

    $isSelf = $role === $me['role'] && $id === $me['id'];
    if (!$isSelf && !canViewOther($me, $role, $id)) {
        fail(403, 'You do not have access to this profile');
    }

    $profile = loadProfile($role, $id, $isSelf) ?? fail(404, 'Profile not found');
    if ($isSelf) {
        $profile['complete'] = isComplete($profile, schema($role)['required']);
    }
    respond(200, ['profile' => $profile]);
}

// Creates or updates the user's own profile.
function saveProfile(array $me, bool $create): void {
    $s = schema($me['role']);
    $existing = loadProfile($me['role'], $me['id'], true) ?? fail(404, 'Account not found');

    if ($create && isComplete($existing, $s['required'])) {
        fail(409, 'Profile already exists; use PUT to update it');
    }

    $data   = validate(jsonBody(), $s, $create);
    $set    = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($data)));
    $params = [...array_values($data), $me['id']];
    run("UPDATE {$s['table']} SET $set WHERE `{$s['pk']}` = ?", $params);

    if (is_array($_SESSION['user'] ?? null)) {
        $_SESSION['user'] = $data + $_SESSION['user'];
    }

    $profile = loadProfile($me['role'], $me['id'], true);
    $profile['complete'] = isComplete($profile, $s['required']);
    respond($create ? 201 : 200, ['profile' => $profile]);
}

// Routes the request.
try {
    $method = $_SERVER['REQUEST_METHOD'];
    $path   = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
    $path   = preg_replace('#^.*/' . preg_quote(basename(__FILE__), '#') . '#i', '', $path) ?: '/';
    $path   = rtrim($path, '/') ?: '/';
    $me     = currentUser();

    if ($path === '/profile' || $path === '/') {
        match ($method) {
            'GET'          => readProfile($me, $me['role'], $me['id']),
            'POST'         => saveProfile($me, true),
            'PUT', 'PATCH' => saveProfile($me, false),
            default        => fail(405, 'Method not allowed'),
        };
    }

    if (preg_match('#^/profile/(student|mentor)/(\d+)$#', $path, $m)) {
        $method === 'GET' or fail(405, 'Method not allowed');
        readProfile($me, $m[1], (int)$m[2]);
    }

    fail(404, 'Route not found');
} catch (Throwable $e) {
    error_log($e->getMessage());
    fail(500, 'Server error');
}
?>