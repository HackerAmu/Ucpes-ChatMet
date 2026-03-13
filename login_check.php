<?php
$conn = new mysqli("localhost", "root", "", "chatmet");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $value = $_POST['identifier'];

    $sql = "SELECT * FROM users WHERE identifier = '$value'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        // Success: JavaScript ko signal bhejein
        echo "<script>
            localStorage.setItem('isLoggedIn', 'true');
            localStorage.setItem('userEmail', '$value');
            window.location.href = 'chat.html';
        </script>";
    } else {
        echo "User not found. Please register first.";
    }
}
?>