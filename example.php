<?php
$passwordHash = password_hash("ilikedrones", PASSWORD_DEFAULT);
echo $passwordHash;
?>MAKE SURE THAT SIGN UP IS STORING THE USER ID IN THE SUPER GLOBAL VARIABLE $_SESSION
