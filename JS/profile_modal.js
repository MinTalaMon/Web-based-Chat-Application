document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('profileForm');
    const fileInput = document.getElementById('profileFileInput');
    const preview = document.getElementById('profilePreview');
    const errorContainer = document.getElementById('profileError');

    if (!form || !fileInput || !preview) return;

    // Image preview on file select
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
        const originalText = submitBtn ? submitBtn.textContent : 'Update Profile';

        // Clear previous error
        if (errorContainer) {
            errorContainer.style.display = 'none';
            errorContainer.textContent = '';
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Updating...';
        }

        const formData = new FormData(form);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'PHP/update_profile.php', true);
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
                        // Update profile picture in preview and sidebar
                        if (data.profile_picture) {
                            preview.src = data.profile_picture + '?t=' + Date.now(); // bust cache

                            const sidebarImg = document.querySelector('.sidebar-header img');
                            if (sidebarImg) {
                                sidebarImg.src = data.profile_picture + '?t=' + Date.now();
                            }
                        }

                        // Update CSRF token everywhere
                        if (data.csrf_token) {
                            document.querySelectorAll('input[name="csrf"]').forEach(input => {
                                input.value = data.csrf_token;
                            });
                            if (window.chatConfig) {
                                window.chatConfig.csrf = data.csrf_token;
                            }
                        }

                        // Close modal on success
                        const modalEl = document.getElementById('profileModal');
                        if (modalEl) {
                            const modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();
                        }

                        // Optional: show success message inside modal or elsewhere
                        // For now, we assume closing modal = success
                    } else {
                        // Show error inside modal
                        if (errorContainer && data.error) {
                            errorContainer.textContent = data.error;
                            errorContainer.style.display = 'block';
                        } else {
                            // Fallback if no error container
                            if (errorContainer) {
                                errorContainer.textContent = 'Failed to update profile. Please try again.';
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