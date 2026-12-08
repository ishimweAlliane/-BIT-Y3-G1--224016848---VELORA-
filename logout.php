
<?php

session_start();

// Clear all session data
$_SESSION = [];

// Destroy the session
session_destroy();

// Redirect to registration page
header("Location: register.php");
exit();

?>
