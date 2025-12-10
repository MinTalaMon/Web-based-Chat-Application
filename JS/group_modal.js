document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('createGroupForm');
    const fileInput = document.getElementById('groupFileInput');
    const preview = document.getElementById('groupPreview');
    const errorContainer = document.getElementById('groupError'); // ← Add this in your HTML

    if (!form || !fileInput || !preview) return;

    // Image preview on file selection
    fileInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (event) => {
                preview.src = event.target.result;
            };
            reader.readAsDataURL(file);
        }
    });

    // Form submission
    form.addEventListener('submit', (e) => {
        e.preventDefault();

        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn ? submitBtn.textContent : 'Create Group';

        // Clear previous error
        if (errorContainer) {
            errorContainer.style.display = 'none';
            errorContainer.textContent = '';
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Creating...';
        }

        const formData = new FormData(form);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'PHP/create_group.php', true);
        xhr.timeout = 15000; // 15 seconds timeout

        xhr.onload = () => {
            // Restore button state
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }

            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);

                    if (data.success) {
                        // Update CSRF token globally
                        if (data.csrf_token) {
                            document.querySelectorAll('input[name="csrf"]').forEach(input => {
                                input.value = data.csrf_token;
                            });
                            if (window.chatConfig) {
                                window.chatConfig.csrf = data.csrf_token;
                            }
                        }

                        // Reset form and preview
                        form.reset();
                        preview.src = 'uploads/group_default.png';

                        // Refresh chat list
                        if (window.chatListLoader && typeof window.chatListLoader.load === 'function') {
                            window.chatListLoader.load();
                        }

                        // Close modal
                        const modalEl = document.getElementById('createGroupModal');
                        if (modalEl) {
                            const modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();
                        }
                    } else {
                        // Show error inside modal
                        if (errorContainer && data.error) {
                            errorContainer.textContent = data.error;
                            errorContainer.style.display = 'block';
                        } else {
                            if (errorContainer) {
                                errorContainer.textContent = 'Failed to create group. Please try again.';
                                errorContainer.style.display = 'block';
                            }
                        }
                    }
                } catch (e) {
                    console.error('Invalid JSON response:', e);
                    if (errorContainer) {
                        errorContainer.textContent = 'Unexpected server response. Please try again.';
                        errorContainer.style.display = 'block';
                    }
                }
            } else {
                // HTTP error (e.g., 500, 404)
                if (errorContainer) {
                    errorContainer.textContent = `Server error (${xhr.status}). Please try again later.`;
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
                errorContainer.textContent = 'Network error. Please check your connection and try again.';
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