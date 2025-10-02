<?php
// db.php

$host = "localhost";   // XAMPP default
$user = "root";        // default MySQL user in XAMPP
$pass = "";            // default password is empty
$db   = "ai_assistant";  // your database name (create this in phpMyAdmin)

// Create connection
$conn = new mysqli($host, $user, $pass, $db);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "Connected successfully";
?>
