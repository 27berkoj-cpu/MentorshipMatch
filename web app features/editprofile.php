<?php

// Load session, database, profile, field, CSRF, and image helpers.
require_once __DIR__ . '/../database/session.php';
require_once __DIR__ . '/../database/server.php';
require_once __DIR__ . '/../database/profile.php';
require_once __DIR__ . '/../database/field.php';
require_once __DIR__ . '/../database/csrf.php';
require_once __DIR__ . '/../database/optimized.php';

$role = $_SESSION['user']['role'] ?? $_SESSION['role'] ?? '';
$userId = (int) ($_SESSION['user']['id'] ?? 0);

// User needs to be signed in as student or mentor.
if (!in_array($role, ['student', 'mentor'], true) || $userId <= 0) {
    header('Location: ../mainpages/login.html');
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$profile = getProfileById($userId, $role);
if (!$profile) {
    http_response_code(404);
    exit('Profile not found.');
}

$field_array = Field::selectField();
$selectedFieldIds = is_array($_SESSION['user']['fields'] ?? null)
    ? array_values(array_unique(array_map('intval', $_SESSION['user']['fields'])))
    : [];
$errors = [];
$statusMessage = '';

// Validate profile updates submitted by the user.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate($_POST['_csrf'] ?? null)) {
        $errors['csrf'] = 'Your session has expired. Please try again.';
    } else {
        $aboutMe = trim((string) ($_POST['about_me'] ?? ''));
        $currentCareer = trim((string) ($_POST['current_career'] ?? ''));
        $submittedFieldIds = array_map('intval', is_array($_POST['ids'] ?? null) ? $_POST['ids'] : []);
        $validFieldIds = array_map(
            static fn(Field $field): int => (int) $field->get_id(),
            $field_array
        );

        if (strlen($aboutMe) > 255) {
            $errors['about_me'] = 'About me must be 255 characters or fewer.';
        }
        if ($role === 'mentor' && (strlen($currentCareer) === 0 || strlen($currentCareer) > 255)) {
            $errors['current_career'] = 'Current career is required and must be 255 characters or fewer.';
        }

        $submittedFieldIds = array_values(array_unique(array_filter(
            $submittedFieldIds,
            static fn(int $id): bool => $id > 0
        )));
        foreach ($submittedFieldIds as $fieldId) {
            if (!in_array($fieldId, $validFieldIds, true)) {
                $errors['fields'] = 'One or more selected fields are invalid.';
                break;
            }
        }

        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $passwordRequested = $newPassword !== '' || $confirmPassword !== '';

        if ($passwordRequested) {
            if ($newPassword === '' || $confirmPassword === '') {
                $errors['password'] = 'Enter the new password and confirmation.';
            } elseif (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
                $errors['password'] = 'New password must be between 8 and 72 characters.';
            } elseif (!hash_equals($newPassword, $confirmPassword)) {
                $errors['password'] = 'New password and confirmation do not match.';
            }
        }

        $picturePath = (string) ($profile['picture_path'] ?? '');
        $uploadError = null;
        if (
            isset($_FILES['picture']) &&
            ($_FILES['picture']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            try {
                $images = optimizeProfileImage($_FILES['picture'], $userId, $role);
                $picturePath = $images['optimized'];
            } catch (Throwable $e) {
                $uploadError = $e->getMessage();
                $errors['picture'] = $uploadError;
            }
        }

        if (!$errors) {
            $db = null;
            try {
                $db = (new DBConn())->get_connection();
                $table = $role === 'student' ? 'studentstb' : 'mentorstb';
                $idColumn = $role === 'student' ? 'student_id' : 'mentor_id';

                    $db->begin_transaction();

                    if ($role === 'student') {
                        $update = $db->prepare(
                            "UPDATE `studentstb`
                             SET about_me = ?, picture_path = ?
                             WHERE student_id = ?"
                        );
                        $update->bind_param('ssi', $aboutMe, $picturePath, $userId);
                    } else {
                        $update = $db->prepare(
                            "UPDATE `mentorstb`
                             SET about_me = ?, current_career = ?, picture_path = ?
                             WHERE mentor_id = ?"
                        );
                        $update->bind_param('sssi', $aboutMe, $currentCareer, $picturePath, $userId);
                    }
                    $update->execute();
                    $update->close();

                    if ($passwordRequested) {
                        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                        $passwordUpdate = $db->prepare(
                            "UPDATE `{$table}` SET password = ? WHERE `{$idColumn}` = ?"
                        );
                        $passwordUpdate->bind_param('si', $passwordHash, $userId);
                        $passwordUpdate->execute();
                        $passwordUpdate->close();
                    }

                    if ($role === 'student') {
                        $junctionTable = 'student_fields';
                        $junctionUserColumn = 'sf_student';
                        $junctionFieldColumn = 'sf_field';
                    } else {
                        $junctionTable = 'mentor_field';
                        $junctionUserColumn = 'mf_mentor';
                        $junctionFieldColumn = 'mf_field';
                    }

                    $delete = $db->prepare(
                        "DELETE FROM `{$junctionTable}` WHERE `{$junctionUserColumn}` = ?"
                    );
                    $delete->bind_param('i', $userId);
                    $delete->execute();
                    $delete->close();

                    $insert = $db->prepare(
                        "INSERT INTO `{$junctionTable}`
                         (`{$junctionUserColumn}`, `{$junctionFieldColumn}`) VALUES (?, ?)"
                    );
                    foreach ($submittedFieldIds as $fieldId) {
                        $insert->bind_param('ii', $userId, $fieldId);
                        $insert->execute();
                    }
                    $insert->close();

                    $db->commit();
                    $db->close();

                    $_SESSION['user']['about-me'] = $aboutMe;
                    $_SESSION['user']['picture-path'] = $picturePath;
                    $_SESSION['user']['fields'] = array_values($submittedFieldIds);
                    if ($role === 'mentor') {
                        $_SESSION['user']['current_career'] = $currentCareer;
                    }

                    header('Location: profile.php?updated=1');
                    exit;
                } catch (Throwable $e) {
                    if ($db !== null) {
                        try {
                            $db->rollback();
                        } catch (Throwable $rollbackError) {
                            error_log($rollbackError->getMessage());
                        }
                        $db->close();
                    }
                    error_log($e->getMessage());
                    $errors['save'] = 'Unable to save profile changes.';
                }
        

        $profile['about_me'] = $aboutMe;
        if ($role === 'mentor') {
            $profile['current_career'] = $currentCareer;
        }
        $selectedFieldIds = $submittedFieldIds;
        }
    }
}

