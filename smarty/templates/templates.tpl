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
    
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php')}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php?page=oids')}">OID Management</a></li>
            <li class="breadcrumb-item active" aria-current="page">OID Templates</li>
        </ol>
    </nav>
    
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
                        {if $templates|@count > 0}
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
    
    <div class="mt-4">
        <a href="{getRelativeUrl('index.php?page=oids')}" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to OID Management
        </a>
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
    function confirmDeleteTemplate(templateId, templateName) {
        document.getElementById('templateNameToDelete').textContent = templateName;
        document.getElementById('confirmDeleteTemplateButton').href = '{getRelativeUrl("index.php?page=oids&action=template_delete&id=")}' + templateId;
        
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteTemplateConfirmModal'));
        deleteModal.show();
    }
</script>