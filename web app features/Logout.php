<?php
require_once __DIR__ . '/../database/server.php';
require_once __DIR__ . '/../database/session.php';

class Logout
{
    public static function logout(): void
    {
        $_SESSION = [];

        setcookie(session_name(), '', time() - 42000, '/');

        session_destroy();
        header('Location: ../mainpages/index.html');
        exit;
    }
}
Logout::logout();
?>
