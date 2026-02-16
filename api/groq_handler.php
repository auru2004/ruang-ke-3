<?php
// Enable CORS for API requests
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Log incoming request for debugging
error_log("Groq API Handler: Request received");

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Get the input data
$input = json_decode(file_get_contents('php://input'), true);

error_log("Groq API Handler: Raw input: " . file_get_contents('php://input'));

if (!$input || !isset($input['question']) || !isset($input['artifact'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required fields: question and artifact']);
    exit;
}

$question = trim($input['question']);
$artifact = trim($input['artifact']);

// Validate inputs
if (empty($question) || empty($artifact)) {
    http_response_code(400);
    echo json_encode(['error' => 'Question and artifact cannot be empty']);
    exit;
}

error_log("Groq API Handler: Processing request - Question: $question, Artifact: $artifact");

// Groq API configuration
$apiKey = '';
$apiUrl = 'https://api.groq.com/openai/v1/chat/completions';

// Prepare the prompt for the AI
$systemPrompt = "You are an enthusiastic and knowledgeable museum curator specializing in Indonesian cultural artifacts. Share fascinating insights about the history, cultural significance, and craftsmanship of Indonesian artifacts. Provide diverse, detailed, and engaging information that varies with each unique question. Cover aspects like historical context, cultural importance, manufacturing techniques, symbolic meanings, regional variations, and interesting anecdotes. Respond naturally and conversationally, adapting your response to match the specific question asked. Avoid repetitive or templated responses - each answer should feel fresh and directly address what the visitor wants to know.";

$userPrompt = "Regarding the {$artifact}, {$question}";

// Prepare the request payload
$payload = [
    'model' => 'llama-3.1-8b-instant', // Using Llama 3.1 8B Instant model (currently supported)
    'messages' => [
        [
            'role' => 'system',
            'content' => $systemPrompt
        ],
        [
            'role' => 'user',
            'content' => $userPrompt
        ]
    ],
    'temperature' => 0.7,
    'max_tokens' => 500,
    'top_p' => 1,
    'stream' => false
];

// Initialize cURL
$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $apiKey,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Sometimes needed for SSL issues

// Execute the request
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

error_log("Groq API Handler: HTTP Code: $httpCode, cURL Error: $error");

// Check for cURL errors
if ($response === false || !empty($error)) {
    error_log("Groq API Handler: cURL Error: $error");
    http_response_code(500);
    echo json_encode(['error' => 'cURL error occurred: ' . $error]);
    exit;
}

// Decode the response
$result = json_decode($response, true);

error_log("Groq API Handler: API Response: " . print_r($result, true));

// Check for API errors
if ($httpCode !== 200 || !$result || !isset($result['choices'][0]['message']['content'])) {
    http_response_code($httpCode ?: 500);
    $errorMessage = isset($result['error']['message']) ? $result['error']['message'] : 'Unknown error occurred';
    error_log("Groq API Handler: API Error: $errorMessage");
    echo json_encode(['error' => $errorMessage]);
    exit;
}

// Log successful response
error_log("Groq API Handler: Successfully processed request for: $artifact");

// Return the AI response
echo json_encode([
    'success' => true,
    'answer' => $result['choices'][0]['message']['content'],
    'artifact' => $artifact,
    'question' => $question
]);
?>