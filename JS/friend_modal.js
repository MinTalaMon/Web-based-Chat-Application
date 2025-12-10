document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('addFriendForm');
    if (!form) return;

    const errorContainer = document.getElementById('addFriendError');
    const usernameInput = form.querySelector('input[name="friend_username"]');
    const modal = document.getElementById('addFriendModal');

    // Clear error on input
    usernameInput?.addEventListener('input', () => {
        if (errorContainer) {
            errorContainer.style.display = 'none';
        }
    });

    // Clear error and reset form when modal opens
    modal?.addEventListener('show.bs.modal', () => {
        if (errorContainer) {
            errorContainer.style.display = 'none';
        }
        form.reset();
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();

        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn ? submitBtn.textContent : 'Add Friend';

        if (errorContainer) {
            errorContainer.style.display = 'none';
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Adding...';
        }

        const formData = new FormData(form);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'PHP/add_friend.php', true);
        xhr.timeout = 10000; // 10 seconds timeout

        xhr.onload = () => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }

            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);

                    if (data.success) {
                        // Close modal on success
                        if (modal) {
                            const modalInstance = bootstrap.Modal.getInstance(modal);
                            if (modalInstance) modalInstance.hide();
                        }
                    } else {
                        // Show error inside modal
                        if (errorContainer && data.error) {
                            errorContainer.textContent = data.error;
                            errorContainer.style.display = 'block';
                        }
                    }
                } catch (e) {
                    // Invalid JSON
                    if (errorContainer) {
                        errorContainer.textContent = 'Unexpected server response. Please try again.';
                        errorContainer.style.display = 'block';
                    }
                }
            } else {
                // HTTP error (e.g., 500, 404)
                if (errorContainer) {
                    errorContainer.textContent = 'Server error. Please try again later.';
                    errorContainer.style.display = 'block';
                }
            }
        };

        xhr.onerror = () => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
            if (errorContainer) {
                errorContainer.textContent = 'Unable to reach server. Please check your connection and try again.';
                errorContainer.style.display = 'block';
            }
        };

        xhr.ontimeout = () => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
            if (errorContainer) {
                errorContainer.textContent = 'Request timed out. Please try again.';
                errorContainer.style.display = 'block';
            }
        };

        xhr.send(formData);
    });
});