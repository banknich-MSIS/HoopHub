<?php
session_start();
include 'databaseConnect.php'; // Database connection

$error = ""; // Store error messages
$success = false; // Indicate success

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    // Get form data
    $firstName = $_POST['firstName'] ?? '';
    $middleInitial = $_POST['middleInitial'] ?? '';
    $lastName = $_POST['lastName'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $phoneNumber = $_POST['phoneNumber'] ?? '';
    $dateOfBirth = $_POST['dateOfBirth'] ?? '';
    $userBio = $_POST['userBio'] ?? '';

    // Validate input
    if (empty($firstName) || empty($lastName) || empty($email) || empty($password) || empty($phoneNumber) || empty($dateOfBirth)) {
        $error = "All fields are required except bio.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Hash the password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert user into the database
        $sql = "INSERT INTO User (firstName, middleInitial, lastName, email, password, phoneNumber, dateOfBirth, userBio) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            $error = "Database error: " . $conn->error;
        } else {
            $stmt->bind_param("ssssssss", $firstName, $middleInitial, $lastName, $email, $hashedPassword, $phoneNumber, $dateOfBirth, $userBio);

            if ($stmt->execute()) {
                // Signup successful
                $success = true;

                // Set session variables
                $_SESSION['user'] = [
                    'email' => $email, // Store email in session
                    'userID' => $stmt->insert_id // Store the newly created user ID
                ];
            } else {
                // Signup failed
                $error = "Error: Could not complete registration. " . $stmt->error;
            }

            $stmt->close();
        }
    }
}

// Return JSON response
header('Content-Type: application/json'); // Ensure the response is JSON
echo json_encode([
    'success' => $success,
    'error' => $error,
    'redirect' => $success ? 'home.php' : null // Only include redirect URL on success
]);
exit();
