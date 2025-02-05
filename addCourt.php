<?php
// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect user input
    $courtName = mysqli_real_escape_string($con, $_POST['courtName']);
    $street = !empty($_POST['street']) ? mysqli_real_escape_string($con, $_POST['street']) : NULL;
    $city = mysqli_real_escape_string($con, $_POST['city']);
    $state = !empty($_POST['state']) ? mysqli_real_escape_string($con, $_POST['state']) : NULL;
    $zip = !empty($_POST['zip']) ? mysqli_real_escape_string($con, $_POST['zip']) : NULL;
    $indoor = isset($_POST['indoor']) ? 1 : 0;
    $numHoops = isset($_POST['numHoops']) ? intval($_POST['numHoops']) : NULL;
    
    // Insert into Address table
    $query = "INSERT INTO Address (street, city, state, zip) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "sssss", $street, $city, $state, $zip);
    mysqli_stmt_execute($stmt);
    $addressID = mysqli_insert_id($con); // Get the inserted address ID
    mysqli_stmt_close($stmt);
    
    // Insert into Location table
    $query = "INSERT INTO Location (addressID) VALUES (?)";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "i", $addressID);
    mysqli_stmt_execute($stmt);
    $locationID = mysqli_insert_id($con); // Get the inserted location ID
    mysqli_stmt_close($stmt);
    
    // Insert into Court table
    $query = "INSERT INTO Court (courtName, locationID, indoor, numHoops) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $query);
    mysqli_stmt_bind_param($stmt, "siii", $courtName, $locationID, $indoor, $numHoops);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    
    echo "Court successfully added!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Court</title>
    <link href="styles.css" rel="stylesheet">
</head>
<body>
<!-- header contains navbar with website links -->
<header id="main-header">
<nav>
        <ul>
        <li><a href="home.php"><img src="Images\HoopHubLogo.PNG" alt="Logo" 
        style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;"></li></a>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="community.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
            <!-- Updated login link to trigger Google Sign-In popup -->
            <li style="float: right;"><a href="#" onclick="gapi.auth2.getAuthInstance().signIn();">Login</a></li>
        </ul>
    </nav>
</header>

<body>

    <h2>Add a Basketball Court</h2>
        <div class="search-wrapper">
        <form method="post" action="AddCourt.php">
            Court Name: <input type="text" name="courtName" required><br>
            Street Address: <input type="text" name="street"><br>
            City: <input type="text" name="city" required><br>
            State: <input type="text" name="state"><br>
            ZIP Code: <input type="text" name="zip"><br>
            Indoor Court?: <input type="checkbox" name="indoor"><br>
            Number of Hoops: <input type="number" name="numHoops" min="1"><br>
            <input type="submit" value="Add Court">
        </form>
        </div>
<footer>
    <p>© 2024 Hoop Hub</p>
</footer>

</body>
</html>
