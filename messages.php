<?php
require_once 'config/db.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Flight Booking</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="js/theme.js" defer></script>
    <style>
        .messages-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 20px;
            height: calc(100vh - 150px);
        }
        .conversations-list {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 20px;
            overflow-y: auto;
        }
        .conversation-item {
            padding: 15px;
            border-bottom: 1px solid var(--border-color);
            cursor: pointer;
            transition: background 0.2s ease;
        }
        .conversation-item:hover {
            background: var(--bg-primary);
        }
        .conversation-item.active {
            background: var(--bg-primary);
            border-left: 2px solid var(--text-primary);
        }
        .chat-window {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        .chat-header {
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
        }
        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
        }
        .chat-input {
            padding: 20px;
            border-top: 1px solid var(--border-color);
        }
        .chat-input form {
            display: flex;
            gap: 10px;
        }
        .chat-input textarea {
            flex: 1;
            resize: none;
            height: 50px;
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">Flight Booking</div>
            <nav>
                <ul>
                    <li><a href="<?php echo getUserType() === 'company' ? 'company_home.php' : 'passenger_home.php'; ?>">Home</a></li>
                    <?php if (getUserType() === 'company'): ?>
                        <li><a href="add_flight.php">Add Flight</a></li>
                        <li><a href="company_profile.php">Profile</a></li>
                    <?php else: ?>
                        <li><a href="search_flight.php">Search Flights</a></li>
                        <li><a href="passenger_profile.php">Profile</a></li>
                    <?php endif; ?>
                    <li><a href="messages.php">Messages</a></li>
                    <li>
                        <div class="theme-toggle">
                            <i class="fas fa-sun"></i>
                            <span>Theme</span>
                            <div class="theme-toggle-menu">
                                <div class="theme-option" data-theme="system"><i class="fas fa-desktop"></i> System</div>
                                <div class="theme-option" data-theme="dark"><i class="fas fa-moon"></i> Dark</div>
                                <div class="theme-option" data-theme="light"><i class="fas fa-sun"></i> Light</div>
                            </div>
                        </div>
                    </li>
                    <li><a href="#" id="logoutBtn">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="messages-container">
            <div class="conversations-list">
                <h3>Conversations</h3>
                <div id="conversationsList">
                    <p style="text-align: center; color: #a1a1aa;">Loading...</p>
                </div>
            </div>
            
            <div class="chat-window">
                <div class="chat-header">
                    <h3 id="chatTitle">Select a conversation</h3>
                </div>
                <div class="chat-messages" id="chatMessages">
                    <p style="text-align: center; color: #a1a1aa;">Select a conversation to start messaging</p>
                </div>
                <div class="chat-input" id="chatInput" style="display: none;">
                    <form id="sendMessageForm">
                        <input type="hidden" name="receiver_id" id="receiver_id">
                        <textarea name="message" placeholder="Type your message..." required></textarea>
                        <button type="submit" class="btn btn-primary">Send</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script>
        var currentConversation = null;
        var refreshInterval = null;
        
        $(document).ready(function() {
            loadConversations();
            
            $('#logoutBtn').on('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to logout?')) {
                    $.post('services/auth.php', {action: 'logout'}, function() {
                        window.location.href = 'login.php';
                    });
                }
            });
            
            $('#sendMessageForm').on('submit', function(e) {
                e.preventDefault();
                
                $.ajax({
                    url: 'services/message.php',
                    method: 'POST',
                    data: $(this).serialize() + '&action=send',
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            $('textarea[name="message"]').val('');
                            loadMessages(currentConversation.other_user_id);
                        }
                    }
                });
            });
        });
        
        function loadConversations() {
            $.ajax({
                url: 'services/message.php',
                method: 'GET',
                data: {action: 'get_conversations'},
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        displayConversations(response.conversations);
                    }
                }
            });
        }
        
        function displayConversations(conversations) {
            if (conversations.length === 0) {
                $('#conversationsList').html('<p style="text-align: center; color: #a1a1aa;">No conversations yet</p>');
                return;
            }
            
            var html = '';
            conversations.forEach(function(conv) {
                var unreadBadge = conv.unread_count > 0 ? '<span class="badge badge-danger">' + conv.unread_count + '</span>' : '';
                html += '<div class="conversation-item" onclick="selectConversation(' + conv.other_user_id + ', \'' + escapeHtml(conv.other_user_name) + '\')">';
                html += '  <strong>' + escapeHtml(conv.other_user_name) + '</strong> ' + unreadBadge;
                html += '  <div style="font-size: 12px; color: #a1a1aa;">' + formatDateTime(conv.last_message_time) + '</div>';
                html += '</div>';
            });
            
            $('#conversationsList').html(html);
        }
        
        function selectConversation(userId, userName) {
            currentConversation = {other_user_id: userId, other_user_name: userName};
            
            $('.conversation-item').removeClass('active');
            event.currentTarget.classList.add('active');
            
            $('#chatTitle').text(userName);
            $('#receiver_id').val(userId);
            $('#chatInput').show();
            
            loadMessages(userId);
            
            // Auto-refresh messages
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }
            refreshInterval = setInterval(function() {
                loadMessages(userId);
            }, 5000);
        }
        
        function loadMessages(otherUserId) {
            $.ajax({
                url: 'services/message.php',
                method: 'GET',
                data: {
                    action: 'get_messages',
                    other_user_id: otherUserId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        displayMessages(response.messages);
                    }
                }
            });
        }
        
        function displayMessages(messages) {
            if (messages.length === 0) {
                $('#chatMessages').html('<p style="text-align: center; color: #a1a1aa;">No messages yet. Start the conversation!</p>');
                return;
            }
            
            var html = '';
            messages.forEach(function(msg) {
                var isSent = msg.sender_id == <?php echo $_SESSION['user_id']; ?>;
                var messageClass = isSent ? 'message-sent' : 'message-received';
                
                html += '<div class="message-item ' + messageClass + '">';
                html += '  <div class="message-header">';
                html += '    <strong>' + escapeHtml(isSent ? 'You' : msg.sender_name) + '</strong>';
                html += '    <span style="margin-left: 10px;">' + formatDateTime(msg.sent_at) + '</span>';
                html += '  </div>';
                html += '  <div class="message-body">' + escapeHtml(msg.message) + '</div>';
                if (msg.flight_code) {
                    html += '  <div style="font-size: 12px; color: #a1a1aa; margin-top: 5px;">Flight: ' + escapeHtml(msg.flight_code) + '</div>';
                }
                html += '</div>';
            });
            
            $('#chatMessages').html(html);
            $('#chatMessages').scrollTop($('#chatMessages')[0].scrollHeight);
        }
        
        function formatDateTime(dateStr) {
            var date = new Date(dateStr);
            return date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        }
        
        function escapeHtml(text) {
            if (!text) return '';
            var map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
        }
    </script>
</body>
</html>