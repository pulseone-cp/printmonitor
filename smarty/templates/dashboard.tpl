<div class="row mb-4">
    <div class="col-md-4">
        <div class="card card-dashboard h-100">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="bi bi-printer text-primary me-2"></i>
                    Total Printers
                </h5>
                <p class="display-4 fw-bold">{$printerCount}</p>
                <p class="text-muted">Active printers in the system</p>
                <a href="{getRelativeUrl('index.php?page=printers')}" class="btn btn-sm btn-outline-primary">View All Printers</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card card-dashboard h-100">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="bi bi-file-text text-success me-2"></i>
                    Pages Today
                </h5>
                <p class="display-4 fw-bold">{$todayPages|number_format:0}</p>
                <p class="text-muted">Pages printed today</p>
                <div class="text-center">
                    <span class="badge bg-success">{$smarty.now|date_format:"%Y-%m-%d"}</span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card card-dashboard h-100">
            <div class="card-body">
                <h5 class="card-title">
                    <i class="bi bi-exclamation-triangle text-warning me-2"></i>
                    Low Toner Alerts
                </h5>
                <p class="display-4 fw-bold">{$lowTonerPrinters|@count}</p>
                <p class="text-muted">Printers with toner level below 20%</p>
                {if $lowTonerPrinters|@count > 0}
                    <button class="btn btn-sm btn-outline-warning" type="button" data-bs-toggle="collapse" data-bs-target="#lowTonerList">
                        Show Details
                    </button>
                {/if}
            </div>
        </div>
    </div>
</div>

{if $lowTonerPrinters|@count > 0}
<div class="collapse" id="lowTonerList">
    <div class="card mb-4">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0">Printers with Low Toner</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Printer Name</th>
                            <th>Hostname</th>
                            <th>Toner Level</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach from=$lowTonerPrinters item=printer}
                            <tr>
                                <td>{$printer.name}</td>
                                <td>{$printer.hostname}</td>
                                <td>
                                    <div class="progress">
                                        <div class="progress-bar {if $printer.tonerLevel < 10}bg-danger{else}bg-warning{/if}" 
                                             role="progressbar" style="width: {$printer.tonerLevel}%;" 
                                             aria-valuenow="{$printer.tonerLevel}" aria-valuemin="0" aria-valuemax="100">
                                            {$printer.tonerLevel}%
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a href="{getRelativeUrl("index.php?page=printers&action=detail&id={$printer.printerId}")}"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                </td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
{/if}

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Recent Activity</h5>
            </div>
            <div class="card-body">
                <canvas id="pagesChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0">System Status</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-3">
                    <span>Database Connection:</span>
                    <span class="badge bg-success">Connected</span>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span>Last Data Update:</span>
                    <span>{$smarty.now|date_format:"%Y-%m-%d %H:%M:%S"}</span>
                </div>
                <div class="d-flex justify-content-between mb-3">
                    <span>PHP Version:</span>
                    <span>{$smarty.server.PHP_VERSION}</span>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Server Time:</span>
                    <span>{$smarty.now|date_format:"%Y-%m-%d %H:%M:%S"}</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Sample data for the chart - in a real application, this would come from the server
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('pagesChart').getContext('2d');
        
        // Sample data - last 7 days
        const labels = [];
        const data = [];
        
        // Generate last 7 days
        for (let i = 6; i >= 0; i--) {
            const date = new Date();
            date.setDate(date.getDate() - i);
            labels.push(date.toLocaleDateString());
            
            // Random data between 500 and 5000
            data.push(Math.floor(Math.random() * 4500) + 500);
        }
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Pages Printed',
                    data: data,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Pages'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Date'
                        }
                    }
                }
            }
        });
    });
</script>