<?php
// Start the session
session_start();

// Destroy the session
session_destroy();

// Redirect to the home page
header("Location: home.php");
exit(); // Ensure no further code is executed
?>