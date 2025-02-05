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

<!-- Header contains navbar with website links -->
<header id="main-header">
    <nav>
        <ul>
            <li><a href="home.php"><img src="Images/HoopHubLogo.PNG" alt="Logo" 
            style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;"></a></li>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="community.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
            <!-- Updated login link to trigger Google Sign-In popup -->
            <li style="float: right;"><a href="#" onclick="gapi.auth2.getAuthInstance().signIn();">Login</a></li>
        </ul>
    </nav>
</header>

<!-- Main content area for the form -->
<main>
    <section class="form-section">
        <h2>Add a Basketball Court</h2>
        <div class="form-wrapper">
            <form method="post" action="AddCourt.php">
                <div class="form-field">
                    <label for="courtName">Court Name:</label>
                    <input type="text" name="courtName" id="courtName" required><br>
                </div>
                <div class="form-field">
                    <label for="street">Street Address:</label>
                    <input type="text" name="street" id="street"><br>
                </div>
                <div class="form-field">
                    <label for="city">City:</label>
                    <input type="text" name="city" id="city" required><br>
                </div>
                <div class="form-field">
                    <label for="state">State:</label>
                    <input type="text" name="state" id="state"><br>
                </div>
                <div class="form-field">
                    <label for="zip">ZIP Code:</label>
                    <input type="text" name="zip" id="zip"><br>
                </div>
                <div class="form-field">
                    <label for="indoor">Indoor Court?:</label>
                    <input type="checkbox" name="indoor" id="indoor"><br>
                </div>
                <div class="form-field">
                    <label for="numHoops">Number of Hoops:</label>
                    <input type="number" name="numHoops" id="numHoops" min="1"><br>
                </div>
                <div class="form-field">
                    <input type="submit" value="Add Court" class="cta-button">
                </div>
            </form>
        </div>
    </section>
</main>

<!-- Footer section -->
<footer>
    <p>© 2024 Hoop Hub</p>
</footer>

</body>
</html>

