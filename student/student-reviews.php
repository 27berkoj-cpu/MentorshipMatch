<?php
    session_start();
    require_once './database/server.php';
    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $dbConn = new DBConn();
        $conn = $dbConn -> get_connection();
        $user_id = $_SESSION['student_id'];
        $mentor_id = $_SESSION['mentor_id'];#make sure that this is grabbed from the session between student and mentor
        $rating = trim($_POST['rating'] ?? '');
        $comments = trim($_POST['comments'] ?? '');
        $conn -> begin_transaction();
        try{
            $statement = $conn -> prepare("INSERT INTO mentorshipmatch.student_review(student_id, rating, review_msg) VALUES(?, ?, ?) WHERE mentor_id = ?");
            $statement -> bind_param("iis", $user_id, $rating, $comments, $mentor_id);
            $statement -> execute();
            $statement -> close();

            $conn -> commit();
        }catch(Exception $e){
            $conn -> rollback();
        }
        exit;
    }
?>