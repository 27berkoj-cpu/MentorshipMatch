<?php
    //This file is basically a functions for the fields
    require_once __DIR__. '/server.php';
    require_once __DIR__. '/sql.php';
    class Field{
        private int $id;
        private string $field;

        public function get_id(){
            return $this -> id;
        }
        public function get_field(){
            return $this -> field;
        }

        public function populate(int $field_id){
            $db_conn = new DBConn();
            $conn = $db_conn -> get_connection();
            $sql = "SELECT * FROM feilds WHERE idfields = ?;";
            $statement = $conn -> prepare($sql);
            if($statement === false){
                die("Error preparing statement: " . $conn->error);
            }

            $statement -> bind_param("i", $field_id);
            $statement -> execute();
            $result = $statement -> get_result();
            if($row = $result -> fetch_assoc()){
                $this -> id = $field_id;
                $this -> field = $row['field'];
            }
            $statement -> close();
            $result -> free_result();
            $conn -> close();
        }

        public static function selectField(): array{
            $table_array = [];
            $sqlSelect = "SELECT * FROM feilds;";
            $db_conn = new DBConn();
            $conn = $db_conn -> get_connection();
            $statement = $conn->prepare($sqlSelect);
            $statement->execute();
            $result = $statement->get_result();
            while($row = $result -> fetch_assoc()){
                $career = new Field();
                $career -> populate($row['idfields']);
                array_push($table_array, $career);
            }
            $result -> free_result();
            $statement->close();
            $conn -> close();
            return $table_array;
        }
        public function getAllFieldsById(int $id, string $role) :array { //This function takes in a user id and role (mentor or student) and returns an array of all their fields. If the role is not mentor or student, it returns an empty array.
        $db_conn = new DBConn();
        $conn = $db_conn -> get_connection();
        $fields = [];
        if($role === 'mentor'){
            $sql = "SELECT mf_field AS field_id FROM mentor_field WHERE mf_mentor = ?;";
        }else if($role === 'student'){
            $sql = "SELECT sf_field AS field_id FROM student_fields WHERE sf_student = ?;";
        }else{
            $conn->close();
            return [];
        }
        $statement = $conn -> prepare($sql);
        if($statement === false){
            $conn->close();
            return [];
        }
        $statement -> bind_param("i", $id);
        if (!$statement->execute()) {
            $statement->close();
            $conn->close();
            return [];
        }
        $result = $statement -> get_result();
        while($row = $result -> fetch_assoc()){
            array_push($fields, (int) $row['field_id']);
        }
        $statement -> close();
        $result -> free_result();
        $conn -> close();
        return $fields;

    }
    }
    
    
    
?>  