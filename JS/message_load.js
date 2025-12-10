class MessageLoader {
    constructor(config) {
        this.config = config;
        this.lastMessageId = 0;
        this.chatMessages = document.getElementById('chatMessages');
        this.isLoading = false;
    }

    load(initial = false) {
        // Early exits
        if (!this.config.chatWith && !this.config.groupId) return;
        if (!this.chatMessages) return;
        if (this.isLoading) return;

        this.isLoading = true;

        // Build query parameters
        const params = new URLSearchParams({
            last_id: this.lastMessageId
        });

        if (this.config.isGroupChat) {
            params.set('group_id', this.config.groupId);
        } else {
            params.set('user_id', this.config.chatWith);
        }

        const url = `PHP/get_message.php?${params.toString()}`;

        const xhr = new XMLHttpRequest();
        xhr.open('GET', url, true);
        xhr.timeout = 10000; // 10 seconds timeout

        // Helper to safely reset loading state
        const done = () => {
            this.isLoading = false;
        };

        xhr.onload = () => {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);

                    if (data.error) {
                        console.error('Message load error:', data.error);
                        done();
                        return;
                    }

                    let hasNewMessages = false;
                    if (Array.isArray(data.messages)) {
                        data.messages.forEach(msg => {
                            if (msg.id <= this.lastMessageId) return;

                            const isSent = msg.sender_id == this.config.userId;
                            const div = document.createElement('div');
                            div.className = `message ${isSent ? 'sent' : 'received'}`;
                            div.dataset.messageId = msg.id;

                            const avatar = msg.profile_picture || 'uploads/default.png';
                            let content = `<img src="${this.escapeHtml(avatar)}" class="avatar" onerror="this.src='uploads/default.png'">`;

                            // Show sender name only in group chats for received messages
                            if (this.config.isGroupChat && !isSent && msg.username) {
                                content += `<div class="sender-name">${this.escapeHtml(msg.username)}</div>`;
                            }

                            content += `
                            <div class="message-content">
                                ${this.escapeHtml(msg.message)}
                                <br>
                                <small class="text-muted">${this.escapeHtml(msg.time)}</small>
                            </div>
                            `;

                            div.innerHTML = content;
                            this.chatMessages.appendChild(div);
                            this.lastMessageId = Math.max(this.lastMessageId, msg.id);
                            hasNewMessages = true;
                        });
                    }

                    // Auto-scroll to bottom if it's initial load or new messages arrived
                    if ((initial || hasNewMessages) && this.chatMessages.scrollHeight > this.chatMessages.clientHeight) {
                        this.chatMessages.scrollTop = this.chatMessages.scrollHeight;
                    }
                } catch (e) {
                    console.error('Failed to parse message response:', e);
                }
            } else {
                console.error(`Failed to load messages: HTTP ${xhr.status}`);
            }
            done();
        };

        xhr.onerror = () => {
            console.error('Network error while loading messages');
            done();
        };

        xhr.ontimeout = () => {
            console.error('Message load request timed out');
            done();
        };

        xhr.onabort = () => {
            console.warn('Message load request was aborted');
            done();
        };

        xhr.send();
    }

    // Prevent XSS by escaping HTML
    escapeHtml(text) {
        if (typeof text !== 'string') return '';
        const map = {
            '&': '&amp;',
            '<': '<',
            '>': '>',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
}

// Initialize message loader if config is available
if (typeof window.chatConfig !== 'undefined') {
    window.messageLoader = new MessageLoader(window.chatConfig);

    if (window.chatConfig.chatWith || window.chatConfig.groupId) {
        window.messageLoader.load(true); // Initial load
        // Poll for new messages every 5 seconds
        setInterval(() => {
            if (window.messageLoader) {
                window.messageLoader.load();
            }
        }, 5000);
    }
}