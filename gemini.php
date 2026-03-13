<?php
header("Content-Type: application/json");


$apiKey = "AIzaSyDhot-u85cHKegdQgIe0p6dm9As2d2JQRE";


$input = file_get_contents("php://input");
$data  = json_decode($input, true);

if (!$data || empty($data['message'])) {
    echo json_encode([
        "error" => "No message received"
    ]);
    exit;
}

$userMessage = trim($data['message']);
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent?key=" . $apiKey;

$payload = [
    "contents" => [
        [
            "role" => "user",
            "parts" => [
                ["text" => $userMessage]
            ]
        ]
    ]
];

// cURL init
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode($payload)
]);

$response = curl_exec($ch);

// cURL error handling
if ($response === false) {
    echo json_encode([
        "error"   => "cURL error",
        "details"=> curl_error($ch)
    ]);
    curl_close($ch);
    exit;
}

curl_close($ch);

// ✅ Gemini ka raw JSON response frontend ko bhejo
echo $response;
