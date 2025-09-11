<link rel="stylesheet" href="{$cssPath}">
<script src="{$jsPath}"></script>

<div class="zeeway-admin">
    <!-- Navigation Breadcrumb -->
    <nav aria-label="breadcrumb" style="margin-bottom: 20px;">
        <ol class="breadcrumb">
            <li class="breadcrumb-item">
                <a href="addonmodules.php?module=zeeway&action=dashboard">
                    <i class="fa fa-dashboard"></i> Zee-Way Dashboard
                </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">
                <i class="fa fa-comments"></i> Smart Snippets
            </li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-md-12">
            <h3>Smart Snippets</h3>
            
            {if $smarty.session.zeeway_success}
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {$smarty.session.zeeway_success}
                </div>
            {/if}
            
            {if $smarty.session.zeeway_error}
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    {$smarty.session.zeeway_error}
                </div>
            {/if}
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Existing Snippets</h4>
                    <div class="pull-right">
                        <div class="btn-group">
                            <button type="button" class="btn btn-success btn-sm" onclick="{literal}createDefaultSnippets(){/literal}">
                                <i class="fa fa-magic"></i> Create Defaults
                            </button>
                            <button type="button" class="btn btn-info btn-sm" onclick="{literal}exportSnippets(){/literal}">
                                <i class="fa fa-download"></i> Export
                            </button>
                            <button type="button" class="btn btn-warning btn-sm" onclick="$('#importModal').modal('show')">
                                <i class="fa fa-upload"></i> Import
                            </button>
                        </div>
                    </div>
                    <div class="clearfix"></div>
                </div>
                <div class="panel-body">
                    {if $snippets|@count > 0}
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Label</th>
                                        <th>Slug</th>
                                        <th>Tokens Used</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {foreach $snippets as $snippet}
                                        <tr>
                                            <td><strong>{$snippet->label}</strong></td>
                                            <td><code>{$snippet->slug}</code></td>
                                            <td>
                                                {assign var="tokens" value=","} {* Simple token extraction for display *}
                                                {if $snippet->template_markdown|strpos:'{client_name}' !== false}
                                                    <span class="label label-default">client_name</span> 
                                                {/if}
                                                {if $snippet->template_markdown|strpos:'{domain}' !== false}
                                                    <span class="label label-default">domain</span> 
                                                {/if}
                                                {if $snippet->template_markdown|strpos:'{service_id}' !== false}
                                                    <span class="label label-default">service_id</span> 
                                                {/if}
                                            </td>
                                            <td>
                                                {if $snippet->enabled}
                                                    <span class="label label-success">Enabled</span>
                                                {else}
                                                    <span class="label label-default">Disabled</span>
                                                {/if}
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-info" onclick="previewSnippet('{$snippet->slug}')">
                                                        <i class="fa fa-eye"></i> Preview
                                                    </button>
                                                    <button type="button" class="btn btn-default" onclick="editSnippet({$snippet->id})">
                                                        <i class="fa fa-edit"></i> Edit
                                                    </button>
                                                    <button type="button" class="btn btn-danger" onclick="deleteSnippet({$snippet->id})">
                                                        <i class="fa fa-trash"></i> Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    {/foreach}
                                </tbody>
                            </table>
                        </div>
                    {else}
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> No snippets created yet. 
                            <button type="button" class="btn btn-success btn-sm" onclick="createDefaultSnippets()">
                                Create default snippets
                            </button> to get started.
                        </div>
                    {/if}
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h4>Create New Snippet</h4>
                </div>
                <div class="panel-body">
                    <form method="post" action="">
                        <input type="hidden" name="subaction" value="create">
                        
                        <div class="form-group">
                            <label>Snippet Label</label>
                            <input type="text" name="label" class="form-control" required placeholder="e.g., Welcome Message">
                        </div>
                        
                        <div class="form-group">
                            <label>Slug</label>
                            <input type="text" name="slug" class="form-control" required placeholder="e.g., welcome" pattern="[a-z0-9_-]+">
                            <small class="text-muted">Lowercase letters, numbers, hyphens and underscores only</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Template Content</label>
                            <textarea name="template_markdown" class="form-control" rows="8" required placeholder="Enter your template content here..."></textarea>
                            <small class="text-muted">Use tokens like {literal}{client_name}{/literal} for dynamic content</small>
                        </div>
                        
                        <div class="form-group">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="enabled" checked> Enable this snippet
                                </label>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-plus"></i> Create Snippet
                        </button>
                        <button type="button" class="btn btn-info" onclick="previewNewSnippet()">
                            <i class="fa fa-eye"></i> Preview
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="panel panel-info">
                <div class="panel-heading">
                    <h4>Available Tokens</h4>
                </div>
                <div class="panel-body">
                    <p>Click to insert into template:</p>
                    {foreach $availableTokens as $token => $description}
                        <button type="button" class="btn btn-xs btn-default token-btn" data-token="{$token}" style="margin: 2px;">
{literal}{{{/literal}{$token}{literal}}}{/literal}
                        </button>
                    {/foreach}
                    
                    <hr>
                    
                    <dl class="small">
                        {foreach $availableTokens as $token => $description}
                            <dt>{literal}{{{/literal}{$token}{literal}}}{/literal}</dt>
                            <dd>{$description}</dd>
                        {/foreach}
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Snippet Preview</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Select Service (for token resolution):</label>
                    <select id="preview-service" class="form-control">
                        <option value="">Generic preview (no service tokens)</option>
                    </select>
                </div>
                
                <div id="preview-content" style="background: #f5f5f5; padding: 15px; border: 1px solid #ddd; border-radius: 4px; min-height: 150px;">
                    Loading preview...
                </div>
                
                <div class="form-group" style="margin-top: 15px;">
                    <label>Raw Template:</label>
                    <textarea id="preview-raw" class="form-control" rows="6" readonly></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Import Snippets</h4>
            </div>
            <form method="post" action="">
                <input type="hidden" name="subaction" value="import">
                
                <div class="modal-body">
                    <div class="form-group">
                        <label>JSON Data</label>
                        <textarea name="json_data" class="form-control" rows="10" required placeholder="Paste exported snippet JSON here..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="overwrite_existing"> Overwrite existing snippets with same slug
                            </label>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Import Snippets</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
{literal}
$(document).ready(function() {
    // Load available services for preview
    loadAvailableServices();
    
    // Token insertion
    $('.token-btn').click(function() {
        var token = '{' + $(this).data('token') + '}';
        var textarea = $('textarea[name="template_markdown"]');
        var cursorPos = textarea.prop('selectionStart');
        var textBefore = textarea.val().substring(0, cursorPos);
        var textAfter = textarea.val().substring(cursorPos);
        
        textarea.val(textBefore + token + textAfter);
        textarea.focus();
        textarea.prop('selectionStart', cursorPos + token.length);
        textarea.prop('selectionEnd', cursorPos + token.length);
    });
    
    // Service selection change for preview
    $('#preview-service').change(function() {
        if ($('#preview-raw').val()) {
            loadPreview($('#preview-raw').val(), $(this).val());
        }
    });
});

