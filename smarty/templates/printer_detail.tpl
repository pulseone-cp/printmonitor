<div class="container-fluid">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php')}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php?page=printers')}">Printers</a></li>
            <li class="breadcrumb-item active" aria-current="page">{$printer->getName()}</li>
        </ol>
    </nav>
    
    <!-- Printer Info Card -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Printer Information</h5>
                    <a href="{getRelativeUrl("index.php?page=printers&action=edit&id={$printer->getPrinterId()}")}" class="btn btn-sm btn-primary">
                        <i class="bi bi-pencil me-1"></i> Edit
                    </a>
                </div>
                <div class="card-body">
                    <table class="table table-striped">
                        <tbody>
                            <tr>
                                <th style="width: 30%">Name</th>
                                <td>{$printer->getName()}</td>
                            </tr>
                            <tr>
                                <th>Hostname/IP</th>
                                <td>{$printer->getHostname()}</td>
                            </tr>
                            <tr>
                                <th>Description</th>
                                <td>{$printer->getDescription()|default:"<span class='text-muted'>No description</span>"}</td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>
                                    {if $printer->isActive()}
                                        <span class="badge bg-success">Active</span>
                                    {else}
                                        <span class="badge bg-danger">Inactive</span>
                                    {/if}
                                </td>
                            </tr>
                            <tr>
                                <th>Last Updated</th>
                                <td>
                                    {if $printer->getLastUpdated()}
                                        {$printer->getLastUpdated()|date_format:"%Y-%m-%d %H:%M:%S"}
                                    {else}
                                        <span class="text-muted">Never</span>
                                    {/if}
                                </td>
                            </tr>
                            <tr>
                                <th>Created</th>
                                <td>
                                    {if $printer->getCreated()}
                                        {$printer->getCreated()|date_format:"%Y-%m-%d %H:%M:%S"}
                                    {else}
                                        <span class="text-muted">Unknown</span>
                                    {/if}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Current Status</h5>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <h6>Toner Level</h6>
                        <div class="progress" style="height: 25px;">
                            <div class="progress-bar {if $tonerLevel < 10}bg-danger{elseif $tonerLevel < 20}bg-warning{else}bg-success{/if}" 
                                 role="progressbar" style="width: {$tonerLevel}%;" 
                                 aria-valuenow="{$tonerLevel}" aria-valuemin="0" aria-valuemax="100">
                                {$tonerLevel|number_format:1}%
                            </div>
                        </div>
                        {if $tonerLevel < 10}
                            <div class="text-danger mt-2">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> Toner level critically low!
                            </div>
                        {elseif $tonerLevel < 20}
                            <div class="text-warning mt-2">
                                <i class="bi bi-exclamation-triangle me-1"></i> Toner level low, consider replacement soon.
                            </div>
                        {/if}
                    </div>
                    
                    <div>
                        <h6>Pages Printed Today</h6>
                        <div class="d-flex align-items-center">
                            <div class="display-4 me-3">{$todayPages|default:0|number_format:0}</div>
                            <div class="text-muted">pages</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="d-flex justify-content-end align-items-center mb-3">
        <label for="historyDaysSelect" class="me-2">History range:</label>
        <select id="historyDaysSelect" class="form-select form-select-sm" style="width: auto; display: inline-block;">
            <option value="7">7 days</option>
            <option value="15">15 days</option>
            <option value="30">30 days</option>
            <option value="60">60 days</option>
            <option value="90">90 days</option>
            <option value="180">180 days</option>
            <option value="365">365 days</option>
        </select>
    </div>
    <!-- Charts Row -->
    <div class="row">
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Daily Page Count</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <div id="pageCountChartSpinner" class="chart-spinner"><i class="fa-solid fa-spinner fa-pulse"></i></div>
                        <canvas id="pageCountChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Toner Level History</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <div id="tonerLevelChartSpinner" class="chart-spinner"><i class="fa-solid fa-spinner fa-pulse"></i></div>
                        <canvas id="tonerLevelChart" height="250"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Action Buttons -->
    <div class="d-flex justify-content-between mb-4">
        <a href="{getRelativeUrl('index.php?page=printers')}" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Printers
        </a>
        <div>
            <button type="button" class="btn btn-danger" onclick="confirmDelete({$printer->getPrinterId()}, '{$printer->getName()|escape:javascript}')">
                <i class="bi bi-trash me-1"></i> Delete Printer
            </button>
        </div>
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
                Are you sure you want to delete the printer "<span id="printerNameToDelete"></span>"?
                This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteButton" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const apiBase = '{getRelativeUrl('api.php')}';
        const printerId = {$printerId|default:0};
        const days = {$historyDays|default:15};

        // Initialize history selector
        const daysSelect = document.getElementById('historyDaysSelect');
        if (daysSelect) {
            // Set current value if option exists
            if ([].some.call(daysSelect.options, function (opt) { return parseInt(opt.value, 10) === days; })) {
                daysSelect.value = String(days);
            }
            daysSelect.addEventListener('change', function () {
                var sel = parseInt(daysSelect.value, 10) || days;
                window.location.href = '{getRelativeUrl("index.php?page=printers&action=detail&id=")}' + printerId + '&days=' + sel;
            });
        }

        // Helpers
        function toLocaleDate(d) {
            const t = new Date(d + 'T00:00:00');
            return isNaN(t) ? d : t.toLocaleDateString();
        }
        function toLocaleDateTime(dt) {
            const t = new Date(dt.replace(' ', 'T'));
            return isNaN(t) ? dt : t.toLocaleString();
        }

        // PAGE COUNT (daily pages)
        const pageCountCtx = document.getElementById('pageCountChart').getContext('2d');
        const pageCountSpinner = document.getElementById('pageCountChartSpinner');
        fetch(apiBase + '?endpoint=export&type=stats&printer_id=' + printerId + '&days=' + days + '&stat_type=page_count')
            .then(r => r.json())
            .then(resp => {
                if (!resp || resp.status !== 'success') throw new Error(resp && resp.message ? resp.message : 'Failed to load');
                const stats = resp.data && resp.data.stats ? resp.data.stats : [];
                const labels = stats.map(x => toLocaleDate(x.date));
                const data = stats.map(x => parseInt(x.count || 0, 10));
                new Chart(pageCountCtx, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Pages Printed',
                            data,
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
            .catch(err => {
                console.error('Daily pages fetch error:', err);
            })
            .finally(() => {
                if (pageCountSpinner) pageCountSpinner.remove();
            });

        // TONER LEVEL HISTORY
        const tonerLevelCtx = document.getElementById('tonerLevelChart').getContext('2d');
        const tonerSpinner = document.getElementById('tonerLevelChartSpinner');
        fetch(apiBase + '?endpoint=export&type=stats&printer_id=' + printerId + '&days=' + days + '&stat_type=toner_current')
            .then(r => r.json())
            .then(resp => {
                if (!resp || resp.status !== 'success') throw new Error(resp && resp.message ? resp.message : 'Failed to load');
                const stats = resp.data && resp.data.stats ? resp.data.stats : [];
                let labels;
                let data;
                if (stats.length === 0) {
                    // Build last-N-days labels with null data to show an empty grid
                    labels = [];
                    data = [];
                    for (let i = days - 1; i >= 0; i--) {
                        const d = new Date();
                        d.setHours(0, 0, 0, 0);
                        d.setDate(d.getDate() - i);
                        labels.push(d.toLocaleDateString());
                        data.push(null);
                    }
                } else {
                    labels = stats.map(function (x) { return toLocaleDateTime(x.timestamp); });
                    data = stats.map(function (x) { return parseFloat(x.calculatedValue || 0); });
                }
                new Chart(tonerLevelCtx, {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Toner Level (%)',
                            data: data,
                            backgroundColor: 'rgba(75, 192, 192, 0.5)',
                            borderColor: 'rgba(75, 192, 192, 1)',
                            borderWidth: 1,
                            fill: false,
                            tension: 0.1
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: { beginAtZero: true, max: 100, title: { display: true, text: 'Toner Level (%)' } },
                            x: { title: { display: true, text: 'Date/Time' } }
                        }
                    }
                });
            })
            .catch(err => {
                console.error('Toner history fetch error:', err);
            })
            .finally(() => {
                if (tonerSpinner) tonerSpinner.remove();
            });
    });

    function confirmDelete(printerId, printerName) {
        document.getElementById('printerNameToDelete').textContent = printerName;
        document.getElementById('confirmDeleteButton').href = '{getRelativeUrl("index.php?page=printers&action=delete&id=")}' + printerId;
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
        deleteModal.show();
    }
</script>