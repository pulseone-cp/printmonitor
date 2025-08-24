<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$pageTitle|default:'Printer Monitor'}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.7/css/bootstrap.min.css" />

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.13.1/font/bootstrap-icons.min.css"/>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"  />

    <style>
        body {
            font-size: .875rem;
        }
        
        .feather {
            width: 16px;
            height: 16px;
        }
        
        .sidebar {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 100;
            padding: 48px 0 0;
            box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
        }
        
        @media (max-width: 767.98px) {
            .sidebar {
                top: 5rem;
            }
        }
        
        .sidebar-sticky {
            height: calc(100vh - 48px);
            overflow-x: hidden;
            overflow-y: auto;
        }
        
        .sidebar .nav-link {
            font-weight: 500;
            color: #333;
        }
        
        .sidebar .nav-link.active {
            color: #2470dc;
        }
        
        .sidebar .nav-link:hover {
            color: #007bff;
        }
        
        .sidebar .nav-link .feather {
            margin-right: 4px;
            color: #727272;
        }
        
        .sidebar .nav-link.active .feather {
            color: inherit;
        }
        
        .navbar-brand {
            padding-top: .75rem;
            padding-bottom: .75rem;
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
        
        .card-dashboard {
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .card-dashboard:hover {
            transform: translateY(-5px);
        }
        /* Chart loading spinner overlay */
        .chart-container { position: relative; }
        .chart-spinner {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }
        .chart-spinner .fa-spinner { font-size: 1.75rem; color: #6c757d; }
    </style>
</head>
<body>
    <header class="navbar navbar-dark sticky-top bg-dark flex-md-nowrap p-0 shadow">
        <a class="navbar-brand col-md-3 col-lg-2 me-0 px-3 fs-6" href="{getRelativeUrl('index.php')}">Printer Monitor</a>
        <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu" aria-controls="sidebarMenu" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="w-100"></div>
        <div class="navbar-nav">
            <div class="nav-item text-nowrap d-flex align-items-center">
                <span class="nav-link px-3 text-white">Welcome, {$username}</span>
                <a class="nav-link px-3" href="{getRelativeUrl('index.php?logout=1')}">Sign out</a>
            </div>
        </div>
    </header>
    
    <div class="container-fluid">
        <div class="row">
            <nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
                <div class="position-sticky pt-3 sidebar-sticky">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link {if $page == 'dashboard'}active{/if}" href="{getRelativeUrl('index.php')}">
                                <i class="bi bi-speedometer2 me-2"></i>
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {if $page == 'printers'}active{/if}" href="{getRelativeUrl('index.php?page=printers')}">
                                <i class="bi bi-printer me-2"></i>
                                Printers
                            </a>
                        </li>
                        {if $isAdmin}
                        <li class="nav-item">
                            <a class="nav-link {if $page == 'oids'}active{/if}" href="{getRelativeUrl('index.php?page=oids')}">
                                <i class="bi bi-code-square me-2"></i>
                                OID Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {if $page == 'templates'}active{/if}" href="{getRelativeUrl('index.php?page=oids&action=templates')}">
                                <i class="bi bi-file-earmark-text me-2"></i>
                                OID Templates
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {if $page == 'users'}active{/if}" href="{getRelativeUrl('index.php?page=users')}">
                                <i class="bi bi-people me-2"></i>
                                User Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {if $page == 'settings'}active{/if}" href="{getRelativeUrl('index.php?page=settings')}">
                                <i class="bi bi-gear me-2"></i>
                                Settings
                            </a>
                        </li>
                        {/if}
                    </ul>
                    
                    <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted text-uppercase">
                        <span>API</span>
                    </h6>
                    <ul class="nav flex-column mb-2">
                        <li class="nav-item">
                            <a class="nav-link" href="{getRelativeUrl('api.php?endpoint=documentation')}">
                                <i class="bi bi-file-earmark-code me-2"></i>
                                API Documentation
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">{$pageTitle}</h1>
                </div>
                
                {include file="$page.tpl"}
            </main>
        </div>
    </div>


    <script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.7/js/bootstrap.min.js" ></script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        // Common JavaScript functions
        function formatNumber(number) {
            return new Intl.NumberFormat().format(number);
        }
        
        function getTonerColor(level) {
            if (level < 10) return 'bg-danger';
            if (level < 20) return 'bg-warning';
            return 'bg-success';
        }
    </script>
</body>
</html>