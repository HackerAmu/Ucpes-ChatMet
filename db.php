<?php
$conn = new mysqli("localhost", "root", "", "chatmet");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>