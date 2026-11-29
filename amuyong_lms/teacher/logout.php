<?php
// Start the session
session_start();

// Remove all session variables
session_unset();

// Destroy the session
session_destroy();

// Redirect back to the main homepage
header("Location: ../index.php");
exit();
?>