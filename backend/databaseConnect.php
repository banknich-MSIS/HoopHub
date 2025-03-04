<?php
$hostname = "db.luddy.indiana.edu";
$username = "i494f24_team44";
$password = "snack0817burds";
$dbname = "i494f24_team44";

$con = new mysqli($hostname, $username, $password, $dbname);
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}
//test