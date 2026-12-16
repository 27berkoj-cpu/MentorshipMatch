<?php

class DBConn
{


// Atspace settings for deployment; provide the password privately when switching.
    // private $host = 'pdb1050.atspace.me';
    // private $user = '4237754_mentorshipmatch';
    // private $pass = 'YOUR_ATSPACE_DB_PASSWORD';
    // private $dbname = '4237754_mentorshipmatch';
    // private $port = 3306;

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
    
}
?>
