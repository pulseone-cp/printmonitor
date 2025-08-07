<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Printer Monitor</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <style>
        body {
            background-color: #f8f9fa;
            padding-top: 40px;
            padding-bottom: 40px;
        }
        
        .setup-container {
            max-width: 800px;
            margin: 0 auto;
            background-color: #fff;
            border-radius: 5px;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            padding: 2rem;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .logo i {
            font-size: 4rem;
            color: #0d6efd;
        }
        
        .setup-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .setup-steps {
            margin-bottom: 2rem;
        }
        
        .step {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 5px;
            background-color: #f8f9fa;
        }
        
        .step.active {
            background-color: #e9ecef;
            border-left: 5px solid #0d6efd;
        }
        
        .step.completed {
            background-color: #d1e7dd;
            border-left: 5px solid #198754;
        }
        
        .step-number {
            display: inline-block;
            width: 30px;
            height: 30px;
            line-height: 30px;
            text-align: center;
            border-radius: 50%;
            background-color: #6c757d;
            color: #fff;
            margin-right: 10px;
        }
        
        .step.active .step-number {
            background-color: #0d6efd;
        }
        
        .step.completed .step-number {
            background-color: #198754;
        }
        
        .step-title {
            font-weight: bold;
            display: inline-block;
        }
        
        .step-content {
            margin-top: 1rem;
            padding-left: 40px;
        }
        
        .checklist {
            list-style-type: none;
            padding-left: 0;
        }
        
        .checklist-item {
            margin-bottom: 0.5rem;
        }
        
        .checklist-item i {
            margin-right: 10px;
        }
        
        .checklist-item.success i {
            color: #198754;
        }
        
        .checklist-item.warning i {
            color: #ffc107;
        }
        
        .checklist-item.danger i {
            color: #dc3545;
        }
        
        .setup-actions {
            text-align: right;
            margin-top: 2rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="setup-container">
            <div class="logo">
                <i class="fas fa-print"></i>
            </div>
            
            <div class="setup-header">
                <h1>Printer Monitor Setup</h1>
                <p class="text-muted">Follow the steps below to set up your Printer Monitor application.</p>
            </div>
            
            <div class="setup-steps">
                <!-- Step 1: Requirements Check -->
                <div class="step {if $currentStep == 1}active{elseif $currentStep > 1}completed{/if}">
                    <div class="step-number">1</div>
                    <div class="step-title">Requirements Check</div>
                    
                    {if $currentStep == 1}
                        <div class="step-content">
                            <p>Checking if your system meets the requirements for Printer Monitor.</p>
                            
                            <ul class="checklist">
                                <li class="checklist-item {if $requirements.php_version}success{else}danger{/if}">
                                    <i class="fas {if $requirements.php_version}fa-check{else}fa-times{/if}"></i>
                                    PHP Version: {$requirements.php_version_value} {if $requirements.php_version}(OK){else}(Required: 8.4 or higher){/if}
                                </li>
                                <li class="checklist-item {if $requirements.pdo}success{else}danger{/if}">
                                    <i class="fas {if $requirements.pdo}fa-check{else}fa-times{/if}"></i>
                                    PDO Extension {if $requirements.pdo}(OK){else}(Required){/if}
                                </li>
                                <li class="checklist-item {if $requirements.mysqli}success{else}danger{/if}">
                                    <i class="fas {if $requirements.mysqli}fa-check{else}fa-times{/if}"></i>
                                    MySQLi Extension {if $requirements.mysqli}(OK){else}(Required){/if}
                                </li>
                                <li class="checklist-item {if $requirements.db_connection}success{else}danger{/if}">
                                    <i class="fas {if $requirements.db_connection}fa-check{else}fa-times{/if}"></i>
                                    Database Connection {if $requirements.db_connection}(OK){else}(Failed){/if}
                                </li>
                                <li class="checklist-item {if $requirements.config_writable}success{else}danger{/if}">
                                    <i class="fas {if $requirements.config_writable}fa-check{else}fa-times{/if}"></i>
                                    Config Directory Writable {if $requirements.config_writable}(OK){else}(Failed){/if}
                                </li>
                            </ul>
                            
                            {if $requirements.all_passed}
                                <div class="alert alert-success mt-3">
                                    <i class="fas fa-check-circle"></i> All requirements are met!
                                </div>
                                
                                <div class="setup-actions">
                                    <a href="setup.php?step=2" class="btn btn-primary">Continue</a>
                                </div>
                            {else}
                                <div class="alert alert-danger mt-3">
                                    <i class="fas fa-exclamation-circle"></i> Some requirements are not met. Please fix the issues above before continuing.
                                </div>
                            {/if}
                        </div>
                    {/if}
                </div>
                
                <!-- Step 2: Database Configuration -->
                <div class="step {if $currentStep == 2}active{elseif $currentStep > 2}completed{/if}">
                    <div class="step-number">2</div>
                    <div class="step-title">Database Configuration</div>
                    
                    {if $currentStep == 2}
                        <div class="step-content">
                            <p>Configure your database settings and table prefix.</p>
                            
                            {if isset($prefixSaved) && $prefixSaved}
                                <div class="alert alert-success mt-3">
                                    <i class="fas fa-check-circle"></i> Table prefix saved successfully: {if $tablePrefix}<strong>{$tablePrefix}</strong>{else}<em>No prefix</em>{/if}
                                </div>
                                
                                <div class="setup-actions">
                                    <a href="setup.php?step=3" class="btn btn-primary">Continue to Next Step</a>
                                </div>
                            {else}
                                {if isset($configError)}
                                    <div class="alert alert-danger mt-3">
                                        <i class="fas fa-exclamation-circle"></i> {$configError}
                                    </div>
                                {/if}
                                <form action="setup.php" method="post">
                                    <input type="hidden" name="step" value="2">
                                    
                                    <div class="mb-3">
                                        <label for="tablePrefix" class="form-label">Table Prefix</label>
                                        <input type="text" class="form-control" id="tablePrefix" name="tablePrefix" value="{$tablePrefix|default:''}" placeholder="e.g., pm_">
                                        <div class="form-text">Optional: Add a prefix to all database tables (e.g., pm_user instead of user).</div>
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle"></i> Database connection settings are configured through environment variables:
                                        <ul>
                                            <li>DBHOST: {$dbSettings.host|default:'Not set'}</li>
                                            <li>DBUSER: {$dbSettings.user|default:'Not set'}</li>
                                            <li>DBNAME: {$dbSettings.name|default:'Not set'}</li>
                                            <li>DBPASSWORD: {if $dbSettings.password}Set{else}Not set{/if}</li>
                                        </ul>
                                        <p>If these settings are incorrect, please update your environment variables and restart the setup.</p>
                                    </div>
                                    
                                    <div class="setup-actions">
                                        <button type="submit" class="btn btn-primary">Save and Continue</button>
                                    </div>
                                </form>
                            {/if}
                        </div>
                    {/if}
                </div>
                
                <!-- Step 3: Create Tables -->
                <div class="step {if $currentStep == 3}active{elseif $currentStep > 3}completed{/if}">
                    <div class="step-number">3</div>
                    <div class="step-title">Create Database Tables</div>
                    
                    {if $currentStep == 3}
                        <div class="step-content">
                            <p>Creating database tables with prefix: {if $tablePrefix}<strong>{$tablePrefix}</strong>{else}<em>No prefix</em>{/if}</p>
                            
                            <form action="setup.php" method="post">
                                <input type="hidden" name="step" value="3">
                                
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i> This step will create all necessary database tables. If tables already exist, they will be kept as is.
                                </div>
                                
                                <div class="setup-actions">
                                    <button type="submit" class="btn btn-primary">Create Tables</button>
                                </div>
                            </form>
                            
                            {if isset($tableResults)}
                                <div class="mt-3">
                                    <h5>Table Creation Results:</h5>
                                    <ul class="checklist">
                                        {foreach $tableResults as $table => $result}
                                            <li class="checklist-item {if $result}success{else}danger{/if}">
                                                <i class="fas {if $result}fa-check{else}fa-times{/if}"></i>
                                                {$table} {if $result}(Created/Exists){else}(Failed){/if}
                                            </li>
                                        {/foreach}
                                    </ul>
                                    
                                    {if $allTablesCreated}
                                        <div class="alert alert-success mt-3">
                                            <i class="fas fa-check-circle"></i> All tables were created successfully!
                                        </div>
                                        
                                        <div class="setup-actions">
                                            <a href="setup.php?step=4" class="btn btn-primary">Continue</a>
                                        </div>
                                    {else}
                                        <div class="alert alert-danger mt-3">
                                            <i class="fas fa-exclamation-circle"></i> Some tables could not be created. Please check your database settings and try again.
                                        </div>
                                    {/if}
                                </div>
                            {/if}
                        </div>
                    {/if}
                </div>
                
                <!-- Step 4: Create Admin User -->
                <div class="step {if $currentStep == 4}active{elseif $currentStep > 4}completed{/if}">
                    <div class="step-number">4</div>
                    <div class="step-title">Create Admin User</div>
                    
                    {if $currentStep == 4}
                        <div class="step-content">
                            <p>Create an administrator account for the application.</p>
                            
                            <form action="setup.php" method="post">
                                <input type="hidden" name="step" value="4">
                                
                                <div class="mb-3">
                                    <label for="adminUsername" class="form-label">Admin Username</label>
                                    <input type="text" class="form-control" id="adminUsername" name="adminUsername" value="admin" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="adminEmail" class="form-label">Admin Email</label>
                                    <input type="email" class="form-control" id="adminEmail" name="adminEmail" value="admin@example.com">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="adminPassword" class="form-label">Admin Password</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="adminPassword" name="adminPassword" value="{$randomPassword|default:''}" required>
                                        <button class="btn btn-outline-secondary" type="button" id="generatePassword">Generate</button>
                                    </div>
                                    <div class="form-text">Password will be hashed before storing in the database.</div>
                                </div>
                                
                                <div class="setup-actions">
                                    <button type="submit" class="btn btn-primary">Create Admin User</button>
                                </div>
                            </form>
                            
                            {if isset($adminCreated) && $adminCreated}
                                <div class="alert alert-success mt-3">
                                    <i class="fas fa-check-circle"></i> Admin user created successfully!
                                </div>
                                
                                <div class="setup-actions">
                                    <a href="setup.php?step=5" class="btn btn-primary">Continue</a>
                                </div>
                            {elseif isset($adminError)}
                                <div class="alert alert-danger mt-3">
                                    <i class="fas fa-exclamation-circle"></i> Error creating admin user: {$adminError}
                                </div>
                            {/if}
                        </div>
                    {/if}
                </div>
                
                <!-- Step 5: Finalize Setup -->
                <div class="step {if $currentStep == 5}active{elseif $currentStep > 5}completed{/if}">
                    <div class="step-number">5</div>
                    <div class="step-title">Finalize Setup</div>
                    
                    {if $currentStep == 5}
                        <div class="step-content">
                            <p>Complete the setup process and start using Printer Monitor.</p>
                            
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> The following actions will be performed:
                                <ul>
                                    <li>Create default OID templates</li>
                                    <li>Mark the setup as complete</li>
                                    <li>Secure the configuration file</li>
                                </ul>
                            </div>
                            
                            <form action="setup.php" method="post">
                                <input type="hidden" name="step" value="5">
                                
                                <div class="setup-actions">
                                    <button type="submit" class="btn btn-primary">Complete Setup</button>
                                </div>
                            </form>
                            
                            {if isset($setupCompleted) && $setupCompleted}
                                <div class="alert alert-success mt-3">
                                    <i class="fas fa-check-circle"></i> Setup completed successfully!
                                </div>
                                
                                <div class="mt-4 text-center">
                                    <h4>Setup Summary</h4>
                                    <ul class="list-group">
                                        <li class="list-group-item">Table Prefix: {if $tablePrefix}<strong>{$tablePrefix}</strong>{else}<em>No prefix</em>{/if}</li>
                                        <li class="list-group-item">Admin Username: <strong>{$adminUsername|default:'admin'}</strong></li>
                                        <li class="list-group-item">Admin Password: <strong>{$adminPassword|default:'(Generated password)'}</strong></li>
                                    </ul>
                                    <div class="alert alert-warning mt-3">
                                        <i class="fas fa-exclamation-triangle"></i> Please save this information in a secure location!
                                    </div>
                                </div>
                                
                                <div class="setup-actions">
                                    <a href="index.php" class="btn btn-success">Go to Dashboard</a>
                                </div>
                            {/if}
                        </div>
                    {/if}
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Password generator
            const generatePasswordBtn = document.getElementById('generatePassword');
            const adminPasswordInput = document.getElementById('adminPassword');
            
            if (generatePasswordBtn && adminPasswordInput) {
                generatePasswordBtn.addEventListener('click', function() {
                    // Generate a random password (16 characters)
                    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*()';
                    let password = '';
                    for (let i = 0; i < 16; i++) {
                        password += chars.charAt(Math.floor(Math.random() * chars.length));
                    }
                    adminPasswordInput.value = password;
                });
            }
        });
    </script>
</body>
</html>