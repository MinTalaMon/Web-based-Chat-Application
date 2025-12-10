<div class="modal fade" id="createGroupModal" tabindex="-1" aria-labelledby="createGroupModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="createGroupForm" enctype="multipart/form-data">
        <div class="modal-header">
          <h5 class="modal-title" id="createGroupModalLabel">Create Group</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body text-dark">
          <div class="mb-3">
            <label class="form-label">Group Name</label>
            <input type="text" name="group_name" class="form-control" required>
            <div class="form-text">Maximum 50 characters</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Invite Friends (comma separated usernames)</label>
            <input type="text" name="members" class="form-control" placeholder="friend1, friend2" required>
            <div class="form-text">Case-sensitive usernames only</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Group Picture</label>
            <input type="file" name="group_avatar" class="form-control" accept="image/*" id="groupFileInput" required>
            <img id="groupPreview" src="uploads/group_default.png" class="rounded mt-2" style="width:80px;height:80px;object-fit:cover;" required>
            <div class="form-text">Max size: 2MB. JPG, PNG, GIF only</div>
          </div>
          <div id="groupError" style="color: red; display: none;"></div>
          <input type="hidden" name="csrf" value="<?= $_SESSION['csrf_token'] ?>">
        </div>

        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Create</button>
        </div>
      </form>
    </div>
  </div>
</div>