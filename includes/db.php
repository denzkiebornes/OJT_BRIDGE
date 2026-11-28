<?php
mysqli_report(MYSQLI_REPORT_OFF);

// Open one shared procedural MySQL connection for all PHP pages.
$conn = @mysqli_connect('localhost', 'root', '', 'kcc_ojt_bridge');

// Stop clearly if XAMPP MySQL is unavailable or the database is not imported.
if (!$conn) {
    die('Database connection failed. Start MySQL in XAMPP and import schema.sql.');
}

// Use UTF-8 for names and other text stored in the project.
mysqli_set_charset($conn, 'utf8mb4');
?>