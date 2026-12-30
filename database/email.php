<?php
//This file sends the automated email messages to the python scripts using the paramters provided
function sendAccountCreationEmail( // Sends an email notifying the user of their account creation.
    string $recipientEmail, //All variables needed to send the email are passed in as parameters.
    string $userName,
    string $role,
    string $academicGoal = '',
    string $currentCareer = '',
    string $careerField = ''
): void {
    if (!function_exists('proc_open')) { // Check if the proc_open function is available, which is required to run the Python script for sending emails.
        error_log('Unable to send account creation email: PHP proc_open is niot available.');
        return;
    }

    $emailScript = __DIR__ . '/../web app features/accountcreation.py'; // Path to the Python script that sends the email.
    $python = getenv('MENTORSHIPMATCH_PYTHON') ?: 'python';
    $process = proc_open([ // Start the Python process to run the email script with the provided parameters.
        $python,
        $emailScript,
        $recipientEmail,
        $userName,
        $role,
        $academicGoal,
        $currentCareer,
        $careerField,
    ], [
        0 => ['pipe', 'r'], // Standard input for the process (not used here).
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes);

    if (!is_resource($process)) { // Check if the process was started successfully. If not, log an error and return.
        error_log('Unable to start the Python process for the account creation email.');
        return;
    }

    fclose($pipes[0]); // Close the standard input pipe because we don't need to send any input to the Python script.
    $emailOutput = stream_get_contents($pipes[1]); //Get the standard output and error output from the Python script.
    $emailError = stream_get_contents($pipes[2]); 
    fclose($pipes[1]);
    fclose($pipes[2]);

    if (proc_close($process) !== 0) { //If the Pyhton script did not go through successfully, log an error with the output and error messages from the script.
        error_log('Unable to send account creation email: ' . trim($emailError . ' ' . $emailOutput));
    }
}
function sendBookingConfirmationEmail( 
    string $recipientEmail, //Collect all the infomation needed or the email
    string $studentName,
    string $mentorName,
    string $sessionDate,
    int $duration,
    string $sessionType,
    string $mentorCareer,
    string $fieldOfFocus
): bool {
    if (!filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) { //Error handling if email is not valid
        error_log('Unable to send booking email: the signed-in student has no valid email address.');
        return false;
    }

    if (!function_exists('proc_open')) { // Check if the proc_open function is available, which is required to run the Python script for sending emails.
        error_log('Unable to send booking email: PHP proc_open is unavailable.');
        return false;
    }

    $emailScript = __DIR__ . '/../web app features/session-notification.py'; //Email script to send the email notification
    $python = getenv('MENTORSHIPMATCH_PYTHON') ?: 'python';
    $process = proc_open([ //All paramters needed for the email
        $python,
        $emailScript,
        $recipientEmail,
        $studentName ?: 'Student',
        $mentorName,
        $sessionDate,
        (string) $duration,
        $sessionType,
        $mentorCareer,
        $fieldOfFocus,
    ], [
        0 => ['pipe', 'r'], // Standard input for the process (not used here).
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes);

    if (!is_resource($process)) {
        error_log('Unable to start the Python process for the booking email.'); //Check to see if python script is avble to start
        return false;
    }

    fclose($pipes[0]);
    $emailOutput = stream_get_contents($pipes[1]);
    $emailError = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    if (proc_close($process) !== 0) {
        error_log('Unable to send booking email: ' . trim($emailError . ' ' . $emailOutput));
        return false;
    }

    return true;
}

function sendMentorSessionRequest( // Sends an email notifying the mentor of a new session request.
    string $mentorEmail, //Collect all the information needed for the email.
    string $mentorName,
    string $studentName,
    string $studentEmail,
    string $sessionDate,
    int $duration,
    string $sessionType,
    string $fieldOfFocus
): bool {
    if (!filter_var($mentorEmail, FILTER_VALIDATE_EMAIL)) { //Error handling if the mentor email is not valid.
        error_log('Unable to notify mentor: the selected mentor has no valid email address.');
        return false;
    }

    if (!filter_var($studentEmail, FILTER_VALIDATE_EMAIL)) { //Error handling if the student email is not valid.
        error_log('Unable to notify mentor: the signed-in student has no valid email address.');
        return false;
    }

    if (!function_exists('proc_open')) { // Check if the proc_open function is available, which is required to run the Python script for sending emails.
        error_log('Unable to notify mentor: PHP proc_open is unavailable.');
        return false;
    }

    $baseUrl = rtrim(
        getenv('MENTORSHIPMATCH_BASE_URL') ?: 'http://localhost/adp2/MentorshipMatch',
        '/'
    );
    $requestsUrl = $baseUrl . '/mentor/requests.php';
    $emailScript = __DIR__ . '/../web app features/session-notification.py'; //Email script to send the email notification.
    $python = getenv('MENTORSHIPMATCH_PYTHON') ?: 'python';
    $process = proc_open([ //All parameters needed for the email.
        $python,
        $emailScript,
        '--mentor-notification',
        $mentorEmail,
        $mentorName,
        $studentName,
        $studentEmail,
        $sessionDate,
        (string) $duration,
        $sessionType,
        $fieldOfFocus,
        $requestsUrl,
    ], [
        0 => ['pipe', 'r'], // Standard input for the process (not used here).
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes);

    if (!is_resource($process)) { //Check to see if the Python script is able to start.
        error_log('Unable to start the Python process for the mentor booking notification.');
        return false;
    }

    fclose($pipes[0]); // Close the standard input pipe because we don't need to send any input to the Python script.
    $emailOutput = stream_get_contents($pipes[1]); //Get the standard output and error output from the Python script.
    $emailError = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    if (proc_close($process) !== 0) { //If the Python script did not run successfully, log an error with the output and error messages from the script.
        error_log('Unable to send mentor booking notification: ' . trim($emailError . ' ' . $emailOutput));
        return false;
    }

    return true;
}

function sendSessionAcceptedEmail( // Sends an email notifying the student that their session request was accepted.
    string $studentEmail, //Collect all the information needed for the email.
    string $studentName,
    string $mentorName,
    string $sessionDate,
    int $duration,
    string $sessionType,
    string $fieldOfFocus
): bool {
    if (!filter_var($studentEmail, FILTER_VALIDATE_EMAIL)) { //Error handling if the student email is not valid.
        error_log('Unable to send session acceptance email: the student has no valid email address.');
        return false;
    }

    if (!function_exists('proc_open')) { // Check if the proc_open function is available, which is required to run the Python script for sending emails.
        error_log('Unable to send session acceptance email: PHP proc_open is unavailable.');
        return false;
    }

    $emailScript = __DIR__ . '/../web app features/session-notification.py'; //Email script to send the email notification.
    $python = getenv('MENTORSHIPMATCH_PYTHON') ?: 'python';
    $process = proc_open([ //All parameters needed for the email.
        $python,
        $emailScript,
        '--session-accepted',
        $studentEmail,
        $studentName,
        $mentorName,
        $sessionDate,
        (string) $duration,
        $sessionType,
        $fieldOfFocus,
    ], [
        0 => ['pipe', 'r'], // Standard input for the process (not used here).
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes);

    if (!is_resource($process)) { //Check to see if the Python script is able to start.
        error_log('Unable to start the Python process for the session acceptance email.');
        return false;
    }

    fclose($pipes[0]); // Close the standard input pipe because we don't need to send any input to the Python script.
    $emailOutput = stream_get_contents($pipes[1]); //Get the standard output and error output from the Python script.
    $emailError = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    if (proc_close($process) !== 0) { //If the Python script did not run successfully, log an error with the output and error messages from the script.
        error_log('Unable to send session acceptance email: ' . trim($emailError . ' ' . $emailOutput));
        return false;
    }

    return true;
}


