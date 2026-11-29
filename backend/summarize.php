<?php
session_start();
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);
$text = $input["text"] ?? "";
$image = $input["image"] ?? null;

require_once __DIR__ . '/helpers.php';

if ($image !== null) {
    // Optional photo of notes: validated before anything is sent to the AI service.
    $imageError = validate_summarize_image($image);
    if ($imageError !== null) {
        http_response_code(400);
        echo json_encode(["error" => $imageError]);
        exit;
    }
    if (!is_string($text)) {
        $text = "";
    }
} elseif (!$text || !is_string($text)) {
    echo json_encode(["error" => "No text provided"]);
    exit;
}

// Load API key from environment or env.local (never committed)
$apiKey = setting('GEMINI_API_KEY', load_env_file(__DIR__ . '/../env.local'));

if (!$apiKey && $image !== null) {
    // Demo mode: clearly labelled sample so the feature can be tried without a key.
    echo json_encode(["demo" => true, "choices" => [["message" => ["content" => demo_photo_summary()]]]]);
    exit;
}

if (!$apiKey) {
    http_response_code(500);
    echo json_encode(["error" => "API Key not configured"]);
    exit;
}

// Use up-to-date Gemini text model compatible with v1beta generateContent
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent";

$data = build_gemini_request($text, $image);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "x-goog-api-key: " . $apiKey
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($response === false) {
    http_response_code(500);
    echo json_encode(["error" => "Request error: " . $curlError]);
    exit;
}

if ($httpCode < 200 || $httpCode >= 300) {
    error_log('[SmartStudy] Gemini API returned HTTP ' . $httpCode);
    http_response_code(502);
    echo json_encode(["error" => "The AI service returned an error (HTTP $httpCode). Try again later."]);
    exit;
}

$result = json_decode($response, true);
if (
    !isset($result["candidates"][0]["content"]["parts"]) ||
    !is_array($result["candidates"][0]["content"]["parts"])
) {
    http_response_code(500);
    echo json_encode(["error" => "Unexpected API response"]);
    exit;
}

$summaryText = "";
foreach ($result["candidates"][0]["content"]["parts"] as $part) {
    if (isset($part["text"])) {
        $summaryText .= $part["text"];
    }
}

echo json_encode([
    "choices" => [
        [
            "message" => [
                "content" => $summaryText
            ]
        ]
    ]
]);
