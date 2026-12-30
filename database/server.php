<?php
//This file is what we used to connect the to the database and have functions for page redirection
class DBConn
{


// Keep these Atspace settings commented out for a future deployment switch.
    // private $host = 'pdb1050.atspace.me';
    // private $user = '4237754_mentorshipmatch';
    // private $pass = 'YOUR_ATSPACE_DB_PASSWORD';
    // private $dbname = '4237754_mentorshipmatch';
    // private $port = 3306;


    //Creds needed to connection to the database 
    private $host = 'localhost';
    private $user = 'root';
    private $pass = 'password';
    private $dbname = 'mentorshipmatch'; 
    private $conn;

    public function __construct()
    {
        

        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname);

        if ($this->conn->connect_error) {
            die('Connection Failed: ' . $this->conn->connect_error);
        }
    }

    public function get_connection()
    {
        return $this->conn;
    }

    public function close_connection()
    {
        $this->conn->close();
    }
    //Function to check if the user is a studnet and redirect them to login if not (used for student pages)
    public static function check_ifstudent()
    {
        if (
            empty($_SESSION['user'])
            || ($_SESSION['user']['role'] ?? '') !== 'student'
            || (int) ($_SESSION['user']['id'] ?? 0) <= 0
        ) { //redirect user to signup if they are not signed in as a student
            header('Location: ../mainpages/login.html');
            exit;
        }
    }
    //Function to check if the user is a mentor and redirect them to login if not (used for mentor pages)
    public static function check_ifmentor()
    {
        if (
            empty($_SESSION['user'])
            || ($_SESSION['user']['role'] ?? '') !== 'mentor'
            || (int) ($_SESSION['user']['id'] ?? 0) <= 0
        ) { //redirect user to signup if they are not signed in as a mentor
            header('Location: ../mainpages/login.html');
            exit;
        }
    }
    //Function to check if the user is a admin and redirect them to login if not (used for admin pages)
    public static function check_ifadmin()
    {
        if (
            empty($_SESSION['user'])
            || ($_SESSION['user']['role'] ?? '') !== 'admin'
            || (int) ($_SESSION['user']['id'] ?? 0) <= 0
        ) { //redirect user to signup if they are not signed in as an admin
            header('Location: ../mainpages/login.html');
            exit;
        }
    }

    
}
?>
