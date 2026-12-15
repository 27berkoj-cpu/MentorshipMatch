<?php
    class Logout{
        public static function logout(){
            session_start();
            $_SESSION = [];
            setcookie("PHPSESSION", "", time() - 3600, "/");
            session_destroy();
            header("Location: ../mainpages/index.html");
            exit;
        }
    }
?>