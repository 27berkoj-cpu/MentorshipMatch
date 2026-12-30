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
        $fields = ['first_name', 'last_name'];
        return [
            'table'    => '`4237754_mentorshipmatch`.`studentstb`',
            'pk'       => 'student_id',
            'editable' => $fields,
            'required' => $fields,
            'public'   => $fields,
        ];
    }
    $fields = ['first_name', 'last_name', 'current_career'];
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
function getProfileById(int $id, string $role){
    $database = new DBConn();
    $conn = $database->get_connection();

    if($role === 'student'){
        $query = "SELECT student_id, first_name, last_name, email, about_me, picture_path, created_at
        FROM studentstb
        WHERE student_id = ?;";
    }elseif($role === 'mentor'){
        $query = "SELECT mentor_id, first_name, last_name, email, current_career, about_me, picture_path, rating, created_at
        FROM mentorstb
        WHERE mentor_id = ?";
    }else{
        $conn->close();
        return null;
    }
    $statement = $conn->prepare($query);
    $statement-> bind_param("i",$id);
    $statement->execute();

    $result = $statement->get_result();
    $profile = $result->fetch_assoc() ?: null;

    $statement->close();
    $conn->close();
    return $profile;

    
}
function getMentorReviews(int $id): array { //This function takes the mentor id and run a query to get all their reviews 
    if ($id <= 0) {
        return [];
    }

    $database = new DBConn();
    $conn = $database->get_connection();

    $statement = $conn->prepare(
        "SELECT r.reviews_id, r.rating, r.review_msg, r.created_at,
                CONCAT_WS(' ', s.first_name, s.last_name) AS student_name
         FROM reviews r
         JOIN studentstb s ON s.student_id = r.student_id
         WHERE r.mentor_id = ?
         ORDER BY r.created_at DESC"
    );
    if(!$statement){
        $conn->close();
        return[];
    }
    $statement->bind_param('i', $id);

    if(!$statement->execute()){
        $statement->close();
        $conn->close();
        return[];
    }
    $reviews = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
    $conn->close();
    return $reviews;
}

function updateProfile (int $id, string $role, array $changes){ //This function take the user and the changes in a array and updates the database to the new info from editprofile.php
    $database = new DBConn();
    $conn = $database -> get_connection();

    if($role === 'student'){
        $table = "studentstb";
        $userCol = "student_id";
        $allowed = ['about_me'];
    }elseif($role === 'mentor'){
        $table = 'mentorstb';
        $userCol = "mentor_id";
        $allowed = ['about_me','current_career'];
    }else{
        $conn->close();
        return false;
    }
    $updates = [];
    $values = [];

    foreach($changes as $column => $value){
        if(!in_array($column,$allowed,true)){
            $conn-> close();
            return false;
        }
        $updates[] = "$column = ?";
        $values[] = $value;
    }
    if(empty($updates)){
        $conn->close();
        return false;
    }
    $query = "UPDATE $table SET " . implode(', ', $updates) .
    " WHERE  $userCol = ?";

    $statement = $conn -> prepare($query);

    if(!$statement)
    {
        $conn->close();
        return false;
    }
    //Get the amount of parameters that will be updated
    $values[] = $id;
    $amount = str_repeat('s', count($changes)) . 'i';
    $statement->bind_param($amount, ...$values);
    $updatedProfile = $statement->execute();
    $statement->close();
    $conn->close();
    return $updatedProfile;

}

function updateProfileFields($id, $role,$fields){ //This function updates the profile fields based on the info givenn=
    $database = new DBConn();
    $conn = $database->get_connection();
    

    if($role === 'student'){
        $table = 'student_fields';
        $userCol = 'sf_student';
        $fieldCol = 'sf_field';
    }elseif($role === 'mentor'){
        $table = 'mentor_field';
        $userCol = 'mf_mentor';
        $fieldCol = 'mf_field';
    }else{
        $conn->close();
        return false;
    }
    $conn->begin_transaction(); //This line is need to make sure the deletion and insert are on single operation
    $query = "DELETE FROM $table WHERE $userCol = ?";
    $stmt = $conn->prepare($query);

    if(!$stmt){
        $conn->rollback();
        $conn->close();
        return false;
    }

    $stmt->bind_param("i", $id);

    if (!$stmt->execute()) {
        $stmt -> close();
        $conn -> rollback();
        return false;
    }

    $stmt -> close();

    // Insert selected fields
    if(!empty($fields))
    {
        $query = "INSERT INTO $table ($userCol, $fieldCol) VALUES (?, ?)";
        $stmt = $conn->prepare($query);

        if(!$stmt){
            $conn->rollback();
            $conn->close();
            return false;
        }

        foreach ($fields as $field_id) {
            $stmt->bind_param("ii", $id, $field_id);

            if(!$stmt->execute()){
                $stmt->close();
                $conn->rollback();
                $conn->close();
                return false;
            }
        }

        $stmt->close();
    }

    $conn->commit(); //This line is needed to save the changes
    $conn->close();
    return true;
}
?>