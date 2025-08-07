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
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php?page=oids')}">OID Management</a></li>
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php?page=oids&action=templates')}">OID Templates</a></li>
            <li class="breadcrumb-item active" aria-current="page">Edit Template</li>
        </ol>
    </nav>
    
    <!-- Edit Template Card -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Edit OID Template: {$template->getName()}</h5>
        </div>
        <div class="card-body">
            <form method="post" action="{getRelativeUrl("index.php?page=oids&action=template_edit&id={$template->getTemplateId()}")}">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name" class="form-label">Template Name</label>
                        <input type="text" class="form-control" id="name" name="name" value="{$template->getName()}" required>
                        <div class="form-text">A descriptive name for this template</div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="active" name="active" value="1" {if $template->isActive()}checked{/if}>
                            <label class="form-check-label" for="active">Active</label>
                        </div>
                        <div class="form-text">Inactive templates will not be available for assignment to printers</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Description (Optional)</label>
                    <textarea class="form-control" id="description" name="description" rows="3">{$template->getDescription()}</textarea>
                    <div class="form-text">A detailed description of what this template is used for</div>
                </div>
                
                <div class="mb-4">
                    <label class="form-label">Select OIDs to Include</label>
                    <div class="alert alert-info">
                        <small>
                            <i class="bi bi-info-circle me-1"></i>
                            A template should include at least one OID of each type (page count, toner max, toner current) 
                            for proper monitoring.
                        </small>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 50px;"></th>
                                    <th>Name</th>
                                    <th>OID String</th>
                                    <th>Type</th>
                                </tr>
                            </thead>
                            <tbody>
                                {if $oids|@count > 0}
                                    {foreach from=$oids item=oid}
                                        {if $oid->isActive()}
                                            <tr>
                                                <td>
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="oid_ids[]" 
                                                               value="{$oid->getOidId()}" id="oid_{$oid->getOidId()}"
                                                               {if in_array($oid->getOidId(), $selectedOidIds)}checked{/if}>
                                                    </div>
                                                </td>
                                                <td>
                                                    <label class="form-check-label" for="oid_{$oid->getOidId()}">
                                                        {$oid->getName()}
                                                    </label>
                                                </td>
                                                <td><code>{$oid->getOidString()}</code></td>
                                                <td>
                                                    {if $oid->getType() == 'page_count'}
                                                        <span class="badge bg-primary">Page Count</span>
                                                    {elseif $oid->getType() == 'toner_max'}
                                                        <span class="badge bg-info">Toner Max</span>
                                                    {elseif $oid->getType() == 'toner_current'}
                                                        <span class="badge bg-success">Toner Current</span>
                                                    {else}
                                                        <span class="badge bg-secondary">{$oid->getType()}</span>
                                                    {/if}
                                                </td>
                                            </tr>
                                        {/if}
                                    {/foreach}
                                {else}
                                    <tr>
                                        <td colspan="4" class="text-center py-3">
                                            <div class="text-muted">
                                                No OIDs found. <a href="{getRelativeUrl('index.php?page=oids&action=add')}">Add OIDs</a> first.
                                            </div>
                                        </td>
                                    </tr>
                                {/if}
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="{getRelativeUrl('index.php?page=oids&action=templates')}" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Back to Templates
                    </a>
                    <div>
                        <button type="button" class="btn btn-danger me-2" onclick="confirmDeleteTemplate({$template->getTemplateId()}, '{$template->getName()|escape:javascript}')">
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

<!-- Delete Template Confirmation Modal -->
<div class="modal fade" id="deleteTemplateConfirmModal" tabindex="-1" aria-labelledby="deleteTemplateConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteTemplateConfirmModalLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete the template "<span id="templateNameToDelete"></span>"?
                This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteTemplateButton" class="btn btn-danger">Delete</a>
            </div>
        </div>
    </div>
</div>

<script>
    // Helper function to check if at least one OID of each type is selected
    function validateOIDSelection() {
        const form = document.querySelector('form');
        form.addEventListener('submit', function(event) {
            const checkboxes = document.querySelectorAll('input[name="oid_ids[]"]:checked');
            
            if (checkboxes.length === 0) {
                event.preventDefault();
                alert('Please select at least one OID for the template.');
                return false;
            }
            
            return true;
        });
    }
    
    function confirmDeleteTemplate(templateId, templateName) {
        document.getElementById('templateNameToDelete').textContent = templateName;
        document.getElementById('confirmDeleteTemplateButton').href = '{getRelativeUrl("index.php?page=oids&action=template_delete&id=")}' + templateId;
        
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteTemplateConfirmModal'));
        deleteModal.show();
    }
    
    // Initialize validation on page load
    document.addEventListener('DOMContentLoaded', function() {
        validateOIDSelection();
    });
</script>