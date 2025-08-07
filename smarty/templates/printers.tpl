{extends file="layout.tpl"}

{block name="content"}
    <!-- Printer List -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">Printer List</h6>
            <div class="dropdown no-arrow">
                <a class="btn btn-primary btn-sm" href="/printer_add.php">
                    <i class="fas fa-plus fa-sm"></i> Add Printer
                </a>
                <a class="btn btn-success btn-sm" href="/import.php">
                    <i class="fas fa-file-import fa-sm"></i> Import CSV
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="printersTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Hostname/IP</th>
                            <th>Status</th>
                            <th>Toner Level</th>
                            <th>Pages Today</th>
                            <th>Last Updated</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $printers as $printer}
                            <tr>
                                <td>{$printer.name}</td>
                                <td>{$printer.hostname}</td>
                                <td>
                                    {if $printer.isActive}
                                        <span class="badge bg-success">Active</span>
                                    {else}
                                        <span class="badge bg-secondary">Inactive</span>
                                    {/if}
                                </td>
                                <td>
                                    {if $printer.tonerPercentage !== null}
                                        <div class="progress">
                                            <div class="progress-bar {if $printer.tonerPercentage < 10}bg-danger{elseif $printer.tonerPercentage < 30}bg-warning{else}bg-success{/if}" 
                                                 role="progressbar" 
                                                 style="width: {$printer.tonerPercentage}%" 
                                                 aria-valuenow="{$printer.tonerPercentage}" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="100">
                                                {$printer.tonerPercentage}%
                                            </div>
                                        </div>
                                    {else}
                                        <span class="text-muted">No data</span>
                                    {/if}
                                </td>
                                <td>
                                    {if $printer.pagesToday !== null}
                                        {$printer.pagesToday}
                                    {else}
                                        <span class="text-muted">No data</span>
                                    {/if}
                                </td>
                                <td>
                                    {if $printer.lastUpdated}
                                        {$printer.lastUpdated|date_format:"%Y-%m-%d %H:%M:%S"}
                                    {else}
                                        <span class="text-muted">Never</span>
                                    {/if}
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="/printer_detail.php?id={$printer.printerId}" class="btn btn-primary btn-sm" data-bs-toggle="tooltip" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="/printer_edit.php?id={$printer.printerId}" class="btn btn-info btn-sm" data-bs-toggle="tooltip" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="/printer_toggle.php?id={$printer.printerId}" class="btn {if $printer.isActive}btn-warning{else}btn-success{/if} btn-sm" data-bs-toggle="tooltip" title="{if $printer.isActive}Deactivate{else}Activate{/if}">
                                            <i class="fas {if $printer.isActive}fa-pause{else}fa-play{/if}"></i>
                                        </a>
                                        <a href="/printer_delete.php?id={$printer.printerId}" class="btn btn-danger btn-sm" data-bs-toggle="tooltip" title="Delete" onclick="return confirm('Are you sure you want to delete this printer?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        {foreachelse}
                            <tr>
                                <td colspan="7" class="text-center">No printers found. <a href="/printer_add.php">Add a printer</a> or <a href="/import.php">import from CSV</a>.</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- OID Templates -->
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">OID Templates</h6>
            <div class="dropdown no-arrow">
                <a class="btn btn-primary btn-sm" href="/template_add.php">
                    <i class="fas fa-plus fa-sm"></i> Add Template
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="templatesTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Default</th>
                            <th>Printers</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {foreach $templates as $template}
                            <tr>
                                <td>{$template.name}</td>
                                <td>{$template.description}</td>
                                <td>
                                    {if $template.isDefault}
                                        <span class="badge bg-success">Default</span>
                                    {else}
                                        <a href="/template_set_default.php?id={$template.oidTemplateId}" class="btn btn-outline-secondary btn-sm">Set as Default</a>
                                    {/if}
                                </td>
                                <td>{$template.printerCount|default:0}</td>
                                <td>
                                    <div class="btn-group">
                                        <a href="/template_detail.php?id={$template.oidTemplateId}" class="btn btn-primary btn-sm" data-bs-toggle="tooltip" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="/template_edit.php?id={$template.oidTemplateId}" class="btn btn-info btn-sm" data-bs-toggle="tooltip" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="/template_delete.php?id={$template.oidTemplateId}" class="btn btn-danger btn-sm" data-bs-toggle="tooltip" title="Delete" onclick="return confirm('Are you sure you want to delete this template?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        {foreachelse}
                            <tr>
                                <td colspan="5" class="text-center">No templates found. <a href="/template_add.php">Add a template</a>.</td>
                            </tr>
                        {/foreach}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
{/block}

{block name="scripts"}
    <script>
        $(document).ready(function() {
            $('#printersTable').DataTable({
                "order": [[0, "asc"]]
            });
            
            $('#templatesTable').DataTable({
                "order": [[0, "asc"]]
            });
        });
    </script>
{/block}