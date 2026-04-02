<?php
// =========================================================================
// MYSQL DATABASE CONNECTION (InfinityFree)
// =========================================================================

$servername = "sql202.infinityfree.com"; 
$username = "if0_40774369";
$password = "rlkxVV3xDJi"; 
$dbname = "if0_40774369_handcraft"; 

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Set charset to utf8mb4 for special characters
$conn->set_charset("utf8mb4");
?>