$pictureUrl = thumbnailProfileUrl(trim((string) ($profile['picture_path'] ?? '')));
if ($pictureUrl === '') {
    $pictureUrl = '../Images/user.png';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Your Profile</title>
    <link rel="stylesheet" href="../style/editprofile.css">
    <script src="../javascript/profile-creation.js" defer></script>
</head>
<body>
    <!-- Profile edit form -->
    <h1 style="text-align: center;">Edit Profile</h1>

    <?php if (isset($_GET['updated'])) { ?>
        <p role="status">Profile updated successfully.</p>
    <?php } ?>
    <?php if (isset($errors['save'])) { ?>
        <p role="alert"><?= htmlspecialchars($errors['save']) ?></p>
    <?php } ?>
    <?php if (isset($errors['csrf'])) { ?>
        <p role="alert"><?= htmlspecialchars($errors['csrf']) ?></p>
    <?php } ?>

    <form method="post" action="editprofile.php" enctype="multipart/form-data">
        <?php csrf_field(); ?>

        <label for="about_me">About me</label><br>
        <textarea id="about_me" name="about_me" maxlength="255"><?= htmlspecialchars((string) ($profile['about_me'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
        <?php if (isset($errors['about_me'])) { ?>
            <p role="alert"><?= htmlspecialchars($errors['about_me']) ?></p>
        <?php } ?>
        <br>

        <?php if ($role === 'mentor') { ?>
            <label for="current_career">Current career</label><br>
            <input id="current_career"
                   type="text"
                   name="current_career"
                   maxlength="255"
                   value="<?= htmlspecialchars((string) ($profile['current_career'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                   required>
            <?php if (isset($errors['current_career'])) { ?>
                <p role="alert"><?= htmlspecialchars($errors['current_career']) ?></p>
            <?php } ?>
            <br>
        <?php } ?>

        <fieldset>
            <legend>Fields</legend>
            <?php foreach ($field_array as $field) { ?>
                <label class="interests">
                    <input type="checkbox"
                           name="ids[]"
                           value="<?= (int) $field->get_id() ?>"
                           <?= in_array((int) $field->get_id(), $selectedFieldIds, true) ? 'checked' : '' ?>>
                    <?= htmlspecialchars((string) $field->get_field()) ?>
                </label>
            <?php } ?>
        </fieldset>
        <?php if (isset($errors['fields'])) { ?>
            <p role="alert"><?= htmlspecialchars($errors['fields']) ?></p>
        <?php } ?>

        <h2>Change Password</h2>
        <label for="new_password">New password</label><br>
        <input id="new_password" type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password">
        <br>
        <label for="confirm_password">Confirm new password</label><br>
        <input id="confirm_password" type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password">
        <?php if (isset($errors['password'])) { ?>
            <p role="alert"><?= htmlspecialchars($errors['password']) ?></p>
        <?php } ?>

        <section class="container" id="picture">
            <h2>Profile Picture</h2>
            <img id="photo" src="<?= htmlspecialchars($pictureUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Profile picture">
            <input id="file" type="file" name="picture" accept="image/*">
            <?php if (isset($errors['picture'])) { ?>
                <p role="alert"><?= htmlspecialchars($errors['picture']) ?></p>
            <?php } ?>
        </section>

        <br><br>
        <input type="submit" value="Save Changes">
    </form>
</body>
</html>
