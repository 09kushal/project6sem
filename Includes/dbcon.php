<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$port = 3306; // change to 5222 only if your MySQL is configured that way

$dbs = ['sas_6', 'sas_seven', 'sas_eight', 'sas_other'];

$conn = [];
foreach ($dbs as $db) {
    $conn[$db] = new mysqli($host, $user, $pass, $db, $port);
    if ($conn[$db]->connect_error) {
        die("Connection failed to $db: " . $conn[$db]->connect_error);
    }
}
?>
