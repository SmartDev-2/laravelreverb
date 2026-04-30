<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Live Chat - Laravel Reverb</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .chat-container {
            width: 100%;
            max-width: 600px;
            background: #1e293b;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            display: flex;
            flex-direction: column;
            margin: 20px;
        }
        .chat-header {
            background: #6366f1;
            padding: 16px 20px;
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .status-dot {
            width: 10px;
            height: 10px;
            background: #4ade80;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(74, 222, 128, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(74, 222, 128, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(74, 222, 128, 0); }
        }
        #username-area {
            padding: 16px;
            background: #0f172a;
            border-bottom: 1px solid #334155;
        }
        #username-area label {
            display: block;
            font-size: 12px;
            color: #94a3b8;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        #username-area input {
            width: 100%;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 8px;
            padding: 8px 12px;
            color: #e2e8f0;
            outline: none;
        }
        #messages {
            height: 450px;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            scroll-behavior: smooth;
        }
        .message {
            max-width: 80%;
            padding: 10px 14px;
            border-radius: 12px;
            background: #334155;
            position: relative;
            animation: messageIn 0.3s ease-out;
        }
        @keyframes messageIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .message.mine {
            align-self: flex-end;
            background: #6366f1;
            border-bottom-right-radius: 4px;
        }
        .message:not(.mine) {
            align-self: flex-start;
            border-bottom-left-radius: 4px;
        }
        .message .meta {
            font-size: 11px;
            margin-bottom: 4px;
            opacity: 0.8;
            font-weight: 600;
        }
        .message .text {
            font-size: 14px;
            line-height: 1.5;
            word-break: break-word;
        }
        .chat-input-area {
            padding: 16px;
            background: #0f172a;
            display: flex;
            gap: 12px;
        }
        #message-input {
            flex: 1;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 8px;
            padding: 10px 16px;
            color: #e2e8f0;
            outline: none;
        }
        #send-btn {
            background: #6366f1;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        #send-btn:hover { background: #4f46e5; }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <div class="status-dot"></div>
            Real-time Chat Room
        </div>
        
        <div id="username-area">
            <label>Display Name</label>
            <input type="text" id="username" value="User_{{ rand(100, 999) }}" placeholder="Your name...">
        </div>

        <div id="messages">
            </div>

        <div class="chat-input-area">
            <input type="text" id="message-input" placeholder="Type a message..." autocomplete="off">
            <button id="send-btn" onclick="sendMessage()">Send</button>
        </div>
    </div>

    <script>
        function addMessage(username, text, time, isMine) {
            const messagesDiv = document.getElementById('messages');
            const messageElement = document.createElement('div');
            messageElement.className = `message ${isMine ? 'mine' : ''}`;
            
            messageElement.innerHTML = `
                <div class="meta">${username} • ${time}</div>
                <div class="text">${escapeHtml(text)}</div>
            `;
            
            messagesDiv.appendChild(messageElement);
            messagesDiv.scrollTop = messagesDiv.scrollHeight;
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        async function sendMessage() {
            const messageInput = document.getElementById('message-input');
            const usernameInput = document.getElementById('username');
            const message = messageInput.value.trim();
            const username = usernameInput.value.trim() || 'Anonymous';

            if (!message) return;

            messageInput.value = '';

            try {
                await fetch('/chat/send', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ message, username })
                });
            } catch (error) {
                console.error('Error sending message:', error);
            }
        }

        document.getElementById('message-input').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') sendMessage();
        });

        // Listen for Echo
        const checkEcho = setInterval(() => {
            if (window.Echo) {
                clearInterval(checkEcho);
                window.Echo.channel('chat')
                    .listen('.message.sent', (data) => {
                        const currentUsername = document.getElementById('username').value;
                        const isMine = data.username === currentUsername;
                        addMessage(data.username, data.message, data.timestamp, isMine);
                    });
            }
        }, 100);
    </script>
</body>
</html>