{extends file="layout.tpl"}

{block name="content"}
    <!-- Printer Information -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Printer Information</h6>
                    <div class="dropdown no-arrow">
                        <a href="/printers.php" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left fa-sm"></i> Back to List
                        </a>
                        <a href="/printer_edit.php?id={$printer.printerId}" class="btn btn-info btn-sm">
                            <i class="fas fa-edit fa-sm"></i> Edit
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th>Name:</th>
                                    <td>{$printer.name}</td>
                                </tr>
                                <tr>
                                    <th>Hostname/IP:</th>
                                    <td>{$printer.hostname}</td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        {if $printer.isActive}
                                            <span class="badge bg-success">Active</span>
                                        {else}
                                            <span class="badge bg-secondary">Inactive</span>
                                        {/if}
                                    </td>
                                </tr>
                                <tr>
                                    <th>Last Updated:</th>
                                    <td>
                                        {if $printer.lastUpdated}
                                            {$printer.lastUpdated|date_format:"%Y-%m-%d %H:%M:%S"}
                                        {else}
                                            <span class="text-muted">Never</span>
                                        {/if}
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th>Template:</th>
                                    <td>
                                        {if $printer.templateName}
                                            {$printer.templateName}
                                        {else}
                                            <span class="text-muted">None</span>
                                        {/if}
                                    </td>
                                </tr>
                                <tr>
                                    <th>Current Page Count:</th>
                                    <td>
                                        {if $latestStat && $latestStat.pageCount !== null}
                                            {$latestStat.pageCount|number_format}
                                        {else}
                                            <span class="text-muted">No data</span>
                                        {/if}
                                    </td>
                                </tr>
                                <tr>
                                    <th>Pages Today:</th>
                                    <td>
                                        {if $pagesToday !== null}
                                            {$pagesToday|number_format}
                                        {else}
                                            <span class="text-muted">No data</span>
                                        {/if}
                                    </td>
                                </tr>
                                <tr>
                                    <th>Created:</th>
                                    <td>{$printer.createdAt|date_format:"%Y-%m-%d %H:%M:%S"}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Toner Level</h6>
                </div>
                <div class="card-body">
                    {if $latestStat && $latestStat.tonerPercentage !== null}
                        <div class="text-center mb-2">
                            <h1 class="display-4 {if $latestStat.tonerPercentage < 10}text-danger{elseif $latestStat.tonerPercentage < 30}text-warning{else}text-success{/if}">
                                {$latestStat.tonerPercentage|string_format:"%.1f"}%
                            </h1>
                        </div>
                        <div class="progress mb-4" style="height: 25px;">
                            <div class="progress-bar {if $latestStat.tonerPercentage < 10}bg-danger{elseif $latestStat.tonerPercentage < 30}bg-warning{else}bg-success{/if}" 
                                 role="progressbar" 
                                 style="width: {$latestStat.tonerPercentage}%" 
                                 aria-valuenow="{$latestStat.tonerPercentage}" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">
                                {$latestStat.tonerPercentage|string_format:"%.1f"}%
                            </div>
                        </div>
                        <div class="text-center">
                            <p>Raw Values:</p>
                            <p>Current: {$latestStat.tonerCurrent|default:"N/A"}</p>
                            <p>Maximum: {$latestStat.tonerMax|default:"N/A"}</p>
                        </div>
                    {else}
                        <div class="text-center">
                            <p class="text-muted">No toner data available</p>
                        </div>
                    {/if}
                </div>
            </div>
        </div>
    </div>
    
    <!-- Charts -->
    <div class="row">
        <!-- Pages Printed Chart -->
        <div class="col-xl-8 col-lg-7">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Pages Printed (Last 30 Days)</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="pagesPrintedChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Toner Level History -->
        <div class="col-xl-4 col-lg-5">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Toner Level History</h6>
                </div>
                <div class="card-body">
                    <div class="chart-area">
                        <canvas id="tonerLevelChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Statistics -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Recent Statistics</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="statisticsTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Page Count</th>
                            <th>Toner Level</th>
                            <th>Toner Max</th>
                            <th>Toner Current</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $statistics as $stat}
                            <tr>
                                <td>{$stat.timestamp|date_format:"%Y-%m-%d %H:%M:%S"}</td>
                                <td>{$stat.pageCount|default:"N/A"}</td>
                                <td>
                                    {if $stat.tonerPercentage !== null}
                                        <div class="progress">
                                            <div class="progress-bar {if $stat.tonerPercentage < 10}bg-danger{elseif $stat.tonerPercentage < 30}bg-warning{else}bg-success{/if}" 
                                                 role="progressbar" 
                                                 style="width: {$stat.tonerPercentage}%" 
                                                 aria-valuenow="{$stat.tonerPercentage}" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="100">
                                                {$stat.tonerPercentage|string_format:"%.1f"}%
                                            </div>
                                        </div>
                                    {else}
                                        <span class="text-muted">N/A</span>
                                    {/if}
                                </td>
                                <td>{$stat.tonerMax|default:"N/A"}</td>
                                <td>{$stat.tonerCurrent|default:"N/A"}</td>
                            </tr>
                        {foreachelse}
                            <tr>
                                <td colspan="5" class="text-center">No statistics available for this printer.</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- OIDs for this Printer -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">OIDs for this Printer</h6>
        </div>
        <div class="card-body">
            {if $oids}
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>OID String</th>
                                <th>Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            {foreach $oids as $oid}
                                <tr>
                                    <td>{$oid.name}</td>
                                    <td><code>{$oid.oidString}</code></td>
                                    <td>
                                        {if $oid.type == 'page_count'}
                                            <span class="badge bg-primary">Page Count</span>
                                        {elseif $oid.type == 'toner_max'}
                                            <span class="badge bg-info">Toner Max</span>
                                        {elseif $oid.type == 'toner_current'}
                                            <span class="badge bg-success">Toner Current</span>
                                        {else}
                                            <span class="badge bg-secondary">{$oid.type}</span>
                                        {/if}
                                    </td>
                                </tr>
                            {/foreach}
                        </tbody>
                    </table>
                </div>
            {else}
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> No OIDs assigned to this printer. 
                    <a href="/printer_edit.php?id={$printer.printerId}" class="alert-link">Assign a template</a> to this printer.
                </div>
            {/if}
        </div>
    </div>
{/block}

