<?php
// =========================================================================
// NEWSLETTER SUBSCRIPTION HANDLER
// =========================================================================
session_start();

// Ensure DB Connection (Optional: if you want to save emails to a table later)
if (file_exists('db_connect.php')) {
    include 'db_connect.php';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email'])) {
    
    // 1. Sanitize the email input
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

    // 2. Validate email format
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        
        // 3. Database Insertion (Optional)
        // If you create a 'subscribers' table, you can uncomment this:
        /*
        if (isset($conn) && !$conn->connect_error) {
            $stmt = $conn->prepare("INSERT INTO subscribers (email) VALUES (?)");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->close();
        }
        */
        
        // 4. Redirect back to the previous page
        $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
        
        // Append query parameter safely
        if (strpos($referer, '?') !== false) {
            header("Location: $referer&newsletter=success");
        } else {
            header("Location: $referer?newsletter=success");
        }
        exit();
        
    } else {
        // Invalid Email - Redirect back with error
        $referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
        
        if (strpos($referer, '?') !== false) {
            header("Location: $referer&newsletter=invalid");
        } else {
            header("Location: $referer?newsletter=invalid");
        }
        exit();
    }
} else {
    // If accessed directly, go to home
    header("Location: index.php");
    exit();
}
?>