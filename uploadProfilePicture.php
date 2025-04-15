<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);
header("Content-Type: application/json");

// Check if user is logged in
if (!isset($_SESSION['user']['userID'])) {
    echo json_encode(["success" => false, "message" => "You must be logged in to update your profile picture."]);
    exit;
}

$userID = $_SESSION['user']['userID'];

// Database connection
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}

// Define the upload directory (relative to the web root)
$uploadDir = 'Images/ProfilePics/';

// Ensure the upload directory exists
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        echo json_encode(["success" => false, "message" => "Failed to create upload directory."]);
        exit;
    }
}

// Check if a file was uploaded
if (isset($_FILES['profilePhoto']) && $_FILES['profilePhoto']['error'] === UPLOAD_ERR_OK) {
    // Generate a unique filename
    $fileName = uniqid() . '_' . basename($_FILES['profilePhoto']['name']);
    $uploadFile = $uploadDir . $fileName;

    // Validate image file
    $check = getimagesize($_FILES['profilePhoto']['tmp_name']);
    if ($check === false) {
        echo json_encode(["success" => false, "message" => "File is not an image."]);
        exit;
    }

    // Move the uploaded file to the desired directory
    if (move_uploaded_file($_FILES['profilePhoto']['tmp_name'], $uploadFile)) {
        // Update the database with the new file path (relative path)
        $relativePath = $uploadDir . $fileName;
        $stmt = $con->prepare("UPDATE User SET profilePicture = ? WHERE userID = ?");
        $stmt->bind_param("si", $relativePath, $userID);

        if ($stmt->execute()) {
            // Update session data
            $_SESSION['user']['profilePicture'] = $relativePath;

            echo json_encode([
                "success" => true,
                "message" => "Profile picture updated successfully.",
                "filePath" => $relativePath
            ]);
        } else {
            echo json_encode(["success" => false, "message" => "Error updating database: " . $stmt->error]);
        }
        $stmt->close();
    } else {
        echo json_encode(["success" => false, "message" => "Error moving uploaded file. Check directory permissions."]);
    }
} else {
    $errorMsg = "No file uploaded or there was an error during upload.";
    if (isset($_FILES['profilePhoto'])) {
        $errorMsg .= " Error code: " . $_FILES['profilePhoto']['error'];
    }
    echo json_encode(["success" => false, "message" => $errorMsg]);
}

mysqli_close($con);
