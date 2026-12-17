<?php
require_once __DIR__ . '/../database/server.php';

class Logout
{
    public static function logout(): void
    {
        session_start();
        $_SESSION = [];

        setcookie(session_name(), '', time() - 42000, '/');

        session_destroy();
        header('Location: ../mainpages/index.html');
        exit;
    }
}
Logout::logout();
?>