{block name="scripts"}
    <script>
        $(document).ready(function() {
            $('#statisticsTable').DataTable({
                "order": [[0, "desc"]],
                "pageLength": 10
            });
        });
        
        // Pages Printed Chart
        var ctx = document.getElementById("pagesPrintedChart");
        var pagesPrintedChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: {$pagesPrintedChartLabels|json_encode},
                datasets: [{
                    label: "Pages Printed",
                    backgroundColor: "#4e73df",
                    hoverBackgroundColor: "#2e59d9",
                    borderColor: "#4e73df",
                    data: {$pagesPrintedChartData|json_encode},
                }],
            },
            options: {
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        left: 10,
                        right: 25,
                        top: 25,
                        bottom: 0
                    }
                },
                scales: {
                    xAxes: [{
                        time: {
                            unit: 'date'
                        },
                        gridLines: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            maxTicksLimit: 7
                        }
                    }],
                    yAxes: [{
                        ticks: {
                            min: 0,
                            maxTicksLimit: 5,
                            padding: 10,
                        },
                        gridLines: {
                            color: "rgb(234, 236, 244)",
                            zeroLineColor: "rgb(234, 236, 244)",
                            drawBorder: false,
                            borderDash: [2],
                            zeroLineBorderDash: [2]
                        }
                    }],
                },
                legend: {
                    display: false
                },
                tooltips: {
                    backgroundColor: "rgb(255,255,255)",
                    bodyFontColor: "#858796",
                    titleMarginBottom: 10,
                    titleFontColor: '#6e707e',
                    titleFontSize: 14,
                    borderColor: '#dddfeb',
                    borderWidth: 1,
                    xPadding: 15,
                    yPadding: 15,
                    displayColors: false,
                    intersect: false,
                    mode: 'index',
                    caretPadding: 10,
                }
            }
        });

        // Toner Level Chart
        var ctx2 = document.getElementById("tonerLevelChart");
        var tonerLevelChart = new Chart(ctx2, {
            type: 'line',
            data: {
                labels: {$tonerLevelChartLabels|json_encode},
                datasets: [{
                    label: "Toner Level",
                    lineTension: 0.3,
                    backgroundColor: "rgba(78, 115, 223, 0.05)",
                    borderColor: "rgba(78, 115, 223, 1)",
                    pointRadius: 3,
                    pointBackgroundColor: "rgba(78, 115, 223, 1)",
                    pointBorderColor: "rgba(78, 115, 223, 1)",
                    pointHoverRadius: 3,
                    pointHoverBackgroundColor: "rgba(78, 115, 223, 1)",
                    pointHoverBorderColor: "rgba(78, 115, 223, 1)",
                    pointHitRadius: 10,
                    pointBorderWidth: 2,
                    data: {$tonerLevelChartData|json_encode},
                }],
            },
            options: {
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        left: 10,
                        right: 25,
                        top: 25,
                        bottom: 0
                    }
                },
                scales: {
                    xAxes: [{
                        time: {
                            unit: 'date'
                        },
                        gridLines: {
                            display: false,
                            drawBorder: false
                        },
                        ticks: {
                            maxTicksLimit: 7
                        }
                    }],
                    yAxes: [{
                        ticks: {
                            min: 0,
                            max: 100,
                            maxTicksLimit: 5,
                            padding: 10,
                            callback: function(value, index, values) {
                                return value + '%';
                            }
                        },
                        gridLines: {
                            color: "rgb(234, 236, 244)",
                            zeroLineColor: "rgb(234, 236, 244)",
                            drawBorder: false,
                            borderDash: [2],
                            zeroLineBorderDash: [2]
                        }
                    }],
                },
                legend: {
                    display: false
                },
                tooltips: {
                    backgroundColor: "rgb(255,255,255)",
                    bodyFontColor: "#858796",
                    titleMarginBottom: 10,
                    titleFontColor: '#6e707e',
                    titleFontSize: 14,
                    borderColor: '#dddfeb',
                    borderWidth: 1,
                    xPadding: 15,
                    yPadding: 15,
                    displayColors: false,
                    intersect: false,
                    mode: 'index',
                    caretPadding: 10,
                    callbacks: {
                        label: function(tooltipItem, chart) {
                            var datasetLabel = chart.datasets[tooltipItem.datasetIndex].label || '';
                            return datasetLabel + ': ' + tooltipItem.yLabel + '%';
                        }
                    }
                }
            }
        });
    </script>
{/block}