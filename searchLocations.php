<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

$query = isset($_GET['query']) ? trim($_GET['query']) : '';

// Search for locations based on street, city, state, or ZIP
$sql = "
    SELECT a.street, a.city, a.state, a.zip
    FROM Address a
    JOIN Location l ON a.addressID = l.addressID
    WHERE a.street LIKE ? OR a.city LIKE ? OR a.state LIKE ? OR a.zip LIKE ?
    LIMIT 10
";

$stmt = mysqli_prepare($con, $sql);
$searchPattern = "%" . $query . "%";
mysqli_stmt_bind_param($stmt, "ssss", $searchPattern, $searchPattern, $searchPattern, $searchPattern);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$locations = [];
while ($row = mysqli_fetch_assoc($result)) {
    $locations[] = $row;
}

mysqli_close($con);

header('Content-Type: application/json');
echo json_encode($locations);
