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
    
    <!-- OID list card -->
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">OID Management</h5>
            <a href="{getRelativeUrl('index.php?page=oids&action=add')}" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i> Add OID
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>OID String</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {if $oids|@count > 0}
                            {foreach from=$oids item=oid}
                                <tr>
                                    <td>{$oid->getName()}</td>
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
                                    <td>
                                        {if $oid->isActive()}
                                            <span class="badge bg-success">Active</span>
                                        {else}
                                            <span class="badge bg-danger">Inactive</span>
                                        {/if}
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{getRelativeUrl("index.php?page=oids&action=edit&id={$oid->getOidId()}")}" 
                                               class="btn btn-sm btn-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger" title="Delete" 
                                                    onclick="confirmDelete({$oid->getOidId()}, '{$oid->getName()|escape:javascript}')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            {/foreach}
                        {else}
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="bi bi-code-square fs-1 d-block mb-2"></i>
                                        No OIDs found. Add your first OID using the button above.
                                    </div>
                                </td>
                            </tr>
                        {/if}
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Templates section -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>OID Templates</h4>
        <a href="{getRelativeUrl('index.php?page=oids&action=template_add')}" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1"></i> Add Template
        </a>
    </div>
    
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Description</th>
                            <th>OIDs</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        {if isset($templates) && $templates|@count > 0}
                            {foreach from=$templates item=template}
                                <tr>
                                    <td>{$template->getName()}</td>
                                    <td>{$template->getDescription()|default:"<span class='text-muted'>No description</span>"}</td>
                                    <td>{$template->getOIDs()|@count}</td>
                                    <td>
                                        {if $template->isActive()}
                                            <span class="badge bg-success">Active</span>
                                        {else}
                                            <span class="badge bg-danger">Inactive</span>
                                        {/if}
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{getRelativeUrl("index.php?page=oids&action=template_edit&id={$template->getTemplateId()}")}" 
                                               class="btn btn-sm btn-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger" title="Delete" 
                                                    onclick="confirmDeleteTemplate({$template->getTemplateId()}, '{$template->getName()|escape:javascript}')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            {/foreach}
                        {else}
                            <tr>
                                <td colspan="5" class="text-center py-4">
                                    <div class="text-muted">
                                        <i class="bi bi-file-earmark-text fs-1 d-block mb-2"></i>
                                        No templates found. Add your first template using the button above.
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

<!-- Delete OID Confirmation Modal -->
<div class="modal fade" id="deleteConfirmModal" tabindex="-1" aria-labelledby="deleteConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteConfirmModalLabel">Confirm Delete</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to delete the OID "<span id="oidNameToDelete"></span>"?
                This action cannot be undone.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteButton" class="btn btn-danger">Delete</a>
            </div>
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
    function confirmDelete(oidId, oidName) {
        document.getElementById('oidNameToDelete').textContent = oidName;
        document.getElementById('confirmDeleteButton').href = '{getRelativeUrl("index.php?page=oids&action=delete&id=")}' + oidId;
        
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
        deleteModal.show();
    }
    
    function confirmDeleteTemplate(templateId, templateName) {
        document.getElementById('templateNameToDelete').textContent = templateName;
        document.getElementById('confirmDeleteTemplateButton').href = '{getRelativeUrl("index.php?page=oids&action=template_delete&id=")}' + templateId;
        
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteTemplateConfirmModal'));
        deleteModal.show();
    }
</script>