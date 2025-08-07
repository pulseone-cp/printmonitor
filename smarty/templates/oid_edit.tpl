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
            <li class="breadcrumb-item active" aria-current="page">Edit OID</li>
        </ol>
    </nav>
    
    <!-- Edit OID Card -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Edit OID: {$oid->getName()}</h5>
        </div>
        <div class="card-body">
            <form method="post" action="{getRelativeUrl("index.php?page=oids&action=edit&id={$oid->getOidId()}")}">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name" class="form-label">OID Name</label>
                        <input type="text" class="form-control" id="name" name="name" value="{$oid->getName()}" required>
                        <div class="form-text">A descriptive name for this OID</div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="type" class="form-label">OID Type</label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="">-- Select Type --</option>
                            {foreach from=$types key=typeKey item=typeName}
                                <option value="{$typeKey}" {if $oid->getType() == $typeKey}selected{/if}>{$typeName}</option>
                            {/foreach}
                        </select>
                        <div class="form-text">The type of data this OID represents</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="oid_string" class="form-label">OID String</label>
                    <input type="text" class="form-control" id="oid_string" name="oid_string" value="{$oid->getOidString()}" required>
                    <div class="form-text">The SNMP OID string (e.g., ".1.3.6.1.2.1.43.11.1.1.9.1.1")</div>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Description (Optional)</label>
                    <textarea class="form-control" id="description" name="description" rows="3">{$oid->getDescription()}</textarea>
                    <div class="form-text">A detailed description of what this OID is used for</div>
                </div>
                
                <div class="mb-3">
                    <label class="form-label">Status</label>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="active" name="active" value="1" {if $oid->isActive()}checked{/if}>
                        <label class="form-check-label" for="active">Active</label>
                    </div>
                    <div class="form-text">Inactive OIDs will not be used for monitoring</div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="{getRelativeUrl('index.php?page=oids')}" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Back to OIDs
                    </a>
                    <div>
                        <button type="button" class="btn btn-danger me-2" onclick="confirmDelete({$oid->getOidId()}, '{$oid->getName()|escape:javascript}')">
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

<script>
    function confirmDelete(oidId, oidName) {
        document.getElementById('oidNameToDelete').textContent = oidName;
        document.getElementById('confirmDeleteButton').href = '{getRelativeUrl("index.php?page=oids&action=delete&id=")}' + oidId;
        
        var deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
        deleteModal.show();
    }
</script>