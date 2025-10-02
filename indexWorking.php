<?php
require_once 'config.php';

// Simulate login for testing (remove in production)
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = '';
    $_SESSION['user_email'] = '';
}

$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];
$firstName = explode(' ', $user_name)[0];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Local AI Chat</title>
<style>
/* === Basic styling === */
body{font-family:sans-serif;background:#f8fafc;margin:0;padding:0;height:100vh;display:flex;flex-direction:column;}
.header{background:#fff;padding:12px 20px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #ccc;}
.main-container{display:flex;flex:1;overflow:hidden;}
.chat-area{flex:1;display:flex;flex-direction:column;background:#fff;}
.chat-messages{flex:1;overflow-y:auto;padding:20px;}
.input-container{padding:10px;border-top:1px solid #ccc;background:#fff;display:flex;}
.chat-input{flex:1;padding:10px;font-size:14px;border-radius:8px;border:1px solid #ccc;resize:none;}
.send-button{padding:0 12px;margin-left:8px;border:none;background:#f97316;color:#fff;border-radius:8px;cursor:pointer;}
.message-container{margin-bottom:20px;}
.message-header{font-weight:600;margin-bottom:4px;}
.user-avatar{color:#fff;background:#3b82f6;padding:2px 6px;border-radius:4px;}
.bot-avatar{color:#fff;background:#f97316;padding:2px 6px;border-radius:4px;}
.typing-message{color:#666;font-style:italic;}
</style>
</head>
<body>
<div class="header">
    <!-- <div>Hello, <?= htmlspecialchars($firstName) ?></div>
    <div><?= htmlspecialchars($user_email) ?></div> -->
</div>

<div class="main-container">
    <div class="chat-area">
        <div class="chat-messages" id="chatMessages">
            <div class="welcome-screen" id="welcomeScreen">
                <h2>Welcome to Your AI Assistant! 🤖</h2>
                <p>I'm here to help you with questions and have conversations. Try asking me:</p>
                <ul style="text-align: left; display: inline-block; margin: 20px 0;">
                    <li>"Hello, how are you?"</li>
                    <li>"What time is it?"</li>
                    <li>"Can you help me with math?"</li>
                    <li>"Tell me about programming"</li>
                </ul>
                <p>Type your message below to get started!</p>
            </div>
        </div>
        <div class="input-container">
            <textarea id="chatInput" class="chat-input" rows="1" placeholder="Message AI..."></textarea>
            <button class="send-button" id="sendButton">Send</button>
        </div>
    </div>
</div>

<script>
class ChatInterface {
    constructor() {
        this.isTyping = false;
        this.messageHistory = [];
        this.init();
    }

    init() {
        this.input = document.getElementById('chatInput');
        this.sendButton = document.getElementById('sendButton');
        this.chatMessages = document.getElementById('chatMessages');

        this.sendButton.addEventListener('click', () => this.sendMessage());
        this.input.addEventListener('keydown', (e) => {
            if(e.key==='Enter' && !e.shiftKey){e.preventDefault();this.sendMessage();}
        });
        this.input.addEventListener('input', ()=>{this.input.style.height='auto';this.input.style.height=Math.min(this.input.scrollHeight,120)+'px';});
    }

    addMessage(role, content) {
        document.getElementById('welcomeScreen')?.remove();
        const container = document.createElement('div');
        container.className = 'message-container';

        const header = document.createElement('div');
        header.className = 'message-header';
        header.innerHTML = `<span class="${role==='user'?'user-avatar':'bot-avatar'}">${role==='user'?'You':'AI'}</span> ${role==='user'?'You':'Assistant'}`;
        
        const msg = document.createElement('div');
        msg.innerHTML = content.replace(/\n/g,'<br>');

        container.appendChild(header);
        container.appendChild(msg);
        this.chatMessages.appendChild(container);
        this.chatMessages.scrollTop = this.chatMessages.scrollHeight;

        this.messageHistory.push({role, content});
    }

    showTyping() {
        this.typingEl = document.createElement('div');
        this.typingEl.className='typing-message';
        this.typingEl.innerText='AI is typing...';
        this.chatMessages.appendChild(this.typingEl);
        this.chatMessages.scrollTop = this.chatMessages.scrollHeight;
    }

    removeTyping() {
        this.typingEl?.remove();
    }

    async sendMessage() {
        if(this.isTyping) return;
        const message = this.input.value.trim();
        if(!message) return;

        this.addMessage('user', message);
        this.input.value='';
        this.input.style.height='auto';

        this.isTyping = true;
        this.showTyping();

        try {
            const res = await fetch('ask.php',{
                method:'POST',
                headers:{'Content-Type':'application/json'},
                body:JSON.stringify({message})
            });
            
            if (!res.ok) {
                throw new Error(`HTTP error! status: ${res.status}`);
            }
            
            const data = await res.json();
            this.removeTyping();

            if(data.error){
                this.addMessage('bot','Sorry, there was an error: '+data.error);
            }else{
                this.addMessage('bot',data.reply || 'Sorry, I received an empty response.');
            }
        } catch(e){
            this.removeTyping();
            console.error('Chat error:', e);
            this.addMessage('bot','Sorry, I\'m having trouble connecting right now. Please make sure the server is running and try again.');
        } finally {
            this.isTyping=false;
            this.input.focus();
        }
    }
}

// Initialize
const chat = new ChatInterface();
</script>
<script>
// Helper function to format AI messages
function formatBotMessage(content) {
    // Wrap code blocks in a styled <pre> tag
    content = content.replace(/```([\s\S]*?)```/g, (match, p1) => {
        return `<pre style="background:#f0f8ff;color:#0066cc;padding:10px;border-radius:6px;overflow-x:auto;">${p1}</pre>`;
    });

    // Highlight inline code like `code`
    content = content.replace(/`([^`]+)`/g, '<span style="color:#0066cc;font-weight:600;">$1</span>');

    // Highlight important terms like **Important**
    content = content.replace(/\*\*([^*]+)\*\*/g, '<span style="color:#0066cc;font-weight:bold;">$1</span>');

    return content;
}

// Override the existing addMessage method to format bot messages
const originalAddMessage = chat.addMessage.bind(chat);
chat.addMessage = function(role, content) {
    if(role === 'bot') {
        content = formatBotMessage(content);
    }
    originalAddMessage(role, content);
};
</script>

</body>
</html>
