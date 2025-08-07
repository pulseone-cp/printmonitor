<div class="container-fluid">
    <!-- Back button -->
    <div class="mb-3">
        <a href="{getRelativeUrl('index.php')}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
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
    
    <div class="row">
        <!-- User information card -->
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">User Information</h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="avatar-placeholder mb-3">
                            <i class="bi bi-person-circle" style="font-size: 5rem; color: #6c757d;"></i>
                        </div>
                        <h4>{$user.username}</h4>
                        <p class="text-muted">
                            {if $user.isAdmin}
                                <span class="badge bg-danger">Administrator</span>
                            {else}
                                <span class="badge bg-secondary">User</span>
                            {/if}
                        </p>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted">Email</label>
                        <p>{$user.email|default:"<span class='text-muted'>Not set</span>"}</p>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted">User ID</label>
                        <p>{$user.userId}</p>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted">Account Created</label>
                        <p>{$user.created|date_format:"%Y-%m-%d %H:%M:%S"}</p>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label text-muted">Last Login</label>
                        <p>
                            {if $user.lastLogin}
                                {$user.lastLogin|date_format:"%Y-%m-%d %H:%M:%S"}
                            {else}
                                <span class="text-muted">Never</span>
                            {/if}
                        </p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Change password card -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Change Password</h5>
                </div>
                <div class="card-body">
                    <form method="post" action="{getRelativeUrl('index.php?page=users&action=profile')}" id="passwordForm">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Current Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="current_password" name="current_password" required>
                                <button class="btn btn-outline-secondary" type="button" id="toggleCurrentPassword">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Enter your current password to verify your identity.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_password" class="form-label">New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="new_password" name="new_password" required>
                                <button class="btn btn-outline-secondary" type="button" id="toggleNewPassword">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Password should be at least 8 characters long and include letters, numbers, and special characters.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                <button class="btn btn-outline-secondary" type="button" id="toggleConfirmPassword">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text">Re-enter your new password to confirm.</div>
                        </div>
                        
                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">Change Password</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Password security tips -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">Password Security Tips</h5>
                </div>
                <div class="card-body">
                    <ul class="mb-0">
                        <li>Use a minimum of 8 characters</li>
                        <li>Include at least one uppercase letter (A-Z)</li>
                        <li>Include at least one lowercase letter (a-z)</li>
                        <li>Include at least one number (0-9)</li>
                        <li>Include at least one special character (!@#$%^&*)</li>
                        <li>Avoid using personal information like your name or birthdate</li>
                        <li>Don't reuse passwords from other websites</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Toggle password visibility functions
    function setupPasswordToggle(inputId, buttonId) {
        document.getElementById(buttonId).addEventListener('click', function() {
            const passwordInput = document.getElementById(inputId);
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
    }
    
    // Setup toggle for all password fields
    setupPasswordToggle('current_password', 'toggleCurrentPassword');
    setupPasswordToggle('new_password', 'toggleNewPassword');
    setupPasswordToggle('confirm_password', 'toggleConfirmPassword');
    
    // Form validation
    document.getElementById('passwordForm').addEventListener('submit', function(event) {
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (newPassword !== confirmPassword) {
            event.preventDefault();
            alert('New passwords do not match. Please try again.');
        }
    });
</script>