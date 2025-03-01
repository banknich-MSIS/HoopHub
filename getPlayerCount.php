<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

if (isset($_GET['courtID'])) {
    $courtID = $_GET['courtID'];

    // Query to get the number of players in the court
    $countQuery = "SELECT COUNT(*) as playerCount FROM courtCheckins WHERE courtID = ?";
    $stmt = $con->prepare($countQuery);
    $stmt->bind_param("i", $courtID);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();

    echo json_encode($data);  // Return the count as a JSON object
}

mysqli_close($con);
