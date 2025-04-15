<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

// Validate session and user authentication
if (!isset($_SESSION['user']['userID'])) {
    http_response_code(401);
    die(json_encode([
        "success" => false,
        "message" => "Authentication required",
        "code" => "AUTH_REQUIRED"
    ]));
}

$userID = $_SESSION['user']['userID'];

// Database configuration
$dbHost = "db.luddy.indiana.edu";
$dbUser = "i494f24_team44";
$dbPass = "snack0817burds";
$dbName = "i494f24_team44";

// Establish database connection
$con = mysqli_connect($dbHost, $dbUser, $dbPass, $dbName);
if (mysqli_connect_errno()) {
    http_response_code(500);
    die(json_encode([
        "success" => false,
        "message" => "Database connection failed",
        "error" => mysqli_connect_error(),
        "code" => "DB_CONNECTION_FAILED"
    ]));
}

// Initialize response structure
$response = [
    "success" => false,
    "message" => "",
    "data" => [
        "updatedFields" => [],
        "newPicture" => null
    ]
];

try {
    // Start transaction
    mysqli_begin_transaction($con);

    // Process profile updates
    $updatableFields = ['userName', 'firstName', 'lastName', 'email', 'userBio'];
    $updates = [];
    $bindParams = [];
    $bindTypes = "";

    // Build dynamic update query for text fields
    foreach ($updatableFields as $field) {
        if (isset($_POST[$field])) {
            $updates[] = "{$field} = ?";
            $bindParams[] = $_POST[$field];
            $bindTypes .= "s";
            $response['data']['updatedFields'][] = $field;
        }
    }

    // Process profile picture if uploaded
    if (!empty($_FILES['profilePicture']['tmp_name'])) {
        $uploadConfig = [
            'directory' => 'Images/ProfilePics/',
            'maxSize' => 2 * 1024 * 1024, // 2MB
            'allowedTypes' => [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp'
            ]
        ];

        // Validate upload directory
        if (!is_dir($uploadConfig['directory'])) {
            if (!mkdir($uploadConfig['directory'], 0755, true)) {
                throw new Exception("Could not create upload directory", 1001);
            }
        }

        // Validate file
        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($fileInfo, $_FILES['profilePicture']['tmp_name']);
        finfo_close($fileInfo);

        if (!array_key_exists($mimeType, $uploadConfig['allowedTypes'])) {
            throw new Exception("Invalid file type. Only JPG, PNG, GIF, and WebP are allowed", 1002);
        }

        if ($_FILES['profilePicture']['size'] > $uploadConfig['maxSize']) {
            throw new Exception("File size exceeds 2MB limit", 1003);
        }

        // Generate unique filename
        $extension = $uploadConfig['allowedTypes'][$mimeType];
        $newFilename = "user_{$userID}_" . time() . ".{$extension}";
        $targetPath = $uploadConfig['directory'] . $newFilename;

        // Move uploaded file
        if (!move_uploaded_file($_FILES['profilePicture']['tmp_name'], $targetPath)) {
            throw new Exception("Failed to save uploaded file", 1004);
        }

        // Delete old picture if it exists and isn't the default
        $oldPicture = $_SESSION['user']['profilePicture'] ?? '';
        if ($oldPicture && $oldPicture !== 'Images/Icons/profileIcon.svg' && file_exists($oldPicture)) {
            unlink($oldPicture);
        }

        // Add to update query
        $updates[] = "profilePicture = ?";
        $bindParams[] = $targetPath;
        $bindTypes .= "s";
        $response['data']['updatedFields'][] = 'profilePicture';
        $response['data']['newPicture'] = $targetPath;
    }

    // Only proceed if there are updates
    if (!empty($updates)) {
        // Prepare and execute update query
        $query = "UPDATE User SET " . implode(", ", $updates) . " WHERE userID = ?";
        $bindParams[] = $userID;
        $bindTypes .= "i";

        $stmt = mysqli_prepare($con, $query);
        if (!$stmt) {
            throw new Exception("Database preparation failed: " . mysqli_error($con), 2001);
        }

        mysqli_stmt_bind_param($stmt, $bindTypes, ...$bindParams);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Database execution failed: " . mysqli_stmt_error($stmt), 2002);
        }

        // Update session data
        foreach ($updatableFields as $field) {
            if (isset($_POST[$field])) {
                $_SESSION['user'][$field] = $_POST[$field];
            }
        }

        if (!empty($response['data']['newPicture'])) {
            $_SESSION['user']['profilePicture'] = $response['data']['newPicture'];
        }

        // Commit transaction
        mysqli_commit($con);

        $response['success'] = true;
        $response['message'] = "Profile updated successfully";
    } else {
        $response['success'] = true;
        $response['message'] = "No changes detected";
    }
} catch (Exception $e) {
    // Rollback transaction on error
    if (isset($con)) {
        mysqli_rollback($con);
    }

    // Clean up failed file upload if it exists
    if (isset($targetPath)) {
        @unlink($targetPath);
    }

    http_response_code(400);
    $response = [
        "success" => false,
        "message" => $e->getMessage(),
        "code" => $e->getCode(),
        "errorDetails" => [
            "file" => $e->getFile(),
            "line" => $e->getLine()
        ]
    ];
} finally {
    // Close database connection
    if (isset($con)) {
        mysqli_close($con);
    }
}

// Return JSON response
echo json_encode($response, JSON_PRETTY_PRINT);
