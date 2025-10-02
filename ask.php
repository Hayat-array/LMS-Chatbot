<?php
require_once 'config.php';
header('Content-Type: application/json');

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Get input
$input = json_decode(file_get_contents('php://input'), true);
$message = trim($input['message'] ?? '');

if (empty($message)) {
    http_response_code(400);
    echo json_encode(['error' => 'Message is required']);
    exit;
}

// Simple chatbot responses
function getSimpleBotResponse($message) {
    $message = strtolower($message);
    
    // Greeting responses
    if (preg_match('/\b(hello|hi|hey|good morning|good afternoon|good evening)\b/', $message)) {
        $responses = [
            "Hello! How can I help you today?",
            "Hi there! What would you like to know?",
            "Hey! I'm here to assist you. What's on your mind?",
            "Good day! How may I assist you?"
        ];
        return $responses[array_rand($responses)];
    }
    
    // How are you responses
    if (preg_match('/\b(how are you|how do you do|what\'s up)\b/', $message)) {
        return "I'm doing great, thank you for asking! I'm here and ready to help you with any questions you have.";
    }
    
    // Name related
    if (preg_match('/\b(what is your name|who are you|your name)\b/', $message)) {
        return "I'm your AI assistant! I'm here to help answer questions and have conversations with you.";
    }
    
    // Time related
    if (preg_match('/\b(time|what time|current time)\b/', $message)) {
        return "The current time is: " . date('Y-m-d H:i:s');
    }
    
    // Date related
    if (preg_match('/\b(date|today|what day)\b/', $message)) {
        return "Today is: " . date('l, F j, Y');
    }
    
    // Weather (simulated)
    if (preg_match('/\b(weather|temperature|forecast)\b/', $message)) {
        return "I don't have access to real-time weather data, but I recommend checking a weather service like weather.com or your local weather app for accurate information.";
    }
    
    // Help/instructions
    if (preg_match('/\b(help|how to|instructions|guide)\b/', $message)) {
        return "I'm here to help! You can ask me questions about various topics, and I'll do my best to provide helpful answers. Try asking me about the time, date, or general questions!";
    }
    
    // Math calculations
    if (preg_match('/\b(calculate|math|plus|minus|multiply|divide|\d+)\b/', $message)) {
        // Simple math operations
        if (preg_match('/(\d+)\s*([+\-*/])\s*(\d+)/', $message, $matches)) {
            $num1 = floatval($matches[1]);
            $operator = $matches[2];
            $num2 = floatval($matches[3]);
            
            switch ($operator) {
                case '+':
                    $result = $num1 + $num2;
                    break;
                case '-':
                    $result = $num1 - $num2;
                    break;
                case '*':
                    $result = $num1 * $num2;
                    break;
                case '/':
                    $result = $num2 != 0 ? $num1 / $num2 : 'Cannot divide by zero';
                    break;
                default:
                    $result = 'Invalid operation';
            }
            return "The result is: $result";
        }
        return "I can help with simple math! Try asking something like '5 + 3' or 'What is 10 * 2?'";
    }
    
    // Programming related
    if (preg_match('/\b(programming|code|coding|php|javascript|html|css)\b/', $message)) {
        return "I can help with programming questions! PHP, JavaScript, HTML, CSS - I'm familiar with many technologies. What specifically would you like to know?";
    }
    
    // Thank you
    if (preg_match('/\b(thank you|thanks|appreciate)\b/', $message)) {
        return "You're very welcome! I'm happy to help. Feel free to ask me anything else!";
    }
    
    // Goodbye
    if (preg_match('/\b(bye|goodbye|see you|farewell)\b/', $message)) {
        return "Goodbye! It was nice chatting with you. Come back anytime if you have more questions!";
    }
    
    // Default responses for unknown queries
    $defaultResponses = [
        "That's an interesting question! Could you provide more details so I can help you better?",
        "I'd be happy to help! Can you rephrase your question or provide more context?",
        "I'm here to assist you. Could you elaborate on what you're looking for?",
        "That's a great question! While I may not have all the answers, I'll do my best to help. Can you provide more information?",
        "I understand you're asking about that topic. Could you be more specific so I can give you a better response?"
    ];
    
    return $defaultResponses[array_rand($defaultResponses)];
}

// Try external API first, fallback to simple bot
function callPerplexityAPI($message) {
    $api_key = $_ENV['PERPLEXITY_API_KEY'] ?? '';
    
    // If no API key or it's the default, use simple bot
    if (empty($api_key) || $api_key === 'your_api_key_here') {
        return getSimpleBotResponse($message);
    }

    $url = 'https://api.perplexity.ai/chat/completions';
    $data = [
        'model' => 'sonar-pro',
        'messages' => [
            ['role' => 'system', 'content' => 'You are a helpful AI assistant.'],
            ['role' => 'user', 'content' => $message]
        ],
        'temperature' => 0.7,
        'max_tokens' => 2000,
        'top_p' => 0.9
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $api_key
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10); // 10 second timeout

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_error = curl_error($ch);
    curl_close($ch);

    // If API call fails, use simple bot
    if ($response === false || $http_code !== 200 || !empty($curl_error)) {
        error_log("API failed, using fallback: $curl_error | HTTP: $http_code");
        return getSimpleBotResponse($message);
    }

    $result = json_decode($response, true);
    return $result['choices'][0]['message']['content'] ?? getSimpleBotResponse($message);
}

try {
    $reply = callPerplexityAPI($message);

    // Save to database
    $stmt = $pdo->prepare("INSERT INTO chats (user_id, user_message, bot_response) VALUES (?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $message, $reply]);

    echo json_encode(['reply' => $reply]);
} catch (Exception $e) {
    error_log("Chat error: " . $e->getMessage());
    
    // Even if database fails, still provide a response
    $reply = getSimpleBotResponse($message);
    echo json_encode(['reply' => $reply]);
}
?>
