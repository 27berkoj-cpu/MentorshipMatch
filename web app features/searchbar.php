<?php
   
    require_once __DIR__ . '/../database/session.php';
    require_once __DIR__. '/../database/server.php';
    require_once __DIR__. '/../database/field.php';
    
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $dbConn = new DBConn();
    $conn = $dbConn -> get_connection();
    

    if(
        $_SERVER['REQUEST_METHOD'] === 'GET'
        && (
            isset($_GET['search'])
            || isset($_GET['role'])
            || isset($_GET['advanced'])
            || isset($_GET['date'])
            || isset($_GET['email'])
            || isset($_GET['operator'])
        )
    ){
        Search::resetResults();
        $search = trim($_GET['search'] ?? '');
        $role = trim($_GET['role'] ?? '');
        $tables = ['student' => '`4237754_mentorshipmatch`.studentstb', 'mentor' => '`4237754_mentorshipmatch`.mentorstb'];
        if (!array_key_exists($role, $tables)) {
            exit;
        }
        $advanced = $_GET['advanced'] ?? [];
        $date = trim($_GET['date'] ?? '');
        $email = trim($_GET['email'] ?? '');
        $operator = trim($_GET['operator'] ?? '');
        $allowed_operator = ['=', '<=', '>='];

        if(!is_array($advanced)){
            $advanced =[]; //Options are: email
        }

        $conn -> begin_transaction();
        try{
            $search_term = "%{$search}%";
            $emailS = "%{$email}%";
            $table = $tables[$role];
            $sql = "SELECT CONCAT_WS(' ', first_name, last_name) AS name FROM {$table} 
            WHERE CONCAT_WS(' ', first_name, last_name) LIKE ?";
            $types = 's';
            $params = [$search_term]; //Query to get all the mentors with this name or current career

            if(in_array('email', $advanced, true) && $email !== ''){ //search by email
                $sql .= " AND email LIKE ?";
                $types .= 's';
                $params[] = $emailS;
            }

            if(in_array('date', $advanced, true) && $date !== '' && in_array($operator, $allowed_operator, true)){ //search by date
                $sql .= " AND created_at {$operator} ?";
                $types .= 's';
                $params[] = $date;
            }

            $statement = $conn -> prepare($sql);
            $statement -> bind_param($types, ...$params);
            $statement -> execute();
            $result = $statement -> get_result();
            $_SESSION['search-result'] = $result;
            $statement -> close();
            $conn -> close();
            exit;
        }catch(Exception $e){
            exit;
        }
    }
    class Search{
        public static function resetResults(){
            $_SESSION['search-result'] = [];
        }
    }
?>