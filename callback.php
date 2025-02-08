<?php
session_start();
// Include the Google API client library
require_once 'vendor/autoload.php';

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);


// Create a Google client instance
$client = new Google_Client();
$client->setClientId('59582422321-nlhsjstn1eec24m76ktkj80voac1slis.apps.googleusercontent.com');  // Replace with your Google Client ID
$client->setClientSecret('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');  // Replace with your Google Client Secret
$client->setRedirectUri('https://cgi.luddy.indiana.edu/~team44/callback.php');  // Replace with your redirect URI

// Get the authorization code from the URL parameter
$code = $_GET['code'];

// Exchange authorization code for access token
if (isset($code)) {
    // Authenticate the user and get the access token
    $token = $client->fetchAccessTokenWithAuthCode($code);

    // Store the access token in the session
    $_SESSION['access_token'] = $token;

    // Set the access token
    $client->setAccessToken($token);

    // Get the user's profile information
    $oauth = new Google_Service_Oauth2($client);
    $userInfo = $oauth->userinfo->get();

    // You can access user info like this:
    echo 'User ID: ' . $userInfo->id . '<br>';
    echo 'User Email: ' . $userInfo->email . '<br>';
    echo 'User Name: ' . $userInfo->name . '<br>';

    // Store user info in your session or database here
    $_SESSION['user_info'] = $userInfo;
} else {
    echo "Error: No code received!";
}
?>
