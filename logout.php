<?php
// Start the session (if not already started)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear all session variables
session_unset();

// Regenerate the session ID to prevent session fixation
session_regenerate_id(true);

// Destroy the session
session_destroy();

// Optional: Add a small delay to ensure the session is destroyed
sleep(1);

// Redirect to the myProfile.php page
header("Location: myProfile.php"); // Use an absolute URL for better reliability
exit(); // Ensure no further code is executed
