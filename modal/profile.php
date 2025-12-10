<div class="modal fade" id="profileModal" tabindex="-1" aria-labelledby="profileModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="profileForm" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title" id="profileModalLabel">Profile</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body text-dark">
          <div class="mb-3 text-center">
            <img src="<?= htmlspecialchars($user['profile_picture'] ?? 'uploads/default.png') ?>"
                 id="profilePreview"
                 class="rounded-circle"
                 style="width:80px;height:80px;object-fit:cover;"
                 onerror="this.src='uploads/default.png'">
          </div>

          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Profile Picture</label>
            <input type="file" name="profile_picture" class="form-control" accept="image/*" id="profileFileInput" required>
            <div class="form-text">Max file size: 2MB. Allowed formats: JPG, PNG, GIF</div>
          </div>
          <div id="profileError" style="color: red;display: none;"></div>
          <input type="hidden" name="csrf" value="<?= $_SESSION['csrf_token'] ?>">
        </div>
      
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>