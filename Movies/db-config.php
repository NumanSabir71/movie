<?php

$server_name = "localhost";
$db_name = "movies";
$username = "root";
$password = "";

try{
    $pdo = new PDO("mysql:server=$server_name;dbname=$db_name", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
   // echo "Connected Successfully";
}
catch (PDOException $e) {
    die("Connection Failed: " . $e->getMessage());
}