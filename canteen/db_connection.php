<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "canteen";

// Create connection
$conn = mysqli_connect($host, $user, $pass, $db);

// Check connection
if (!$conn) {
    // Stop the script and show an error if connection fails
    die("Connection failed: " . mysqli_connect_error());
}
?>