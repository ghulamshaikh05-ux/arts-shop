<?php
// Drop the database to start fresh
$conn = new mysqli('localhost', 'root', '');

if ($conn->query("DROP DATABASE IF EXISTS arts_shop")) {
    echo "Database 'arts_shop' has been deleted successfully!<br>";
    echo "You can now run <a href='setup.php'>setup.php</a> again.";
} else {
    echo "Error: " . $conn->error;
}

$conn->close();
?>
