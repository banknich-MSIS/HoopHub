<?php
ob_start(); // Ensure no output before headers
session_start();
echo getcwd(); // This will print the current working directory to help debug the path issue

header("Content-Type: application/json");

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include __DIR__ . '/databaseConnect.php';


if (!$con) {
    die(json_encode(["success" => false, "message" => "Database connection failed: " . mysqli_connect_error()]));
}

$email = $_POST["email"] ?? "";
$password = $_POST["password"] ?? "";

if (empty($email) || empty($password)) {
    die(json_encode(["success" => false, "message" => "Email and password are required."]));
}

// Prepare and execute the SQL query
$stmt = $con->prepare("SELECT userID, userPassword, userTypeID FROM User WHERE email = ?");
if (!$stmt) {
    die(json_encode(["success" => false, "message" => "SQL prepare failed: " . $con->error]));
}

$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $hashedPassword = $row["userPassword"];
    if (password_verify($password, $hashedPassword)) {
        $_SESSION["userID"] = $row["userID"];
        $_SESSION["userTypeID"] = $row["userTypeID"];
        echo json_encode(["success" => true, "message" => "Login successful!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Invalid password."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "No user found with that email."]);
}

ob_end_flush(); // Ensure output buffer is flushed
