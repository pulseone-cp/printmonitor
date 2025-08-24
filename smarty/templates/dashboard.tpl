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
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Activity</h5>
                <div class="d-flex align-items-center">
                    <label for="dashboardHistoryDaysSelect" class="me-2 mb-0">Range:</label>
                    <select id="dashboardHistoryDaysSelect" class="form-select form-select-sm" style="width: auto; display: inline-block;">
                        <option value="7">7 days</option>
                        <option value="15">15 days</option>
                        <option value="30">30 days</option>
                        <option value="60">60 days</option>
                        <option value="90">90 days</option>
                        <option value="180">180 days</option>
                        <option value="365">365 days</option>
                    </select>
                </div>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <div id="pagesChartSpinner" class="chart-spinner"><i class="fa-solid fa-spinner fa-pulse"></i></div>
                    <canvas id="pagesChart" height="250"></canvas>
                </div>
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
                    <span>{phpversion()}</span>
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
    document.addEventListener('DOMContentLoaded', function () {
        const apiBase = '{getRelativeUrl('api.php')}';
        const days = {$historyDays|default:15};

        // Initialize range selector
        const sel = document.getElementById('dashboardHistoryDaysSelect');
        if (sel) {
            if ([].some.call(sel.options, function (opt) { return parseInt(opt.value, 10) === days; })) {
                sel.value = String(days);
            }
            sel.addEventListener('change', function () {
                var chosen = parseInt(sel.value, 10) || days;
                window.location.href = '{getRelativeUrl("index.php")}' + '?days=' + chosen;
            });
        }

        const ctx = document.getElementById('pagesChart').getContext('2d');
        const spinner = document.getElementById('pagesChartSpinner');

        function toLocaleDate(d) {
            var t = new Date(d + 'T00:00:00');
            return isNaN(t) ? d : t.toLocaleDateString();
        }

        fetch(apiBase + '?endpoint=export&type=recent_activity&days=' + days)
            .then(function (r) { return r.json(); })
            .then(function (resp) {
                if (!resp || resp.status !== 'success') { throw new Error(resp && resp.message ? resp.message : 'Failed to load'); }
                var stats = resp.data && resp.data.stats ? resp.data.stats : [];
                var labels = [];
                var data = [];
                if (stats.length === 0) {
                    for (var i = days - 1; i >= 0; i--) {
                        var d = new Date();
                        d.setHours(0, 0, 0, 0);
                        d.setDate(d.getDate() - i);
                        labels.push(d.toLocaleDateString());
                        data.push(0);
                    }
                } else {
                    labels = stats.map(function (x) { return toLocaleDate(x.date); });
                    data = stats.map(function (x) { return parseInt(x.count || 0, 10); });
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
                            y: { beginAtZero: true, title: { display: true, text: 'Pages' } },
                            x: { title: { display: true, text: 'Date' } }
                        }
                    }
                });
            })
            .catch(function (err) {
                console.error('Recent activity fetch error:', err);
            })
            .finally(function () {
                if (spinner) spinner.remove();
            });
    });
</script>