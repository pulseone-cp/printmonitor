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
            <li class="breadcrumb-item active" aria-current="page">Import Printers</li>
        </ol>
    </nav>
    
    <!-- Import Printers Card -->
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Import Printers from CSV</h5>
        </div>
        <div class="card-body">
            <form method="post" action="{getRelativeUrl('index.php?page=printers&action=import')}">
                <div class="mb-4">
                    <div class="alert alert-info">
                        <h5 class="alert-heading">CSV Format Instructions</h5>
                        <p>Enter one printer per line in the following format:</p>
                        <pre class="mb-0">Name,Hostname,Description</pre>
                        <p class="mt-2 mb-0">Example:</p>
                        <pre class="mb-0">Office Printer,192.168.1.100,Main office printer
Conference Room,printer.conf.local,Conference room printer
Reception,10.0.0.45,Reception desk printer</pre>
                        <p class="mt-2 mb-0">Notes:</p>
                        <ul class="mb-0">
                            <li>The Name and Hostname fields are required</li>
                            <li>The Description field is optional</li>
                            <li>Do not include a header row</li>
                        </ul>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="csv_data" class="form-label">CSV Data</label>
                    <textarea class="form-control" id="csv_data" name="csv_data" rows="10" required
                              placeholder="Name,Hostname,Description"></textarea>
                </div>
                
                <div class="mb-4">
                    <label for="template_id" class="form-label">Assign OID Template (Optional)</label>
                    <select class="form-select" id="template_id" name="template_id">
                        <option value="0">-- No Template --</option>
                        {foreach from=$templates item=template}
                            <option value="{$template->getTemplateId()}">{$template->getName()}</option>
                        {/foreach}
                    </select>
                    <div class="form-text">
                        If selected, this template will be assigned to all imported printers.
                    </div>
                </div>
                
                <div class="d-flex justify-content-between">
                    <a href="{getRelativeUrl('index.php?page=printers')}" class="btn btn-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Back to Printers
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-upload me-1"></i> Import Printers
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>