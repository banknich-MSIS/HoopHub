<?php
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Include the Google API client library
require_once 'vendor/autoload.php';

// Create a Google client instance
$client = new Google_Client();
$client->setClientId('59582422321-nlhsjstn1eec24m76ktkj80voac1slis.apps.googleusercontent.com');  
$client->setClientSecret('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');  
$client->setRedirectUri('https://cgi.luddy.indiana.edu/~team44/callback.php');
$client->addScope("email");

// Check if 'code' is present in the URL
if (!isset($_GET['code'])) {
    die("Error: No authorization code received.");
}

$code = $_GET['code'];

try {
    // Exchange authorization code for access token
    $token = $client->fetchAccessTokenWithAuthCode($code);

    // Check if an error occurred
    if (isset($token['error'])) {
        die("Error fetching access token: " . $token['error_description']);
    }

    // Store the access token in the session
    $_SESSION['access_token'] = $token;

    // Set the access token
    $client->setAccessToken($token);

    // Get user profile info
    $oauth = new Google_Service_Oauth2($client);
    $userInfo = $oauth->userinfo->get();

    // Store user info in session
    $_SESSION['user_info'] = [
        'id' => $userInfo->id,
        'email' => $userInfo->email,
        'name' => $userInfo->name
    ];

    // Debugging output (Remove in production)
    echo "User ID: " . htmlspecialchars($userInfo->id) . "<br>";
    echo "User Email: " . htmlspecialchars($userInfo->email) . "<br>";
    echo "User Name: " . htmlspecialchars($userInfo->name) . "<br>";

    // Redirect to dashboard or home page
    header("Location: dashboard.php");
    exit();

} catch (Exception $e) {
    die("Exception: " . $e->getMessage());
}
?>
