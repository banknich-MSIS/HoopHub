<?php
session_start();

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if the user is logged in
if (!isset($_SESSION['user']['userID'])) {
    die(json_encode([
        "success" => false,
        "message" => "You must be logged in to update your profile.",
        "debug" => "No userID in session"
    ]));
}

$loggedInUserID = $_SESSION['user']['userID'];

// Connect to the database
$con = mysqli_connect("db.luddy.indiana.edu", "i494f24_team44", "snack0817burds", "i494f24_team44");
if (!$con) {
    die(json_encode([
        "success" => false,
        "message" => "Database connection failed.",
        "error" => mysqli_connect_error()
    ]));
}

// Initialize response array
$response = ["success" => false, "message" => "No action taken"];

try {
    // Determine which form was submitted
    $formType = $_POST['formType'] ?? 'profile';

    switch ($formType) {
        case 'profile':
            // Handle profile information update
            $userName = mysqli_real_escape_string($con, $_POST['userName'] ?? '');
            $firstName = mysqli_real_escape_string($con, $_POST['firstName'] ?? '');
            $lastName = mysqli_real_escape_string($con, $_POST['lastName'] ?? '');
            $email = mysqli_real_escape_string($con, $_POST['email'] ?? '');
            $phoneNumber = mysqli_real_escape_string($con, $_POST['phoneNumber'] ?? '');
            $userBio = mysqli_real_escape_string($con, $_POST['userBio'] ?? '');

            // Handle file upload if present
            $profilePicture = $_SESSION['user']['profilePicture'] ?? ''; // Keep current if no new upload

            if (!empty($_FILES['profilePictureUpload']['name'])) {
                $uploadDir = "uploads/profile_pics/";
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $fileName = uniqid() . '_' . basename($_FILES["profilePictureUpload"]["name"]);
                $targetFile = $uploadDir . $fileName;

                // Validate image file
                $check = getimagesize($_FILES["profilePictureUpload"]["tmp_name"]);
                if ($check !== false) {
                    if (move_uploaded_file($_FILES["profilePictureUpload"]["tmp_name"], $targetFile)) {
                        $profilePicture = $targetFile;
                    } else {
                        throw new Exception("Failed to upload profile picture");
                    }
                } else {
                    throw new Exception("File is not an image");
                }
            }

            $sql = "UPDATE User 
                    SET userName = ?, firstName = ?, lastName = ?, email = ?, 
                        phoneNumber = ?, userBio = ?, profilePicture = ?
                    WHERE userID = ?";
            $stmt = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param(
                $stmt,
                "sssssssi",
                $userName,
                $firstName,
                $lastName,
                $email,
                $phoneNumber,
                $userBio,
                $profilePicture,
                $loggedInUserID
            );

            if (mysqli_stmt_execute($stmt)) {
                // Update session data
                $_SESSION['user']['userName'] = $userName;
                $_SESSION['user']['firstName'] = $firstName;
                $_SESSION['user']['lastName'] = $lastName;
                $_SESSION['user']['email'] = $email;
                $_SESSION['user']['phoneNumber'] = $phoneNumber;
                $_SESSION['user']['userBio'] = $userBio;
                $_SESSION['user']['profilePicture'] = $profilePicture;

                $response = [
                    "success" => true,
                    "message" => "Profile updated successfully",
                    "newPicture" => $profilePicture
                ];
            } else {
                throw new Exception("Database update failed: " . mysqli_error($con));
            }
            break;

        case 'password':
            // Handle password change
            $currentPassword = $_POST['currentPassword'] ?? '';
            $newPassword = $_POST['newPassword'] ?? '';
            $confirmPassword = $_POST['confirmPassword'] ?? '';

            // Validate passwords
            if ($newPassword !== $confirmPassword) {
                throw new Exception("New passwords don't match");
            }

            // Verify current password
            $sql = "SELECT password FROM User WHERE userID = ?";
            $stmt = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($stmt, "i", $loggedInUserID);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);

            if (!password_verify($currentPassword, $user['password'])) {
                throw new Exception("Current password is incorrect");
            }

            // Update password
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            $sql = "UPDATE User SET password = ? WHERE userID = ?";
            $stmt = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($stmt, "si", $hashedPassword, $loggedInUserID);

            if (mysqli_stmt_execute($stmt)) {
                $response = [
                    "success" => true,
                    "message" => "Password changed successfully"
                ];
            } else {
                throw new Exception("Failed to update password");
            }
            break;

        case 'account':
            // Handle account settings (language, theme, etc.)
            $language = mysqli_real_escape_string($con, $_POST['language'] ?? 'en');
            $theme = mysqli_real_escape_string($con, $_POST['theme'] ?? 'light');

            $sql = "UPDATE UserSettings 
                    SET language = ?, theme = ?
                    WHERE userID = ?";
            $stmt = mysqli_prepare($con, $sql);
            mysqli_stmt_bind_param($stmt, "ssi", $language, $theme, $loggedInUserID);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['user_settings']['language'] = $language;
                $_SESSION['user_settings']['theme'] = $theme;

                $response = [
                    "success" => true,
                    "message" => "Account settings updated"
                ];
            } else {
                throw new Exception("Failed to update account settings");
            }
            break;

        default:
            throw new Exception("Invalid form type");
    }
} catch (Exception $e) {
    $response = [
        "success" => false,
        "message" => $e->getMessage(),
        "error" => $e->getCode()
    ];
}

// Close connection
mysqli_close($con);

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
