<?php

$host = "localhost";
$dbname = "tlm_chat";
$username = "root";
$password = "root";
$port = "3307";

try{
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;port=$port",$username,$password);
    //echo "Database is connected";
}
catch(PDOException $e){
    dir("Database Error:".$e->getMessage());
}

?>