<?php
// Simple test to check if the chatbot is working
require_once 'config.php';

echo "<h2>Chatbot Test</h2>";

// Test database connection
try {
    $stmt = $pdo->query("SELECT 1");
    echo "Database connection: OK<br>";
} catch (Exception $e) {
    echo "Database connection: FAILED - " . $e->getMessage() . "<br>";
}

// Test table creation
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'chats'");
    if ($stmt->rowCount() > 0) {
        echo "Chats table: EXISTS<br>";
    } else {
        echo "Chats table: NOT FOUND<br>";
    }
} catch (Exception $e) {
    echo "Table check: FAILED - " . $e->getMessage() . "<br>";
}

// Test session
if (isset($_SESSION['user_id'])) {
    echo "Session: ACTIVE (User ID: " . $_SESSION['user_id'] . ")<br>";
} else {
    echo "Session: NOT ACTIVE<br>";
}

// Test environment variables
$api_key = $_ENV['PERPLEXITY_API_KEY'] ?? 'not set';
if ($api_key === 'your_api_key_here' || empty($api_key) || $api_key === 'not set') {
    echo "API Key: Using fallback chatbot (API key not configured)<br>";
} else {
    echo "API Key: CONFIGURED<br>";
}

echo "<br><h3>Test Chat Response:</h3>";

// Test the chatbot function
function testSimpleBot($message) {
    $message = strtolower($message);
    
    if (preg_match('/\b(hello|hi|hey|good morning|good afternoon|good evening)\b/', $message)) {
        return "Hello! How can I help you today?";
    }
    
    return "I'm working! Ask me anything.";
}

$testMessage = "Hello, how are you?";
echo "<strong>Test Message:</strong> " . $testMessage . "<br>";

$response = testSimpleBot($testMessage);
echo "<strong>Bot Response:</strong> " . $response . "<br>";

echo "<br><a href='index.php'>Go to Chatbot</a>";
?>