<?php
// upload.php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = 'uploads/';
        $originalName = basename($_FILES['file']['name']);
        $uploadPath = $uploadDir . $originalName;

        // Make sure the uploads directory exists
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Move uploaded file
        if (move_uploaded_file($_FILES['file']['tmp_name'], $uploadPath)) {
            // Redirect to process.php with filename as a query parameter
            header("Location: process.php?file=" . urlencode($originalName));
            exit();
        } else {
            echo "Error: Failed to move uploaded file.";
        }
    } else {
        echo "Error: No file uploaded or file upload error.";
    }
} else {
    echo "Error: Invalid request method.";
}
?>
