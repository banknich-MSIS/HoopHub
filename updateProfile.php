<?php
session_start();

// Enable full error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');

// Validate user session
if (!isset($_SESSION['user']['userID'])) {
    http_response_code(401);
    die(json_encode([
        "success" => false,
        "message" => "You must be logged in to update your profile",
        "code" => "UNAUTHORIZED"
    ]));
}

$userID = $_SESSION['user']['userID'];

// Database configuration
define('DB_HOST', 'db.luddy.indiana.edu');
define('DB_USER', 'i494f24_team44');
define('DB_PASS', 'snack0817burds');
define('DB_NAME', 'i494f24_team44');

// Establish database connection
$con = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$con) {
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
        "newPicture" => null,
        "email" => $_SESSION['user']['email'] ?? null
    ]
];

try {
    // Start transaction
    mysqli_begin_transaction($con);

    // Validate required fields
    $requiredFields = [
        'email' => [
            'value' => $_POST['email'] ?? null,
            'error' => 'Valid email address is required'
        ],
        'userName' => [
            'value' => $_POST['userName'] ?? null,
            'error' => 'Username is required'
        ],
        'firstName' => [
            'value' => $_POST['firstName'] ?? null,
            'error' => 'First name is required'
        ]
    ];

    foreach ($requiredFields as $field => $data) {
        if (empty($data['value'])) {
            throw new Exception($data['error'], 400);
        }

        // Special validation for email
        if ($field === 'email' && !filter_var($data['value'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Please enter a valid email address", 400);
        }
    }

    // Check for email uniqueness
    $email = mysqli_real_escape_string($con, $requiredFields['email']['value']);
    $checkStmt = mysqli_prepare(
        $con,
        "SELECT userID FROM User WHERE email = ? AND userID != ?"
    );
    mysqli_stmt_bind_param($checkStmt, "si", $email, $userID);
    mysqli_stmt_execute($checkStmt);
    mysqli_stmt_store_result($checkStmt);

    if (mysqli_stmt_num_rows($checkStmt) > 0) {
        throw new Exception("This email is already registered to another account", 409);
    }
    mysqli_stmt_close($checkStmt);

    // Process profile updates
    $updates = [];
    $bindParams = [];
    $bindTypes = "";

    // Add required fields to update
    foreach ($requiredFields as $field => $data) {
        $updates[] = "$field = ?";
        $bindParams[] = $data['value'];
        $bindTypes .= "s";
        $response['data']['updatedFields'][] = $field;
    }

    // Add optional fields
    $optionalFields = [
        'lastName' => $_POST['lastName'] ?? null,
        'userBio' => $_POST['userBio'] ?? null
    ];

    foreach ($optionalFields as $field => $value) {
        if ($value !== null) {
            $updates[] = "$field = ?";
            $bindParams[] = $value;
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
                throw new Exception("Could not create upload directory", 500);
            }
        }

        // Validate file
        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($fileInfo, $_FILES['profilePicture']['tmp_name']);
        finfo_close($fileInfo);

        if (!array_key_exists($mimeType, $uploadConfig['allowedTypes'])) {
            throw new Exception("Invalid file type. Only JPG, PNG, GIF, and WebP are allowed", 415);
        }

        if ($_FILES['profilePicture']['size'] > $uploadConfig['maxSize']) {
            throw new Exception("File size exceeds 2MB limit", 413);
        }

        // Generate unique filename
        $extension = $uploadConfig['allowedTypes'][$mimeType];
        $newFilename = "user_{$userID}_" . time() . ".{$extension}";
        $targetPath = $uploadConfig['directory'] . $newFilename;

        // Move uploaded file
        if (!move_uploaded_file($_FILES['profilePicture']['tmp_name'], $targetPath)) {
            throw new Exception("Failed to save uploaded file", 500);
        }

        // Add to update query
        $updates[] = "profilePicture = ?";
        $bindParams[] = $targetPath;
        $bindTypes .= "s";
        $response['data']['updatedFields'][] = 'profilePicture';
        $response['data']['newPicture'] = $targetPath;
    }

    // Build and execute update query
    $query = "UPDATE User SET " . implode(", ", $updates) . " WHERE userID = ?";
    $bindParams[] = $userID;
    $bindTypes .= "i";

    $stmt = mysqli_prepare($con, $query);
    if (!$stmt) {
        throw new Exception("Database preparation failed", 500);
    }

    mysqli_stmt_bind_param($stmt, $bindTypes, ...$bindParams);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Database execution failed: " . mysqli_stmt_error($stmt), 500);
    }

    // Update session data
    foreach ($requiredFields as $field => $data) {
        $_SESSION['user'][$field] = $data['value'];
    }

    foreach ($optionalFields as $field => $value) {
        if ($value !== null) {
            $_SESSION['user'][$field] = $value;
        }
    }

    if (!empty($response['data']['newPicture'])) {
        $_SESSION['user']['profilePicture'] = $response['data']['newPicture'];
    }

    // Commit transaction
    mysqli_commit($con);

    $response['success'] = true;
    $response['message'] = "Profile updated successfully";
    $response['data']['email'] = $email;
} catch (Exception $e) {
    // Rollback transaction on error
    if (isset($con)) {
        mysqli_rollback($con);
    }

    // Clean up failed file upload if it exists
    if (isset($targetPath) && file_exists($targetPath)) {
        @unlink($targetPath);
    }

    http_response_code($e->getCode() >= 400 ? $e->getCode() : 500);
    $response = [
        "success" => false,
        "message" => $e->getMessage(),
        "code" => $e->getCode(),
        "errorDetails" => $e->getCode() >= 500 ? null : [
            "field" => str_replace(' ', '', lcfirst(ucwords(str_replace('_', ' ', $e->getMessage()))))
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
