<?php

class DBConn
{
    private $host = 'pdb1050.atspace.me';
    private $user = '4237754_mentorshipmatch';
    private $pass = ' -.!_Rlpm5^*AhAVR'; //Set an environment variable for the password and retrieve it here for security reasons.
    private $dbname = '4237754_mentorshipmatch';
    private $port = 3306;
    private $conn;

    public function __construct()
    {
        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname, $this->port);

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
