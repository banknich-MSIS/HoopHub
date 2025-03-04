<?php
$hostname = "db.luddy.indiana.edu";
$username = "i494f24_team44";
$password = "snack0817burds";
$dbname = "i494f24_team44";

$conn = new mysqli($hostname, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
