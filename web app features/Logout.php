<?php
require_once __DIR__ . '/../database/server.php';
require_once __DIR__ . '/../database/session.php';

class Logout
{
    public static function logout(): void
    {
       // session_start();
        $_SESSION = array();
        if(ini_get("session.use_cookies")){
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        }
        
        session_destroy();
        header('Location: ../mainpages/index.html');
        exit;
    }
}
Logout::logout();
?>
