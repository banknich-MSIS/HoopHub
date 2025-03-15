<?php
session_start();

// Check if the user is logged in if not terminates.
if (!isset($_SESSION['user']['userID'])) {
    // Return a JSON response instead of redirecting
    header('Content-Type: application/json');
    echo json_encode(["success" => false, "message" => "You must be logged in to submit a court addition."]);
    exit();
}

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die("Couldn't connect to database: " . mysqli_connect_error());
}

$errors = array();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect Address fields (all are required here)
    $street = mysqli_real_escape_string($con, $_POST['street']);
    $city   = mysqli_real_escape_string($con, $_POST['city']);
    $state  = mysqli_real_escape_string($con, $_POST['state']);
    $zip    = mysqli_real_escape_string($con, $_POST['zip']);

    // Validate Address fields
    if (!preg_match('/^[A-Za-z0-9\s\.\-#]+$/', $street)) {
        $errors[] = "Please enter a valid street address.";
    }
    if (!preg_match('/^[A-Za-z\s]+$/', $city)) {
        $errors[] = "City must contain only letters and spaces.";
    }
    if (!preg_match('/^[A-Za-z\s]+$/', $state)) {
        $errors[] = "State must contain only letters and spaces.";
    }
    if (!preg_match('/^\d{5}(-\d{4})?$/', $zip)) {
        $errors[] = "ZIP code must be 5 digits or 5+4 digits (e.g., 12345 or 12345-6789).";
    }

    // Collect Court fields
    $courtName         = mysqli_real_escape_string($con, $_POST['courtName']);
    $surfaceType       = mysqli_real_escape_string($con, $_POST['surfaceType']);       // Allowed: 'wooden', 'blacktop', 'other'
    $indoorOutdoor     = mysqli_real_escape_string($con, $_POST['indoorOutdoor']);     // Allowed: 'indoor', 'outdoor'
    $courtSize         = mysqli_real_escape_string($con, $_POST['courtSize']);         // Allowed: 'full', 'half', 'other'
    $lightingAvailable = mysqli_real_escape_string($con, $_POST['lightingAvailable']); // Allowed: 'none', 'some', 'full'
    $courtCondition    = mysqli_real_escape_string($con, $_POST['courtCondition']);    // Expected: Good, Fair, or Poor
    $courtCount        = mysqli_real_escape_string($con, $_POST['court-count']);       // Number of courts (e.g., 1, 1.5, 2, etc.)

    // Validate Court fields
    if (empty($courtName)) {
        $errors[] = "Court name is required.";
    }
    $allowedSurfaceTypes = ['wooden', 'blacktop', 'other'];
    if (!in_array($surfaceType, $allowedSurfaceTypes)) {
        $errors[] = "Invalid surface type.";
    }
    $allowedIndoorOutdoor = ['indoor', 'outdoor'];
    if (!in_array($indoorOutdoor, $allowedIndoorOutdoor)) {
        $errors[] = "Invalid indoor/outdoor value.";
    }
    $allowedCourtSizes = ['full', 'half', 'other'];
    if (!in_array($courtSize, $allowedCourtSizes)) {
        $errors[] = "Invalid court size.";
    }
    $allowedLighting = ['none', 'some', 'full'];
    if (!in_array($lightingAvailable, $allowedLighting)) {
        $errors[] = "Invalid lighting available.";
    }
    // Enforce that courtCondition must be either Good, Fair, or Poor (case-insensitive)
    if (!preg_match('/^(Good|Fair|Poor)$/i', $courtCondition)) {
        $errors[] = "Court condition must be 'Good', 'Fair', or 'Poor'.";
    }
    // Validate courtCount (must be a whole number or end with .5)
    if (!preg_match('/^\d+(\.5)?$/', $courtCount)) {
        $errors[] = "Number of courts must be a whole number or end with .5 (e.g., 1, 1.5, 2).";
    }

    // If no errors, proceed with inserting into the database.
    if (empty($errors)) {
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
        $courtQuery = "INSERT INTO Court (name, addressID, surfaceType, indoorOutdoor, courtSize, lightingAvailable, courtCondition, courtCount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($con, $courtQuery);
        if (!$stmt) {
            die("Prepare failed (Court): " . mysqli_error($con));
        }
        mysqli_stmt_bind_param($stmt, "sisssssd", $courtName, $addressID, $surfaceType, $indoorOutdoor, $courtSize, $lightingAvailable, $courtCondition, $courtCount);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        echo '<div id="success-message">Court Successfully Added!</div>';
        echo '<script>
                setTimeout(function() {
                    window.location.href = "courtSearch.php";
                }, 5000);
              </script>';
    } else {
        // Display errors if any validations failed.
        foreach ($errors as $error) {
            echo "<p style='color:red;'>$error</p>";
        }
    }
}
