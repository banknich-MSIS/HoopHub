<?php
session_start();
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");

if (!$con) {
    die("Connection failed: " . mysqli_connect_error());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $courtID = $_POST['courtID'];
    $userID = $_SESSION['userID'];  // Assuming user session stores ID
    $rating = $_POST['rating'];
    $review = mysqli_real_escape_string($con, $_POST['review']);

    $sql = "INSERT INTO Reviews (courtID, userID, rating, review) VALUES ('$courtID', '$userID', '$rating', '$review')";
    
    if (mysqli_query($con, $sql)) {
        header("Location: courtDetails.php?courtID=$courtID"); // Redirect back
        exit();
    } else {
        echo "Error: " . mysqli_error($con);
    }
}

mysqli_close($con);
?>
