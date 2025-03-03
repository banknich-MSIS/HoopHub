<?php
session_start();
include 'databaseConnect.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    // Process form data (same as your existing code)
    // ...

    if ($stmt->execute()) {
        $_SESSION['user'] = $email;
        echo json_encode(["success" => true, "redirect" => "home.php"]);
        exit();
    } else {
        $error = "Error: Could not complete registration.";
    }
}

echo json_encode(["success" => false, "error" => $error]);
$conn->close();
