// chat.php
<?php
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Assistant Chat</title>
    <!-- Include your existing CSS styles here -->
    <style>
        /* Copy your existing styles from the HTML file */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: #f8fafc;
            height: 100vh;
            overflow: hidden;
        }
        /* ... rest of your CSS ... */
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">
            <div class="logo-icon">AI</div>
            <div class="logo-text">Assistant</div>
        </div>
        <div style="display: flex; align-items: center;">
            <div class="user-info"><?= htmlspecialchars($user_email) ?></div>
            <div class="header-buttons">
                <button class="new-chat-btn" onclick="newChat()">New Chat</button>
                <a href="logout.php" class="logout-btn" style="text-decoration: none; color: white;">Logout</a>
            </div>
        </div>
    </div>

    <!-- Rest of your HTML structure -->
    
    <script>
        
        
        // Modify your chat functionality to send requests to PHP endpoints
        async function sendMessage() {
            // ... your existing chat logic, but send to ask.php instead
        }
    </script>
</body>
</html>