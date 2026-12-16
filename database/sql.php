<?php
    require_once __DIR__. '/server.php';
    require_once __DIR__. '/field.php';
    class SQL{
        private string $sqlDelete, $sqlSelect, $statement = "";

        public static function delete(string $table, string $variable, string $value){
            $sqlDelete = "DELETE FROM `4237754_mentorshipmatch`.".$table ." WHERE ". $variable ." = " . $value .";";
            $db_conn = new DBConn();
            $conn = $db_conn -> get_connection();
            SQL::sqlExec($sqlDelete, false);
            $sqlDelete = "";
            $conn -> close();
        }

        public static function selectFrom(string $row, string $table): mysqli_result{
            $sqlSelect = "SELECT ". $row ." FROM `4237754_mentorshipmatch`.". $table. ";";
            $db_conn = new DBConn();
            $conn = $db_conn -> get_connection();
            $sqlSelect = "";
            $conn -> close();
            return SQL::sqlExec($sqlSelect, true);
        }

        public static function sqlExec(string $uStatement, bool $answer = false): mixed{
            $db_conn = new DBConn();
            $conn = $db_conn -> get_connection();
            if(str_contains(strtoupper($uStatement), "DELETE") && str_contains(strtoupper($uStatement), "WHERE") || str_contains(strtoupper($uStatement), "INSERT") && str_contains(strtoupper($uStatement), "WHERE")|| str_contains(strtoupper($uStatement), "UPDATE")){
                $answer = false;
                $statement = $conn -> prepare($uStatement);
                if($statement === false){
                    die("Error with prepare statement: ". $conn -> error);
                }
                $statement -> execute();
            }elseif(!str_contains(strtoupper($uStatement), "DELETE")){
                $statement = $conn -> prepare($uStatement);
                if($statement === false){
                    die("Error with prepare statement: ". $conn -> error);
                }
                $statement -> execute();
            }else{
                $answer = false;
            }
            if($answer && isset($statement)){
                $result = $statement -> get_result();
                $statement -> close();
                $conn -> close();
                return $result;
            }elseif(!$answer && isset($statement)){
                $statement -> close();
                $conn -> close();
                return true;
            }
            return false;
        }
    }
?>