function loadAvailableServices() {
    $.get('addonmodules.php?module=zeeway&action=ajax&method=get_services', function(data) {
        if (data.success) {
            var select = $('#preview-service');
            select.empty().append('<option value="">Generic preview (no service tokens)</option>');
            
            $.each(data.services, function(i, service) {
                select.append('<option value="' + service.id + '">' + service.domain + ' (ID: ' + service.id + ')</option>');
            });
        }
    });
}

function previewSnippet(slug) {
    $('#preview-raw').val('Loading...');
    $('#preview-content').html('Loading...');
    $('#previewModal').modal('show');
    
    // Get snippet template
    $.get('addonmodules.php?module=zeeway&action=ajax&method=get_snippet_template&slug=' + slug, function(data) {
        if (data.success) {
            $('#preview-raw').val(data.template);
            loadPreview(data.template, $('#preview-service').val());
        } else {
            $('#preview-content').html('<div class="alert alert-danger">Failed to load snippet</div>');
        }
    });
}

function previewNewSnippet() {
    var template = $('textarea[name="template_markdown"]').val();
    if (!template.trim()) {
        alert('Please enter some template content first');
        return;
    }
    
    $('#preview-raw').val(template);
    $('#preview-content').html('Loading...');
    $('#previewModal').modal('show');
    
    loadPreview(template, $('#preview-service').val());
}

function loadPreview(template, serviceId) {
    var params = {
        template: template,
        service_id: serviceId || ''
    };
    
    $.get('addonmodules.php?module=zeeway&action=ajax&method=preview_snippet_template', params, function(data) {
        if (data.success) {
            $('#preview-content').html('<pre>' + data.rendered + '</pre>');
        } else {
            $('#preview-content').html('<div class="alert alert-danger">Preview failed: ' + data.error + '</div>');
        }
    });
}

function createDefaultSnippets() {
    if (confirm('Create default snippet templates? This will add several pre-built snippets.')) {
        $.post('', {
            subaction: 'create_defaults'
        }, function(response) {
            location.reload();
        }).fail(function() {
            alert('Failed to create default snippets');
        });
    }
}

function exportSnippets() {
    window.open('addonmodules.php?module=zeeway&action=ajax&method=export_snippets', '_blank');
}

function editSnippet(snippetId) {
    // In a full implementation, this would load snippet data and populate edit form
    alert('Edit functionality would be implemented here');
}

function deleteSnippet(snippetId) {
    if (confirm('Delete this snippet?')) {
        var form = $('<form>').attr('method', 'post').append(
            $('<input type="hidden" name="subaction" value="delete">')
        ).append(
            $('<input type="hidden" name="snippet_id">').val(snippetId)
        );
        $('body').append(form);
        form.submit();
    }
}
{/literal}
</script>
