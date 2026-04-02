<?php
// =========================================================================
// FILE DIAGNOSTIC TOOL
// =========================================================================
echo "<h1>File Diagnostic Tool</h1>";
echo "<p>This script lists all files in your <strong>htdocs</strong> and <strong>uploads</strong> folders to help find the correct image names.</p>";
echo "<hr>";

// 1. CHECK ROOT FOLDER
echo "<h3>📂 Root Folder (htdocs)</h3>";
$files = scandir('.');
echo "<ul>";
foreach ($files as $file) {
    if ($file != "." && $file != "..") {
        if (preg_match("/\.(png|jpg|jpeg|gif|webp)$/i", $file)) {
            echo "<li>📸 <strong>" . $file . "</strong> <span style='color:green;'>(Image Found)</span></li>";
        } else {
            echo "<li>📄 " . $file . "</li>";
        }
    }
}
echo "</ul>";

// 2. CHECK UPLOADS FOLDER
echo "<h3>📂 Uploads Folder (htdocs/uploads)</h3>";
if (is_dir('uploads')) {
    $files = scandir('uploads');
    echo "<ul>";
    foreach ($files as $file) {
        if ($file != "." && $file != "..") {
            echo "<li>📸 <strong>uploads/" . $file . "</strong></li>";
        }
    }
    echo "</ul>";
} else {
    echo "<p style='color:red;'>❌ 'uploads' folder does not exist!</p>";
}
?>