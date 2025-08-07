<div class="container-fluid">
    <!-- Success and error messages -->
    {if isset($smarty.get.success)}
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {$smarty.get.success}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    {/if}
    
    {if isset($smarty.get.error)}
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {$smarty.get.error}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    {/if}
    
    <!-- User list card -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">User Management</h5>
            <a href="{getRelativeUrl('index.php?page=users&action=add')}" class="btn btn-primary">
                <i class="bi bi-person-plus me-1"></i> Add User
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Last Login</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {if $users|@count > 0}
                            {foreach from=$users item=user}
                                <tr>
                                    <td>{$user.username}</td>
                                    <td>{$user.email|default:"<span class='text-muted'>Not set</span>"}</td>
                                    <td>
                                        {if $user.isAdmin}
                                            <span class="badge bg-danger">Administrator</span>
                                        {else}
                                            <span class="badge bg-secondary">User</span>
                                        {/if}
                                    </td>
                                    <td>
                                        {if $user.lastLogin}
                                            {$user.lastLogin|date_format:"%Y-%m-%d %H:%M:%S"}
                                        {else}
                                            <span class="text-muted">Never</span>
                                        {/if}
                                    </td>
                                    <td>
                                        {if $user.active}
                                            <span class="badge bg-success">Active</span>
                                        {else}
                                            <span class="badge bg-danger">Inactive</span>
                                        {/if}
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{getRelativeUrl("index.php?page=users&action=edit&id={$user.userId}")}" 
                                               class="btn btn-sm btn-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            {if $user.userId != $smarty.session.user_id}
                                                <button type="button" class="btn btn-sm btn-danger" title="Delete" 
                                                        onclick="confirmDelete({$user.userId}, '{$user.username|escape:javascript}')">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            {else}
                                                <button type="button" class="btn btn-sm btn-outline-secondary" title="Cannot delete yourself" disabled>
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            {/if}
                                        </div>
                                    </td>
                                </tr>
                            {/foreach}
                        {else}
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="bi bi-people fs-1 d-block mb-2"></i>
                                        No users found. Add your first user using the button above.
                                    </div>
                                </td>
                            </tr>
                        {/if}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- User profile link -->
    <div class="d-flex justify-content-end mb-4">
        <a href="{getRelativeUrl('index.php?page=users&action=profile')}" class="btn btn-outline-primary">
            <i class="bi bi-person-circle me-1"></i> My Profile
        </a>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteConfirmModalLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to deactivate the user "<span id="userNameToDelete"></span>"?
                <p class="text-muted mt-2">
                    <small>
                        <i class="bi bi-info-circle me-1"></i>
                        Users are not deleted from the database, but marked as inactive.
                    </small>
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteButton" class="btn btn-danger">Deactivate</a>
            </div>
        </div>
    </div>
</div>

<script>
    function confirmDelete(userId, userName) {
        document.getElementById('userNameToDelete').textContent = userName;
        document.getElementById('confirmDeleteButton').href = '{getRelativeUrl("index.php?page=users&action=delete&id=")}' + userId;
        
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
        deleteModal.show();
    }
</script>