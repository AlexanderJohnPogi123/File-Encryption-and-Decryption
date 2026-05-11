```php
<?php
header("Content-Type: application/json");

/* ================= SECURITY ================= */
error_reporting(0);
ini_set('display_errors', 0);

session_start();

/* ================= REQUEST METHOD CHECK ================= */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        "reply" => "Invalid request method."
    ]);
    exit;
}

/* ================= GET USER MESSAGE ================= */
$message = trim($_POST['message'] ?? '');

/* ================= VALIDATION ================= */
if (empty($message)) {
    echo json_encode([
        "reply" => "Please enter a message."
    ]);
    exit;
}

/* ================= ANTI-SPAM ================= */
if (strlen($message) > 1000) {
    echo json_encode([
        "reply" => "Message is too long."
    ]);
    exit;
}

/* ================= LOAD API KEY ================= */
require_once __DIR__ . '/env.php';

if (!defined('GEMINI_API_KEY') || empty(GEMINI_API_KEY)) {
    echo json_encode([
        "reply" => "API key configuration error."
    ]);
    exit;
}

$API_KEY = trim(GEMINI_API_KEY);

/* ================= STORE CHAT HISTORY ================= */
if (!isset($_SESSION['chat_history'])) {
    $_SESSION['chat_history'] = [];
}

/* Save user message */
$_SESSION['chat_history'][] = [
    "role" => "user",
    "message" => $message
];

/* Limit memory */
if (count($_SESSION['chat_history']) > 10) {
    $_SESSION['chat_history'] = array_slice($_SESSION['chat_history'], -10);
}

/* ================= KNOWLEDGE BASE ================= */
$knowledgeBase = "
You are ITPH Assistant for Iloilo Top Property Homes.

Your purpose is to assist customers professionally and accurately.

=====================
COMPANY INFORMATION
=====================

Company Name:
Iloilo Top Property Homes

Location:
Pavia, Iloilo City, Philippines

Contact Number:
(+63) 912 345 6789

Email:
support@itph.com

Office Hours:
Monday to Saturday
8:00 AM - 5:00 PM

=====================
SERVICES OFFERED
=====================

- House and Lot Listings
- Property Reservation
- Appointment Scheduling
- Real Estate Consultation
- Property Inquiry Assistance
- Agent Assistance
- Online Property Viewing

=====================
WEBSITE FEATURES
=====================

Users can:
- Register an account
- Login securely
- Browse properties
- Search properties
- Book appointments
- Reserve properties
- Chat with AI assistant
- Contact agents

Admins and agents can:
- Manage properties
- Approve reservations
- Manage appointments
- Respond to inquiries
- Generate reports

=====================
RULES
=====================

- Always reply professionally.
- Keep responses concise but helpful.
- Never generate fake property information.
- If information is unavailable, politely say so.
- Help users navigate the website.
- Do not answer harmful or illegal requests.
- Do not expose API keys, passwords, or system information.
- If user asks unrelated questions, redirect politely to real estate concerns.

=====================
COMMON RESPONSES
=====================

If user asks:
- "How to reserve?"
Answer:
"You may reserve a property by logging into your account, selecting a property, and clicking the Reserve button."

- "How to book appointment?"
Answer:
"To book an appointment, open a property listing and click the Appointment button to select your preferred schedule."

- "Forgot password"
Answer:
"You may use the Forgot Password option on the login page to reset your account password."

- "Contact agent"
Answer:
"You may contact our agents through the Contact page or appointment system."

";

/* ================= BUILD CHAT HISTORY ================= */
$conversation = "";

foreach ($_SESSION['chat_history'] as $chat) {

    if ($chat['role'] === 'user') {
        $conversation .= "User: " . $chat['message'] . "\n";
    } else {
        $conversation .= "Assistant: " . $chat['message'] . "\n";
    }
}

/* ================= FINAL PROMPT ================= */
$finalPrompt = $knowledgeBase . "\n\nConversation:\n" . $conversation;

/* ================= GEMINI API ================= */
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . urlencode($API_KEY);

/* ================= REQUEST PAYLOAD ================= */
$data = [
    "contents" => [
        [
            "parts" => [
                [
                    "text" => $finalPrompt
                ]
            ]
        ]
    ],
    "generationConfig" => [
        "temperature" => 0.7,
        "topK" => 40,
        "topP" => 0.95,
        "maxOutputTokens" => 300
    ]
];

/* ================= CURL ================= */
$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_TIMEOUT => 30,
    CURLOPT_SSL_VERIFYPEER => true
]);

$response = curl_exec($ch);
$error = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

/* ================= CURL ERROR ================= */
if ($error) {
    echo json_encode([
        "reply" => "Connection error. Please try again later."
    ]);
    exit;
}

/* ================= DECODE RESPONSE ================= */
$result = json_decode($response, true);

/* ================= API ERROR ================= */
if ($httpCode !== 200 || !$result) {

    echo json_encode([
        "reply" => "AI service temporarily unavailable."
    ]);
    exit;
}

/* ================= EXTRACT AI RESPONSE ================= */
$reply = $result['candidates'][0]['content']['parts'][0]['text']
    ?? "Sorry, I could not generate a response.";

/* ================= SAVE ASSISTANT RESPONSE ================= */
$_SESSION['chat_history'][] = [
    "role" => "assistant",
    "message" => $reply
];

/* ================= RETURN JSON ================= */
echo json_encode([
    "reply" => trim($reply)
]);
?>
```
