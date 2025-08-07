{extends file="layout.tpl"}

{block name="content"}
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">{if $isEdit}Edit{else}Add{/if} Printer</h6>
            <div class="dropdown no-arrow">
                <a href="/printers.php" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left fa-sm"></i> Back to List
                </a>
            </div>
        </div>
        <div class="card-body">
            <form action="{if $isEdit}/printer_edit.php?id={$printer.printerId}{else}/printer_add.php{/if}" method="post">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" value="{$printer.name|default:''}" required>
                            <div class="form-text">Enter a descriptive name for the printer.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="hostname" class="form-label">Hostname/IP <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="hostname" name="hostname" value="{$printer.hostname|default:''}" required>
                            <div class="form-text">Enter the hostname or IP address of the printer.</div>
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="isActive" name="isActive" value="1" {if !$isEdit || $printer.isActive}checked{/if}>
                            <label class="form-check-label" for="isActive">Active</label>
                            <div class="form-text">Inactive printers will not be monitored.</div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="oidTemplateId" class="form-label">OID Template</label>
                            <select class="form-select" id="oidTemplateId" name="oidTemplateId">
                                <option value="">-- Select Template --</option>
                                {foreach $templates as $template}
                                    <option value="{$template.oidTemplateId}" {if $printer.oidTemplateId == $template.oidTemplateId}selected{/if}>
                                        {$template.name} {if $template.isDefault}(Default){/if}
                                    </option>
                                {/foreach}
                            </select>
                            <div class="form-text">Select an OID template for this printer.</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Template Description</label>
                            <div id="templateDescription" class="form-control-plaintext">
                                {if $selectedTemplate}
                                    {$selectedTemplate.description}
                                {else}
                                    <span class="text-muted">No template selected</span>
                                {/if}
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> {if $isEdit}Update{else}Save{/if} Printer
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    {if !$isEdit}
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Bulk Import Printers</h6>
            </div>
            <div class="card-body">
                <form action="/printer_import.php" method="post">
                    <div class="mb-3">
                        <label for="csvData" class="form-label">CSV Data</label>
                        <textarea class="form-control" id="csvData" name="csvData" rows="10" placeholder="Name,Hostname/IP"></textarea>
                        <div class="form-text">
                            Enter printer data in CSV format, one printer per line. Format: Name,Hostname/IP<br>
                            Example:<br>
                            Printer 1,192.168.1.101<br>
                            Printer 2,printer2.example.com
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="importTemplateId" class="form-label">OID Template for Imported Printers</label>
                        <select class="form-select" id="importTemplateId" name="importTemplateId">
                            <option value="">-- No Template --</option>
                            {foreach $templates as $template}
                                <option value="{$template.oidTemplateId}" {if $template.isDefault}selected{/if}>
                                    {$template.name} {if $template.isDefault}(Default){/if}
                                </option>
                            {/foreach}
                        </select>
                        <div class="form-text">Select an OID template to apply to all imported printers.</div>
                    </div>
                    
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-file-import"></i> Import Printers
                        </button>
                    </div>
                </form>
            </div>
        </div>
    {/if}
{/block}

{block name="scripts"}
    <script>
        $(document).ready(function() {
            // Update template description when template is changed
            $('#oidTemplateId').change(function() {
                var templateId = $(this).val();
                var templateDescriptions = {$templateDescriptions|json_encode};
                
                if (templateId && templateDescriptions[templateId]) {
                    $('#templateDescription').text(templateDescriptions[templateId]);
                } else {
                    $('#templateDescription').html('<span class="text-muted">No template selected</span>');
                }
            });
        });
    </script>
{/block}