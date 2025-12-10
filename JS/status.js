// Update own online status (ping server)
if (typeof window.chatConfig !== 'undefined') {
    const updateOwnStatus = () => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'PHP/status.php', true);
        xhr.timeout = 5000;

        xhr.onload = () => {
            // No action needed on success
        };

        xhr.onerror = () => {
            console.error('Own status ping failed: network error');
        };

        xhr.ontimeout = () => {
            console.error('Own status ping timed out');
        };

        xhr.send();
    };

    updateOwnStatus();
    setInterval(updateOwnStatus, 6000); // Every 6 seconds
}

// Utility: Format last seen time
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

// Update partner status in main chat header
document.addEventListener("DOMContentLoaded", () => {
    const chatOnlineStatusText = document.getElementById("chatOnlineStatus");
    const chatHeaderImg = document.querySelector(".chat-header img");

    if (
        !chatOnlineStatusText ||
        !chatHeaderImg ||
        !window.chatConfig ||
        !window.chatConfig.chatWith ||
        window.chatConfig.isGroupChat
    ) {
        return;
    }

    const userId = window.chatConfig.chatWith;

    // Create or reuse status dot
    let dot = chatHeaderImg.nextElementSibling;
    if (!dot || !dot.classList.contains("status-dot-header")) {
        dot = document.createElement("span");
        dot.classList.add("status-dot-header", "position-absolute", "bottom-0", "start-100", "translate-middle", "rounded-circle");
        Object.assign(dot.style, {
            width: "12px",
            height: "12px",
            border: "1px solid #fff",
            backgroundColor: "grey"
        });
        const parent = chatHeaderImg.parentElement;
        parent.style.position = "relative";
        parent.appendChild(dot);
    }

    const updatePartnerStatus = () => {
        const xhr = new XMLHttpRequest();
        const url = `PHP/check_status.php?user_id=${encodeURIComponent(userId)}`;

        xhr.open('GET', url, true);
        xhr.timeout = 5000;

        xhr.onload = () => {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    const userStatus = data[userId];

                    if (userStatus) {
                        const { is_online, last_seen } = userStatus;
                        if (is_online) {
                            chatOnlineStatusText.textContent = 'Online';
                            dot.style.backgroundColor = 'green';
                        } else {
                            chatOnlineStatusText.textContent = formatLastSeen(last_seen);
                            dot.style.backgroundColor = 'grey';
                        }
                    } else {
                        // User not found → treat as offline
                        chatOnlineStatusText.textContent = 'Offline';
                        dot.style.backgroundColor = 'grey';
                    }
                } catch (e) {
                    console.warn('Invalid status response:', e);
                    chatOnlineStatusText.textContent = 'Offline';
                    dot.style.backgroundColor = 'grey';
                }
            } else {
                console.warn(`Status check failed: HTTP ${xhr.status}`);
                chatOnlineStatusText.textContent = 'Offline';
                dot.style.backgroundColor = 'grey';
            }
        };

        xhr.onerror = () => {
            console.warn('Partner status check failed: network error');
            chatOnlineStatusText.textContent = 'Offline';
            dot.style.backgroundColor = 'grey';
        };

        xhr.ontimeout = () => {
            console.warn('Partner status check timed out');
            chatOnlineStatusText.textContent = 'Offline';
            dot.style.backgroundColor = 'grey';
        };

        xhr.send();
    };

    updatePartnerStatus();
    setInterval(updatePartnerStatus, 5000); // Every 5 seconds
});

// Update multiple user statuses in chat list (sidebar)
window.updateChatListStatuses = (userIds) => {
    if (!Array.isArray(userIds) || userIds.length === 0) return;

    const url = `PHP/check_status.php?user_id=${encodeURIComponent(userIds.join(','))}`;
    const xhr = new XMLHttpRequest();

    xhr.open('GET', url, true);
    xhr.timeout = 8000;

    xhr.onload = () => {
        if (xhr.status >= 200 && xhr.status < 300) {
            try {
                const data = JSON.parse(xhr.responseText);

                userIds.forEach(id => {
                    const statusEl = document.querySelector(`.chat-item[data-id="${id}"] .chat-status`);
                    if (!statusEl) return;

                    const userStatus = data[id];
                    if (!userStatus) {
                        statusEl.textContent = 'Offline';
                        statusEl.className = 'chat-status text-muted';
                        return;
                    }

                    const { is_online, last_seen } = userStatus;
                    if (is_online) {
                        statusEl.textContent = 'Online';
                        statusEl.className = 'chat-status text-success';
                    } else {
                        statusEl.textContent = formatLastSeen(last_seen);
                        statusEl.className = 'chat-status text-muted';
                    }
                });
            } catch (e) {
                console.warn('Failed to parse chat list status response:', e);
            }
        }
    };

    xhr.onerror = () => {
        console.warn('Failed to update chat list statuses: network error');
    };

    xhr.ontimeout = () => {
        console.warn('Chat list status update timed out');
    };

    xhr.send();
};

// Start polling for chat list statuses
let chatListStatusInterval = null;

window.startChatListStatusUpdates = (userIds) => {
    if (chatListStatusInterval) {
        clearInterval(chatListStatusInterval);
    }

    if (!userIds || userIds.length === 0) return;

    window.updateChatListStatuses(userIds);

    chatListStatusInterval = setInterval(() => {
        window.updateChatListStatuses(userIds);
    }, 10000); // Every 10 seconds
};

// Clean up on page unload
window.addEventListener('beforeunload', () => {
    if (chatListStatusInterval) {
        clearInterval(chatListStatusInterval);
    }
});