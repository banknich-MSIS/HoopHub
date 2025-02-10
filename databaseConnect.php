<?php
$hostname = "db.luddy.indiana.edu";
$username = "i494f24_team44";
$password = "snack0817burds";
$dbname = "i494f24_team44";

$conn = mysqli_connect($hostname, $username, $password, $dbname);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>
