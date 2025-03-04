<?php
session_start();
header("Content-Type: application/json");
include 'backend/databaseConnect.php'; // Database connection

$email = $_POST["email"] ?? "";
$password = $_POST["password"] ?? "";

// Prepare and execute the SQL query
$stmt = $conn->prepare("SELECT userID, userPassword, userTypeID FROM User WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if (password_verify($password, $row["userPassword"])) {
        $_SESSION["userID"] = $row["userID"];
        $_SESSION["userTypeID"] = $row["userTypeID"];
        echo json_encode(["success" => true, "message" => "Login successful!"]);
    } else {
        echo json_encode(["success" => false, "message" => "Invalid password."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "No user found with that email."]);
}
