{extends file="layout.tpl"}

{block name="content"}
    <!-- User List -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">User List</h6>
            <div class="dropdown no-arrow">
                <a class="btn btn-primary btn-sm" href="/user_add.php">
                    <i class="fas fa-plus fa-sm"></i> Add User
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="usersTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Last Login</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $users as $user}
                            <tr>
                                <td>{$user.username}</td>
                                <td>{$user.email}</td>
                                <td>
                                    {if $user.isAdmin}
                                        <span class="badge bg-danger">Administrator</span>
                                    {else}
                                        <span class="badge bg-primary">User</span>
                                    {/if}
                                </td>
                                <td>
                                    {if $user.lastLogin}
                                        {$user.lastLogin|date_format:"%Y-%m-%d %H:%M:%S"}
                                    {else}
                                        <span class="text-muted">Never</span>
                                    {/if}
                                </td>
                                <td>{$user.createdAt|date_format:"%Y-%m-%d %H:%M:%S"}</td>
                                <td>
                                    <div class="btn-group">
                                        <a href="/user_edit.php?id={$user.userId}" class="btn btn-info btn-sm" data-bs-toggle="tooltip" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        {if $user.userId != $currentUserId}
                                            <a href="/user_delete.php?id={$user.userId}" class="btn btn-danger btn-sm" data-bs-toggle="tooltip" title="Delete" onclick="return confirm('Are you sure you want to delete this user?');">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        {else}
                                            <button class="btn btn-secondary btn-sm" disabled data-bs-toggle="tooltip" title="Cannot delete yourself">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        {/if}
                                    </div>
                                </td>
                            </tr>
                        {foreachelse}
                            <tr>
                                <td colspan="6" class="text-center">No users found. <a href="/user_add.php">Add a user</a>.</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Current User Information -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Your Account</h6>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <th>Username:</th>
                            <td>{$currentUser.username}</td>
                        </tr>
                        <tr>
                            <th>Email:</th>
                            <td>{$currentUser.email}</td>
                        </tr>
                        <tr>
                            <th>Role:</th>
                            <td>
                                {if $currentUser.isAdmin}
                                    <span class="badge bg-danger">Administrator</span>
                                {else}
                                    <span class="badge bg-primary">User</span>
                                {/if}
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <table class="table table-borderless">
                        <tr>
                            <th>Last Login:</th>
                            <td>
                                {if $currentUser.lastLogin}
                                    {$currentUser.lastLogin|date_format:"%Y-%m-%d %H:%M:%S"}
                                {else}
                                    <span class="text-muted">Never</span>
                                {/if}
                            </td>
                        </tr>
                        <tr>
                            <th>Account Created:</th>
                            <td>{$currentUser.createdAt|date_format:"%Y-%m-%d %H:%M:%S"}</td>
                        </tr>
                        <tr>
                            <th>Actions:</th>
                            <td>
                                <a href="/user_edit.php?id={$currentUser.userId}" class="btn btn-info btn-sm">
                                    <i class="fas fa-edit"></i> Edit Profile
                                </a>
                                <a href="/change_password.php" class="btn btn-warning btn-sm">
                                    <i class="fas fa-key"></i> Change Password
                                </a>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
{/block}

{block name="scripts"}
    <script>
        $(document).ready(function() {
            $('#usersTable').DataTable({
                "order": [[0, "asc"]]
            });
        });
    </script>
{/block}