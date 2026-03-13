<?php
$conn = new mysqli("localhost", "root", "", "chatmet");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $value = $_POST['identifier'];
    $type = (filter_var($value, FILTER_VALIDATE_EMAIL)) ? 'email' : 'phone';

    // Email validation check
    if ($type == 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
        die("Invalid Email Format");
    }
    
    // Phone validation (simple 10 digit check)
    if ($type == 'phone' && !preg_match('/^[0-9]{10}+$/', $value)) {
        die("Invalid Phone Number");
    }

    $sql = "INSERT INTO users (identifier, type) VALUES ('$value', '$type')";
    
    if ($conn->query($sql) === TRUE) {
        echo "Registration Successful";
        header("Location: email-login.html"); // Login par bhejein
    } else {
        echo "Error: User already exists.";
    }
}
?>