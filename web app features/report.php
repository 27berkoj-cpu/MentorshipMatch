<?php
    require_once __DIR__ . '/../database/server.php';
    session_start();
    $dbConn = new DBConn();
    $conn = $dbConn -> get_connection();
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $userid = $_SESSION['userid'];
    $mentor = "";
    $student = "";
    $role = $_SESSION['role'];
    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $msg = htmlspecialchars(trim($_POST['report'] ?? ''));
        $other_user = /*Grab it from the session data*/"";
        if($role == "mentor"){
            $mentor = $userid;
        }else{
            $student = $userid;
        }
        if(isset($mentor)){
            $student = $other_user;
        }else{
            $mentor = $other_user;
        }

        $conn -> begin_transaction();
        try{
            $sql = "INSERT INTO mentorshipmatch.reports(student_id, mentor_id, report_msg) VALUE(?, ?, ?)";
            $statement = $conn -> prepare($sql);
            $statement -> bind_param("iis", $student, $mentor, $msg);
            $statement -> execute();
            $statement -> close();
            $conn -> close();
            exit;
        }catch(Exception $e){
            exit;
        }
    }
?>