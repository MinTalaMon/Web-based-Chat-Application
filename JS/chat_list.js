document.addEventListener("DOMContentLoaded", () => {
    const chatList = document.getElementById("chatList");
    if (!chatList) return;

    let friendElements = {};

    function formatLastSeen(lastSeenStr) {
        if (!lastSeenStr) return 'Last seen long ago';
        const lastSeen = new Date(lastSeenStr);
        const now = new Date();
        const diffMs = now - lastSeen;
        const diffSec = Math.floor(diffMs / 1000);
        const diffMin = Math.floor(diffSec / 60);
        const diffHrs = Math.floor(diffMin / 60);

        if (diffSec < 60) return 'Last seen just now';
        if (diffMin < 60) return `Last seen ${diffMin} min ago`;
        if (diffHrs < 24) return `Last seen ${diffHrs} hr ago`;
        return `Last seen ${lastSeen.toLocaleDateString()}`;
    }

    function renderChatList(chatItems) {
        chatList.innerHTML = '';

        if (!chatItems || chatItems.length === 0) {
            chatList.innerHTML = `
                <div class="p-3 text-center">
                    <i class="fas fa-user-friends fa-2x text-muted mb-2"></i>
                    <p class="text-muted mb-0">No friends or groups yet</p>
                    <small class="text-muted">Add a friend to start chatting!</small>
                </div>
            `;
            friendElements = {};
            return;
        }

        friendElements = {};

        chatItems.forEach(item => {
            const isUser = item.type === 'user';
            const picture = item.picture || (isUser ? 'uploads/default.png' : 'uploads/group_default.png');

            const div = document.createElement('a');
            div.href = isUser 
                ? `?user_id=${item.id}` 
                : `?group_id=${item.id}`;
            div.className = 'chat-item list-group-item list-group-item-action p-2 border-bottom d-flex align-items-center text-decoration-none';
            div.dataset.type = item.type;
            div.dataset.id = item.id;

            let statusHtml = '';
            if (isUser) {
                statusHtml = `
                    <div class="d-flex align-items-center mt-1">
                        <span class="status-dot rounded-circle me-1" style="width:8px;height:8px;background-color:grey;"></span>
                        <small class="chat-status text-muted">Loading...</small>
                    </div>
                `;
            } else {
                const count = item.member_count || 0;
                const memberText = count === 1 ? '1 member' : `${count} members`;
                statusHtml = `<small class="text-muted mt-1">${memberText}</small>`;
            }

            div.innerHTML = `
                <div class="position-relative me-2">
                    <img src="${picture}"
                         alt="${item.name}"
                         class="rounded-circle"
                         style="width:35px;height:35px;object-fit:cover;"
                         onerror="this.src='${isUser ? 'uploads/default.png' : 'uploads/group_default.png'}'">
                </div>
                <div class="flex-grow-1">
                    <div class="fw-bold text-dark">${item.name}</div>
                    ${statusHtml}
                </div>
            `;

            chatList.appendChild(div);

            if (isUser) {
                friendElements[item.id] = {
                    dot: div.querySelector('.status-dot'),
                    text: div.querySelector('.chat-status')
                };
            }
        });
    }

    // Load chat list using XMLHttpRequest
    function loadChatList() {
        const xhr = new XMLHttpRequest();
        xhr.open('GET', 'PHP/get_chatlist.php', true);
        xhr.setRequestHeader('Content-Type', 'application/json');

        xhr.onload = function () {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    if (data.success) {
                        renderChatList(data.chat_list);
                    } else {
                        throw new Error(data.error || 'Unknown error');
                    }
                } catch (err) {
                    console.error('Invalid JSON response:', err);
                    showError('Failed to load chats. Please reload.');
                }
            } else if (xhr.status === 401) {
                showError('Session expired. Please log in again.');
            } else {
                showError('Failed to load chats. Please reload.');
            }
        };

        xhr.onerror = function () {
            console.error('Network error while loading chat list');
            showError('Failed to load chats. Please reload.');
        };

        xhr.send();
    }

    // Update friend statuses using XMLHttpRequest
    function updateFriendStatus() {
        const userIds = Object.keys(friendElements).map(Number).filter(id => id > 0);
        if (userIds.length === 0) return;

        const url = `PHP/check_status.php?user_id=${userIds.join(',')}`;
        const xhr = new XMLHttpRequest();
        xhr.open('GET', url, true);

        xhr.onload = function () {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    if (typeof data !== 'object') return;

                    userIds.forEach(uid => {
                        const elements = friendElements[uid];
                        if (!elements) return;

                        const userStatus = data[uid];
                        if (!userStatus) {
                            elements.dot.style.backgroundColor = 'grey';
                            elements.text.textContent = 'Offline';
                            elements.text.className = 'chat-status text-muted';
                            return;
                        }

                        const { is_online, last_seen } = userStatus;
                        if (is_online) {
                            elements.dot.style.backgroundColor = 'green';
                            elements.text.textContent = 'Online';
                            elements.text.className = 'chat-status text-success';
                        } else {
                            elements.dot.style.backgroundColor = 'grey';
                            elements.text.textContent = formatLastSeen(last_seen);
                            elements.text.className = 'chat-status text-muted';
                        }
                    });
                } catch (err) {
                    console.error('Error parsing status update:', err);
                }
            }
        };

        xhr.onerror = function () {
            // Silent fail for status updates
        };

        xhr.send();
    }

    function showError(message) {
        chatList.innerHTML = `<p class="text-danger px-2 py-3">${message}</p>`;
    }

    // Initial load
    loadChatList();

    // Polling
    setInterval(loadChatList, 60000);      // Full reload every 60s
    setInterval(updateFriendStatus, 5000); // Status update every 5s
});