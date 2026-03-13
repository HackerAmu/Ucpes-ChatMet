<?php
// ================== ERROR DISPLAY (DEBUG) ==================
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ================== DATABASE CONNECTION ==================
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "chatmet";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection failed: " . $conn->connect_error);
}

// ================== GET TYPE ==================
$type = $_POST['type'] ?? '';

// =========================================================
// ================== EMAIL SIGNUP ==========================
// =========================================================
if ($type === 'signup') {
    $email = $_POST['identifier'] ?? '';

    if ($email == '') {
        echo "Email not received";
        exit;
    }

    // FIX: 'email' ki jagah 'identifier' use karein
    $check = $conn->query("SELECT * FROM users WHERE identifier='$email'");

    if ($check && $check->num_rows > 0) {
        echo "success";
    } else {
        // FIX: identifier aur type dono insert karein
        $sql = "INSERT INTO users (identifier, type) VALUES ('$email', 'email')";
        if ($conn->query($sql) === TRUE) {
            echo "success";
        } else {
            echo "Database Error: " . $conn->error;
        }
    }
}

// ================== EMAIL LOGIN ==================
if ($type === 'login') {
    $email = $_POST['identifier'] ?? '';

    if ($email == '') {
        echo "Email missing";
        exit;
    }

    // FIX: 'email' ki jagah 'identifier'
    $check = $conn->query("SELECT * FROM users WHERE identifier='$email'");

    if ($check && $check->num_rows > 0) {
        echo "success";
    } else {
        echo "not_registered";
    }
}

// =========================================================
// ================== PHONE OTP SEND (TWILIO) ===============
// =========================================================
if ($type === 'send_sms') {
    $phone = $_POST['phone'] ?? '';
    $otp   = $_POST['otp'] ?? '';

    if ($phone == '' || $otp == '') {
        echo "Phone or OTP missing";
        exit;
    }

    $sid   = "ACa76105f3a1b9de06bfc20151f4e84a22";
    $token = "9cc7cad7bd38510ebda9eab58496fcec";
    $from  = "+18106349165";

    $url = "https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json";
    $data = [
        'From' => $from,
        'To'   => $phone,
        'Body' => "ChatMet OTP: $otp"
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "$sid:$token");
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        echo "CURL Error: " . $error;
    } else {
        echo "sent";
    }
}

// =========================================================
// ================== PHONE LOGIN / SIGNUP ==================
// =========================================================
if ($type === 'phone') {
    $phone = $_POST['identifier'] ?? '';

    if ($phone == '') {
        echo "Phone not received";
        exit;
    }

    // FIX: 'phone' ki jagah 'identifier'
    $result = $conn->query("SELECT * FROM users WHERE identifier='$phone'");

    if ($result && $result->num_rows > 0) {
        echo "success";
    } else {
        // FIX: identifier aur type dono insert karein
        $sql = "INSERT INTO users (identifier, type) VALUES ('$phone', 'phone')";
        if ($conn->query($sql) === TRUE) {
            echo "success";
        } else {
            echo "Database Error: " . $conn->error;
        }
    }
}

// ================== CLOSE DB ==================
$conn->close();
?>