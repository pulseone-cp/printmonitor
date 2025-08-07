<div class="container-fluid">
    <!-- Success and error messages -->
    {if isset($smarty.get.error)}
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {$smarty.get.error}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    {/if}
    
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php')}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php?page=printers')}">Printers</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit Printer</li>
        </ol>
    </nav>
    
    <!-- Edit Printer Card -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Edit Printer: {$printer->getName()}</h5>
        </div>
        <div class="card-body">
            <form method="post" action="{getRelativeUrl("index.php?page=printers&action=edit&id={$printer->getPrinterId()}")}">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name" class="form-label">Printer Name</label>
                        <input type="text" class="form-control" id="name" name="name" value="{$printer->getName()}" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="hostname" class="form-label">Hostname/IP Address</label>
                        <input type="text" class="form-control" id="hostname" name="hostname" value="{$printer->getHostname()}" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3">{$printer->getDescription()}</textarea>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="template_id" class="form-label">OID Template</label>
                        <select class="form-select" id="template_id" name="template_id">
                            <option value="0">-- No Template --</option>
                            {foreach from=$templates item=t}
                                <option value="{$t->getTemplateId()}" {if $template && $template->getTemplateId() == $t->getTemplateId()}selected{/if}>
                                    {$t->getName()}
                                </option>
                            {/foreach}
                        </select>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="active" name="active" value="1" {if $printer->isActive()}checked{/if}>
                            <label class="form-check-label" for="active">Active</label>
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Last Updated</label>
                    <p class="form-control-static">
                        {if $printer->getLastUpdated()}
                            {$printer->getLastUpdated()|date_format:"%Y-%m-%d %H:%M:%S"}
                        {else}
                            <span class="text-muted">Never</span>
                        {/if}
                    </p>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Created</label>
                    <p class="form-control-static">
                        {if $printer->getCreated()}
                            {$printer->getCreated()|date_format:"%Y-%m-%d %H:%M:%S"}
                        {else}
                            <span class="text-muted">Unknown</span>
                        {/if}
                    </p>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="{getRelativeUrl('index.php?page=printers')}" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Back to Printers
                    </a>
                    <div>
                        <button type="button" class="btn btn-danger me-2" onclick="confirmDelete({$printer->getPrinterId()}, '{$printer->getName()|escape:javascript}')">
                            <i class="bi bi-trash me-1"></i> Delete
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Save Changes
                        </button>
                    </div>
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