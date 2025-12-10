class MessageSender {
    constructor(config) {
        this.config = config;
        this.messageInput = document.getElementById('messageInput');
        this.sendBtn = document.getElementById('sendBtn');
        this.bindEvents();
    }

    sendMessage() {
        const msg = this.messageInput?.value.trim();
        if (!msg) return;

        const formData = new FormData();
        formData.append('csrf_token', this.config.csrf);
        if (this.config.isGroupChat) {
            formData.append('group_id', this.config.groupId);
        } else {
            formData.append('receiver_id', this.config.chatWith);
        }
        formData.append('message', msg);

        // Disable button and show spinner
        this.sendBtn.disabled = true;
        this.sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'PHP/send_message.php', true);

        const resetButton = () => {
            if (this.sendBtn){
                this.sendBtn.disabled = false;
                this.sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
            }
        };

        xhr.onload = () => {
            resetButton();
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    if (data.success) {
                        if (this.messageInput) this.messageInput.value = '';
                        // Refresh messages and chat list
                        if (window.messageLoader && typeof window.messageLoader.load === 'function') {
                            window.messageLoader.load();
                        }
                        if (window.chatListLoader && typeof window.chatListLoader.load === 'function') {
                            window.chatListLoader.load();
                        }
                    } else {
                        this.showError(data.error || 'Failed to send message');
                    }
                } catch (e) {
                    console.error('Invalid JSON response:', e);
                    this.showError('Unexpected server response.');
                }
            } else if (xhr.status === 401) {
                this.showError('Session expired. Please log in again.');
            } else {
                this.showError('Failed to send. Server error.');
            }
        };

        xhr.onerror = () => {
            resetButton();
            console.error('Network error while sending message');
            this.showError('Failed to send. Check your connection.');
        };

        xhr.onabort = () => {
            resetButton();
            console.warn('Message send request was aborted');
        };

        xhr.ontimeout = () => {
            resetButton();
            console.error('Message send request timed out');
            this.showError('Request timed out. Please try again.');
        };

        xhr.send(formData);
    }

    showError(message) {
        const errorDiv = document.getElementById('messageError');
        if (errorDiv) {
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
            setTimeout(() => {
                errorDiv.style.display = 'none';
            }, 5000);
        } else {
            alert('Error: ' + message);
        }
    }

    bindEvents() {
        this.sendBtn?.addEventListener('click', (e) => {
            e.preventDefault();
            this.sendMessage();
        });

        this.messageInput?.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                this.sendMessage();
            }
        });
    }
}

if (typeof window.chatConfig !== 'undefined') {
    window.messageSender = new MessageSender(window.chatConfig);
}