<div class="container-fluid">
    <!-- Back button -->
    <div class="mb-3">
        <a href="{getRelativeUrl('index.php?page=users')}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Users
        </a>
    </div>
    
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
    
    <!-- Edit user card -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Edit User: {$user.username}</h5>
        </div>
        <div class="card-body">
            <form method="post" action="{getRelativeUrl("index.php?page=users&action=edit&id={$user.userId}")}">
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" value="{$user.username}" disabled>
                    <div class="form-text">Username cannot be changed.</div>
                </div>
                
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" value="{$user.email}">
                    <div class="form-text">Optional email address for the user.</div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">New Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="password">
                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="form-text">Leave empty to keep the current password.</div>
                </div>
                
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="is_admin" name="is_admin" value="1" {if $user.isAdmin}checked{/if}>
                    <label class="form-check-label" for="is_admin">Administrator</label>
                    <div class="form-text">Administrators have full access to all features, including user management.</div>
                </div>
                
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="active" name="active" value="1" {if $user.active}checked{/if}>
                    <label class="form-check-label" for="active">Active</label>
                    <div class="form-text">Inactive users cannot log in to the system.</div>
                </div>
                
                <div class="d-flex justify-content-end">
                    <a href="{getRelativeUrl('index.php?page=users')}" class="btn btn-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- User information card -->
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="mb-0">User Information</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>User ID:</strong> {$user.userId}</p>
                    <p><strong>Created:</strong> {$user.created|date_format:"%Y-%m-%d %H:%M:%S"}</p>
                </div>
                <div class="col-md-6">
                    <p>
                        <strong>Last Login:</strong> 
                        {if $user.lastLogin}
                            {$user.lastLogin|date_format:"%Y-%m-%d %H:%M:%S"}
                        {else}
                            <span class="text-muted">Never</span>
                        {/if}
                    </p>
                    <p>
                        <strong>Status:</strong> 
                        {if $user.active}
                            <span class="badge bg-success">Active</span>
                        {else}
                            <span class="badge bg-danger">Inactive</span>
                        {/if}
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Toggle password visibility
    document.getElementById('togglePassword').addEventListener('click', function() {
        const passwordInput = document.getElementById('password');
        const icon = this.querySelector('i');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    });
</script>