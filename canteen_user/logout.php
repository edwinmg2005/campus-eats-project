<?php
// 1. Access the existing session
session_start();

// 2. Unset all session variables
$_SESSION = array();

// 3. Destroy the session from the server
session_destroy();

// 4. Redirect the user to the homepage
header("Location: index.php");
exit(); // Important to stop the script from running further
?>