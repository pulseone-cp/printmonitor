{extends file="layout.tpl"}

{block name="content"}
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">{if $isEdit}Edit{else}Add{/if} User</h6>
            <div class="dropdown no-arrow">
                <a href="/users.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left fa-sm"></i> Back to List
                </a>
            </div>
        </div>
        <div class="card-body">
            <form action="{if $isEdit}/user_edit.php?id={$user.userId}{else}/user_add.php{/if}" method="post">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" value="{$user.username|default:''}" required>
                            <div class="form-text">Enter a unique username.</div>
                        </div>
                        
                        {if !$isEdit}
                            <div class="mb-3">
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="password" name="password" required>
                                <div class="form-text">Enter a strong password.</div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="confirmPassword" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" required>
                                <div class="form-text">Confirm the password.</div>
                            </div>
                        {/if}
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="{$user.email|default:''}">
                            <div class="form-text">Enter the user's email address (optional).</div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="isAdmin" name="isAdmin" value="1" {if $user.isAdmin}checked{/if}>
                            <label class="form-check-label" for="isAdmin">Administrator</label>
                            <div class="form-text">Administrators have full access to the system.</div>
                        </div>
                        
                        {if $isEdit && $isLastAdmin && $user.isAdmin}
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i> This is the last administrator account. You cannot remove administrator privileges.
                            </div>
                        {/if}
                    </div>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> {if $isEdit}Update{else}Save{/if} User
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    {if $isEdit}
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Change Password</h6>
            </div>
            <div class="card-body">
                <form action="/user_change_password.php" method="post">
                    <input type="hidden" name="userId" value="{$user.userId}">
                    
                    <div class="mb-3">
                        <label for="newPassword" class="form-label">New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="newPassword" name="newPassword" required>
                        <div class="form-text">Enter a strong password.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirmNewPassword" class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="confirmNewPassword" name="confirmNewPassword" required>
                        <div class="form-text">Confirm the new password.</div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    {/if}
{/block}

{block name="scripts"}
    <script>
        $(document).ready(function() {
            // Password validation
            $('form').submit(function(e) {
                {if !$isEdit}
                    var password = $('#password').val();
                    var confirmPassword = $('#confirmPassword').val();
                    
                    if (password !== confirmPassword) {
                        alert('Passwords do not match.');
                        e.preventDefault();
                        return false;
                    }
                {else}
                    // For password change form
                    if ($('#newPassword').length) {
                        var newPassword = $('#newPassword').val();
                        var confirmNewPassword = $('#confirmNewPassword').val();
                        
                        if (newPassword !== confirmNewPassword) {
                            alert('New passwords do not match.');
                            e.preventDefault();
                            return false;
                        }
                    }
                {/if}
                
                return true;
            });
            
            {if $isEdit && $isLastAdmin && $user.isAdmin}
                // Prevent removing admin privileges from last admin
                $('#isAdmin').prop('disabled', true);
            {/if}
        });
    </script>
{/block}