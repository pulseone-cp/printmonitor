<div class="container-fluid">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php')}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{getRelativeUrl('index.php?page=oids')}">OID Management</a></li>
            <li class="breadcrumb-item active" aria-current="page">Add OID</li>
        </ol>
    </nav>
    
    <!-- Add OID Card -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Add New OID</h5>
        </div>
        <div class="card-body">
            <form method="post" action="{getRelativeUrl('index.php?page=oids&action=add')}">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name" class="form-label">OID Name</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                        <div class="form-text">A descriptive name for this OID (e.g., "Page Count 1")</div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="type" class="form-label">OID Type</label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="">-- Select Type --</option>
                            {foreach from=$types key=typeKey item=typeName}
                                <option value="{$typeKey}">{$typeName}</option>
                            {/foreach}
                        </select>
                        <div class="form-text">The type of data this OID represents</div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="oid_string" class="form-label">OID String</label>
                    <input type="text" class="form-control" id="oid_string" name="oid_string" required
                           placeholder=".1.3.6.1.2.1.43.11.1.1.9.1.1">
                    <div class="form-text">The SNMP OID string (e.g., ".1.3.6.1.2.1.43.11.1.1.9.1.1")</div>
                </div>
                
                <div class="mb-3">
                    <label for="description" class="form-label">Description (Optional)</label>
                    <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    <div class="form-text">A detailed description of what this OID is used for</div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="{getRelativeUrl('index.php?page=oids')}" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Back to OIDs
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i> Add OID
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- OID Reference Card -->
    <div class="card mt-4">
        <div class="card-header">
            <h5 class="mb-0">Common OID Reference</h5>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <h6>Standard OIDs for Printer Monitoring</h6>
                <p>Here are some common OIDs used for printer monitoring:</p>
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th>OID String</th>
                            <th>Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Page Count (Standard)</td>
                            <td><code>.1.3.6.1.4.1.1347.42.2.5.1.1.3.1</code></td>
                            <td>page_count</td>
                        </tr>
                        <tr>
                            <td>Page Count (Lexmark)</td>
                            <td><code>.1.3.6.1.4.1.1347.43.10.1.1.12.1.1</code></td>
                            <td>page_count</td>
                        </tr>
                        <tr>
                            <td>Toner Maximum Level</td>
                            <td><code>.1.3.6.1.2.1.43.11.1.1.8.1.1</code></td>
                            <td>toner_max</td>
                        </tr>
                        <tr>
                            <td>Toner Current Level</td>
                            <td><code>.1.3.6.1.2.1.43.11.1.1.9.1.1</code></td>
                            <td>toner_current</td>
                        </tr>
                    </tbody>
                </table>
                <p class="mb-0">Note: OIDs may vary depending on the printer manufacturer and model.</p>
            </div>
        </div>
    </div>
</div>