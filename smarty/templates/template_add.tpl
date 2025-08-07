<div class="container-fluid">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php')}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php?page=oids')}">OID Management</a></li>
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php?page=oids&action=templates')}">OID Templates</a></li>
            <li class="breadcrumb-item active" aria-current="page">Add Template</li>
        </ol>
    </nav>
    
    <!-- Add Template Card -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Add New OID Template</h5>
        </div>
        <div class="card-body">
            <form method="post" action="{getRelativeUrl('index.php?page=oids&action=template_add')}">
                <div class="mb-3">
                    <label for="name" class="form-label">Template Name</label>
                    <input type="text" class="form-control" id="name" name="name" required>
                    <div class="form-text">A descriptive name for this template (e.g., "Standard Printer Template")</div>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Description (Optional)</label>
                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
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
                                                               value="{$oid->getOidId()}" id="oid_{$oid->getOidId()}">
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
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Create Template
                    </button>
                </div>
            </form>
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
    
    // Initialize validation on page load
    document.addEventListener('DOMContentLoaded', function() {
        validateOIDSelection();
    });
</script>