<?php

function sendAccountCreationEmail( // Sends an email notifying the user of their account creation.
    string $recipientEmail, //All variables needed to send the email are passed in as parameters.
    string $userName,
    string $role,
    string $academicGoal = '',
    string $currentCareer = '',
    string $careerField = ''
): void {
    if (!function_exists('proc_open')) { // Check if the proc_open function is available, which is required to run the Python script for sending emails.
        error_log('Unable to send account creation email: PHP proc_open is unavailable.');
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
function sendMentorSessionRequest( // Sends an email notifying the mentor that a student requested them.
    string $recipientEmail, //All variables needed to send the email are passed in as parameters.
    string $userName,
    string $studentName = '',
    string $session_datetime = '',
    string $fieldOfFocus = ''
):void{
    
}


