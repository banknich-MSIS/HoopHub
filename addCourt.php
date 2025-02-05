<?php
// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect Address fields (note: city is required)
    $street = !empty($_POST['street']) ? mysqli_real_escape_string($con, $_POST['street']) : NULL;
    $city   = mysqli_real_escape_string($con, $_POST['city']);
    $state  = !empty($_POST['state']) ? mysqli_real_escape_string($con, $_POST['state']) : NULL;
    $zip    = !empty($_POST['zip']) ? mysqli_real_escape_string($con, $_POST['zip']) : NULL;

    // Collect Court fields
    $courtName         = mysqli_real_escape_string($con, $_POST['courtName']);
    $surfaceType       = mysqli_real_escape_string($con, $_POST['surfaceType']);       // Allowed: 'wooden', 'blacktop', 'other'
    $indoorOutdoor     = mysqli_real_escape_string($con, $_POST['indoorOutdoor']);     // Allowed: 'indoor', 'outdoor'
    $rimSize           = mysqli_real_escape_string($con, $_POST['rimSize']);           // Allowed: 'standard', 'non-standard'
    $courtSize         = mysqli_real_escape_string($con, $_POST['courtSize']);         // Allowed: 'full', 'half', 'other'
    $lightingAvailable = mysqli_real_escape_string($con, $_POST['lightingAvailable']); // Allowed: 'none', 'some', 'full'
    $courtCondition    = mysqli_real_escape_string($con, $_POST['courtCondition']);    // Free text (e.g., Good, Fair, Poor)

    // --- Insert into Address table ---
    // addressType will default to 'Court' per the table definition.
    $addressQuery = "INSERT INTO Address (street, city, state, zip) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $addressQuery);
    if (!$stmt) {
        die("Prepare failed (Address): " . mysqli_error($con));
    }
    mysqli_stmt_bind_param($stmt, "ssss", $street, $city, $state, $zip);
    mysqli_stmt_execute($stmt);
    $addressID = mysqli_insert_id($con); // Retrieve the auto-generated addressID
    mysqli_stmt_close($stmt);

    // --- Insert into Court table ---
    $courtQuery = "INSERT INTO Court (name, addressID, surfaceType, indoorOutdoor, rimSize, courtSize, lightingAvailable, courtCondition) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($con, $courtQuery);
    if (!$stmt) {
        die("Prepare failed (Court): " . mysqli_error($con));
    }
    // The binding order is: string, integer, then strings for the ENUM values and condition.
    mysqli_stmt_bind_param($stmt, "sissssss", $courtName, $addressID, $surfaceType, $indoorOutdoor, $rimSize, $courtSize, $lightingAvailable, $courtCondition);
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

<!-- Header with navbar -->
<header id="main-header">
    <nav>
        <ul>
            <li>
                <a href="home.php">
                    <img src="Images/HoopHubLogo.PNG" alt="Logo" style="width: 50px; height: auto; position: absolute; top: 15px; left: 15px;">
                </a>
            </li>
            <li><a href="courtSearch.php">Find Courts</a></li>
            <li><a href="community.php">Community</a></li>
            <li><a href="userSearch.php">User Search</a></li>
            <li><a href="aboutUs.php">About Us</a></li>
            <li style="float: right;"><a href="#" onclick="gapi.auth2.getAuthInstance().signIn();">Login</a></li>
        </ul>
    </nav>
</header>

<!-- Main content area: Form for adding a court -->
<main>
    <section class="form-section">
        <h2>Add a Basketball Court</h2>
        <div class="form-wrapper">
            <!-- Ensure the action matches your file name exactly (e.g., addCourt.php) -->
            <form method="post" action="addCourt.php">
                <!-- Address Fields -->
                <div class="form-field">
                    <label for="street">Street Address:</label>
                    <input type="text" name="street" id="street">
                </div>
                <div class="form-field">
                    <label for="city">City: <span style="color:red">*</span></label>
                    <input type="text" name="city" id="city" required>
                </div>
                <div class="form-field">
                    <label for="state">State:</label>
                    <input type="text" name="state" id="state">
                </div>
                <div class="form-field">
                    <label for="zip">ZIP Code:</label>
                    <input type="text" name="zip" id="zip">
                </div>
                
                <!-- Court Fields -->
                <div class="form-field">
                    <label for="courtName">Court Name: <span style="color:red">*</span></label>
                    <input type="text" name="courtName" id="courtName" required>
                </div>
                <div class="form-field">
                    <label for="surfaceType">Surface Type:</label>
                    <select name="surfaceType" id="surfaceType" required>
                        <option value="wooden">Wooden</option>
                        <option value="blacktop">Blacktop</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="indoorOutdoor">Indoor/Outdoor:</label>
                    <select name="indoorOutdoor" id="indoorOutdoor" required>
                        <option value="indoor">Indoor</option>
                        <option value="outdoor">Outdoor</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="rimSize">Rim Size:</label>
                    <select name="rimSize" id="rimSize" required>
                        <option value="standard">Standard</option>
                        <option value="non-standard">Non-standard</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="courtSize">Court Size:</label>
                    <select name="courtSize" id="courtSize" required>
                        <option value="full">Full</option>
                        <option value="half">Half</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="lightingAvailable">Lighting Available:</label>
                    <select name="lightingAvailable" id="lightingAvailable" required>
                        <option value="none">None</option>
                        <option value="some">Some</option>
                        <option value="full">Full</option>
                    </select>
                </div>
                <div class="form-field">
                    <label for="courtCondition">Court Condition:</label>
                    <input type="text" name="courtCondition" id="courtCondition" placeholder="e.g., Good, Fair, Poor">
                </div>
                
                <div class="form-field">
                    <input type="submit" value="Add Court" class="cta-button">
                </div>
            </form>
        </div>
    </section>
</main>

<!-- Footer -->
<footer>
    <p>© 2024 Hoop Hub</p>
</footer>

</body>
</html>
