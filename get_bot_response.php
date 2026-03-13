<?php
include 'config.php';

if (isset($_POST['message'])) {
    $msg = mysqli_real_escape_string($conn, $_POST['message']);
    
    // Example: Searching for a subject in your 'subject' table
    $query = "SELECT response_text FROM bot_responses WHERE keyword LIKE '%$msg%' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        echo $row['response_text'];
    } else {
        echo "I'm sorry, I don't have information on that yet.";
    }
}
?>