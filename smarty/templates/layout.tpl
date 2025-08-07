<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$pageTitle|default:"Printer Monitor"}</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom CSS -->
    <style>
        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;
            padding: 48px 0 0;
            box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
        }
        
        .sidebar-sticky {
            position: relative;
            top: 0;
            height: calc(100vh - 48px);
            padding-top: .5rem;
            overflow-x: hidden;
            overflow-y: auto;
        }
        
        .navbar-brand {
            padding-top: .75rem;
            padding-bottom: .75rem;
            font-size: 1rem;
            background-color: rgba(0, 0, 0, .25);
            box-shadow: inset -1px 0 0 rgba(0, 0, 0, .25);
        }
        
        .navbar .navbar-toggler {
            top: .25rem;
            right: 1rem;
        }
        
        .toner-bar {
            height: 20px;
        }
        
        .toner-critical {
            background-color: #dc3545 !important;
        }
        
        .toner-warning {
            background-color: #ffc107 !important;
        }
        
        .toner-ok {
            background-color: #28a745 !important;
        }
        
        .main-content {
            margin-top: 48px;
            padding: 20px;
        }
        
        .card {
            margin-bottom: 20px;
        }
        
        .card-header {
            font-weight: bold;
        }
        
        .table-hover tbody tr:hover {
            background-color: rgba(0, 0, 0, .075);
        }
        
        .btn-icon {
            margin-right: 5px;
        }
    </style>
</head>
<body>
    <header class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
        <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3" href="{$baseUrl}">Printer Monitor</a>
        <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="navbar-nav">
            <div class="nav-item text-nowrap">
                {if isset($smarty.session.user_id)}
                    <a class="nav-link px-3" href="{$logoutUrl}">Sign out</a>
                {else}
                    <a class="nav-link px-3" href="{$loginUrl}">Sign in</a>
                {/if}
            </div>
        </div>
    </header>
    
    <div class="container-fluid">
        <div class="row">
            <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="position-sticky pt-3 sidebar-sticky">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link {if $activePage == 'dashboard'}active{/if}" href="{$indexUrl}">
                                <i class="fas fa-tachometer-alt me-2"></i>
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {if $activePage == 'printers'}active{/if}" href="{$printersUrl}">
                                <i class="fas fa-print me-2"></i>
                                Printers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {if $activePage == 'templates'}active{/if}" href="{$templatesUrl}">
                                <i class="fas fa-clipboard-list me-2"></i>
                                OID Templates
                            </a>
                        </li>
                        {if isset($smarty.session.is_admin) && $smarty.session.is_admin}
                            <li class="nav-item">
                                <a class="nav-link {if $activePage == 'users'}active{/if}" href="{$usersUrl}">
                                    <i class="fas fa-users me-2"></i>
                                    Users
                                </a>
                            </li>
                        {/if}
                    </ul>
                    
                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                        <span>Tools</span>
                    </h6>
                    <ul class="nav flex-column mb-2">
                        <li class="nav-item">
                            <a class="nav-link {if $activePage == 'import'}active{/if}" href="{$importUrl}">
                                <i class="fas fa-file-import me-2"></i>
                                Import Printers
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {if $activePage == 'api'}active{/if}" href="{$apiInfoUrl}">
                                <i class="fas fa-code me-2"></i>
                                API Information
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                {if isset($pageTitle)}
                    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                        <h1 class="h2">{$pageTitle}</h1>
                        {if isset($pageActions)}
                            <div class="btn-toolbar mb-2 mb-md-0">
                                {$pageActions}
                            </div>
                        {/if}
                    </div>
                {/if}
                
                {if isset($smarty.session.flash_message)}
                    <div class="alert alert-{$smarty.session.flash_type|default:'info'} alert-dismissible fade show" role="alert">
                        {$smarty.session.flash_message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    {* Clear the flash message after displaying it *}
                    {$_SESSION.flash_message = null}
                    {$_SESSION.flash_type = null}
                {/if}
                
                {block name="content"}{/block}
            </main>
        </div>
    </div>
    
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Initialize tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    </script>
    
    {block name="scripts"}{/block}
</body>
</html>