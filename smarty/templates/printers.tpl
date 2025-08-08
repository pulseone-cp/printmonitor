<div class="container-fluid">
    <!-- Success and error messages -->
    {if isset($smarty.get.success)}
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {$smarty.get.success}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    {/if}
    
    {if isset($smarty.get.error)}
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {$smarty.get.error}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    {/if}
    
    <!-- Printer list card -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Printer List</h5>
            <div>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPrinterModal">
                    <i class="bi bi-plus-circle me-1"></i> Add Printer
                </button>
                <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#importPrintersModal">
                    <i class="bi bi-upload me-1"></i> Import Printers
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Hostname/IP</th>
                            <th>Toner</th>
                            <th>Last Updated</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {if $printers|@count > 0}
                            {foreach from=$printers item=printer}
                                <tr>
                                    <td>{$printer->getName()}</td>
                                    <td>{$printer->getHostname()}</td>
                                    <td>
                                        {assign var=pid value=$printer->getPrinterId()}
                                        {assign var=level value=$tonerLevels[$pid]|default:''}
                                        {if $level ne ''}
                                            {if $level < 20}
                                                <span class="badge bg-danger">{$level|round}%</span>
                                            {elseif $level < 50}
                                                <span class="badge bg-warning text-dark">{$level|round}%</span>
                                            {else}
                                                <span class="badge bg-success">{$level|round}%</span>
                                            {/if}
                                        {else}
                                            <span class="text-muted">Unknown</span>
                                        {/if}
                                    </td>
                                    <td>
                                        {if $printer->getLastUpdated()}
                                            {$printer->getLastUpdated()|date_format:"%Y-%m-%d %H:%M:%S"}
                                        {else}
                                            <span class="text-muted">Never</span>
                                        {/if}
                                    </td>
                                    <td>
                                        {if $printer->isActive()}
                                            <span class="badge bg-success">Active</span>
                                        {else}
                                            <span class="badge bg-danger">Inactive</span>
                                        {/if}
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{getRelativeUrl("index.php?page=printers&action=detail&id={$printer->getPrinterId()}")}" 
                                               class="btn btn-sm btn-info" title="View Details">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="{getRelativeUrl("index.php?page=printers&action=edit&id={$printer->getPrinterId()}")}" 
                                               class="btn btn-sm btn-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger" title="Delete" 
                                                    onclick="confirmDelete({$printer->getPrinterId()}, '{$printer->getName()|escape:javascript}')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            {/foreach}
                        {else}
                            <tr>
                                <td colspan="6" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="bi bi-printer fs-1 d-block mb-2"></i>
                                        No printers found. Add your first printer using the button above.
                                    </div>
                                </td>
                            </tr>
                        {/if}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Printer Modal -->
<div class="modal fade" id="addPrinterModal" tabindex="-1" aria-labelledby="addPrinterModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="{getRelativeUrl('index.php?page=printers&action=add')}">
                <div class="modal-header">
                    <h5 class="modal-title" id="addPrinterModalLabel">Add New Printer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">Printer Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="hostname" class="form-label">Hostname/IP Address</label>
                        <input type="text" class="form-control" id="hostname" name="hostname" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description (Optional)</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="template_id" class="form-label">OID Template</label>
                        <select class="form-select" id="template_id" name="template_id">
                            <option value="0">-- Select Template --</option>
                            {foreach from=$templates item=template}
                                <option value="{$template->getTemplateId()}">{$template->getName()}</option>
                            {/foreach}
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Printer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Import Printers Modal -->
<div class="modal fade" id="importPrintersModal" tabindex="-1" aria-labelledby="importPrintersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="{getRelativeUrl('index.php?page=printers&action=import')}">
                <div class="modal-header">
                    <h5 class="modal-title" id="importPrintersModalLabel">Import Printers</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="csv_data" class="form-label">CSV Data</label>
                        <textarea class="form-control" id="csv_data" name="csv_data" rows="10" required
                                  placeholder="Name,Hostname,Description"></textarea>
                        <div class="form-text">
                            Enter one printer per line in the format: Name,Hostname,Description (Description is optional)
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="import_template_id" class="form-label">Assign OID Template (Optional)</label>
                        <select class="form-select" id="import_template_id" name="template_id">
                            <option value="0">-- No Template --</option>
                            {foreach from=$templates item=template}
                                <option value="{$template->getTemplateId()}">{$template->getName()}</option>
                            {/foreach}
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Import Printers</button>
                </div>
            </form>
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
    function confirmDelete(printerId, printerName) {
        document.getElementById('printerNameToDelete').textContent = printerName;
        document.getElementById('confirmDeleteButton').href = '{getRelativeUrl("index.php?page=printers&action=delete&id=")}' + printerId;
        
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
        deleteModal.show();
    }
</script>