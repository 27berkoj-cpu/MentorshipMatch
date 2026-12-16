<?php

class DBConn
{
    private $host = 'localhost';
    private $user = 'root';
    private $pass = 'password';
    private $dbname = 'mentorshipmatch';
    private $port = 3306;

    // Atspace settings for deployment; provide the password privately when switching.
    // private $host = 'pdb1050.atspace.me';
    // private $user = '4237754_mentorshipmatch';
    // private $pass = 'YOUR_ATSPACE_DB_PASSWORD';
    // private $dbname = '4237754_mentorshipmatch';
    // private $port = 3306;
    private $conn;

    public function __construct()
    {
        $host = getenv('MENTORSHIPMATCH_DB_HOST') ?: $this->host;
        $user = getenv('MENTORSHIPMATCH_DB_USER') ?: $this->user;
        $password = getenv('MENTORSHIPMATCH_DB_PASSWORD');
        $password = $password === false || $password === '' ? $this->pass : $password;
        $dbname = getenv('MENTORSHIPMATCH_DB_NAME') ?: $this->dbname;
        $port = (int) (getenv('MENTORSHIPMATCH_DB_PORT') ?: $this->port);

        $this->conn = new mysqli($host, $user, $password, $dbname, $port);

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
