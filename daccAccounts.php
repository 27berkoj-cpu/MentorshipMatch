<?php
//Berko mentor 
$example="dronesfly2994";
$passwordHash = password_hash($example, PASSWORD_DEFAULT); // hash and store the password in the database along with all the other variables
echo $passwordHash;


?>