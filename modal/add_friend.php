<div class="modal fade" id="addFriendModal" tabindex="-1" aria-labelledby="addFriendModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="addFriendForm">
        <div class="modal-header">
          <h5 class="modal-title" id="addFriendModalLabel">Add Friend</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body text-dark">
          <div class="mb-3">
            <label class="form-label">Friend's Username</label>
            <input 
              type="text" 
              name="friend_username" 
              class="form-control" 
              placeholder="Enter username" 
              required 
              autocomplete="off"
            >
            <div class="form-text">Add Friend Username </div>
            <div id="addFriendError" class="text-danger mt-2" style="display: none; font-size: 0.875em;"></div>
          </div>
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
        </div>

        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Add Friend</button>
        </div>
      </form>
    </div>
  </div>
</div>