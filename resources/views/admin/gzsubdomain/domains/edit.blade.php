@extends('layouts.admin')

@section('title')
    Edit Domain
@endsection

@section('content-header')
    <h1>Edit Domain<small>{{ $domain->domain }}</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.gzsubdomain.index') }}">GZ Subdomain</a></li>
        <li class="active">Edit Domain</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <!-- Domain Statistics -->
            <div class="box box-info">
                <div class="box-header with-border">
                    <h3 class="box-title">Domain Statistics</h3>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-sm-4">
                            <div class="info-box bg-aqua">
                                <span class="info-box-icon"><i class="fa fa-globe"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Total Subdomains</span>
                                    <span class="info-box-number">{{ $domain->subdomains->count() }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="info-box bg-green">
                                <span class="info-box-icon"><i class="fa fa-server"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Active Servers</span>
                                    <span class="info-box-number">{{ $domain->subdomains->whereNotNull('server_id')->count() }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="info-box bg-yellow">
                                <span class="info-box-icon"><i class="fa fa-calendar"></i></span>
                                <div class="info-box-content">
                                    <span class="info-box-text">Created</span>
                                    <span class="info-box-number" style="font-size: 16px;">{{ $domain->created_at->format('Y-m-d') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Edit Form -->
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Domain Details</h3>
                </div>
                <form method="POST" action="{{ route('admin.gzsubdomain.domains.update', $domain->id) }}" id="domain-form">
                    {!! csrf_field() !!}
                    <div class="box-body">
                        <div class="form-group">
                            <label for="domain" class="control-label">Domain <span class="text-danger">*</span></label>
                            <input type="text" id="domain" name="domain" class="form-control" value="{{ old('domain', $domain->domain) }}" placeholder="example.com" required>
                            <p class="text-muted">
                                <small>Root domain without subdomain or protocol (e.g., example.com, not www.example.com or https://example.com)</small>
                            </p>
                            @if ($errors->has('domain'))
                                <p class="text-danger small">{{ $errors->first('domain') }}</p>
                            @endif
                        </div>

                        <div class="form-group">
                            <label for="zone_id" class="control-label">Cloudflare Zone ID <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" id="zone_id" name="zone_id" class="form-control" value="{{ old('zone_id', $domain->zone_id) }}" placeholder="abc123..." required>
                                <span class="input-group-btn">
                                    <button type="button" class="btn btn-info" id="auto-detect-zone">
                                        <i class="fa fa-magic"></i> Auto-detect
                                    </button>
                                </span>
                            </div>
                            <p class="text-muted">
                                <small>
                                    <strong>How to find Zone ID:</strong><br>
                                    1. Go to your Cloudflare dashboard<br>
                                    2. Select the domain<br>
                                    3. Scroll down to find "Zone ID" in the Overview section (right sidebar)<br>
                                    4. Or use the "Auto-detect" button to fetch it automatically
                                </small>
                            </p>
                            @if ($errors->has('zone_id'))
                                <p class="text-danger small">{{ $errors->first('zone_id') }}</p>
                            @endif
                        </div>

                        <div class="form-group">
                            <label for="record_type" class="control-label">DNS Record Type <span class="text-danger">*</span></label>
                            <select id="record_type" name="record_type" class="form-control" required>
                                <option value="A" {{ old('record_type', $domain->record_type) == 'A' ? 'selected' : '' }}>A Record (Direct IP)</option>
                                <option value="CNAME" {{ old('record_type', $domain->record_type) == 'CNAME' ? 'selected' : '' }}>CNAME Record (Alias)</option>
                                <option value="SRV" {{ old('record_type', $domain->record_type) == 'SRV' ? 'selected' : '' }}>SRV Record (Service)</option>
                            </select>
                            <p class="text-muted">
                                <small>
                                    <strong>A Record:</strong> Points directly to server IP address (most common)<br>
                                    <strong>CNAME:</strong> Creates an alias to another domain<br>
                                    <strong>SRV:</strong> Service record with protocol information (advanced)
                                </small>
                            </p>
                            @if ($errors->has('record_type'))
                                <p class="text-danger small">{{ $errors->first('record_type') }}</p>
                            @endif
                        </div>

                        <div class="form-group" id="target-hostname-group" style="display: none;">
                            <label for="target_hostname" class="control-label">Target Hostname (for SRV records)</label>
                            <input type="text" id="target_hostname" name="target_hostname" class="form-control" value="{{ old('target_hostname', $domain->target_hostname) }}" placeholder="node1.ngzhost.pl">
                            <p class="text-muted">
                                <small>
                                    <strong>Required for SRV records.</strong> This is the hostname that SRV records will point to.<br>
                                    Example: If your server runs on <code>node1.ngzhost.pl</code>, enter that here.<br>
                                    Make sure this hostname resolves to your server's IP address.
                                </small>
                            </p>
                            @if ($errors->has('target_hostname'))
                                <p class="text-danger small">{{ $errors->first('target_hostname') }}</p>
                            @endif
                        </div>

                        <div class="form-group">
                            <label class="control-label">Status</label>
                            <div>
                                <label class="checkbox-inline">
                                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $domain->is_active) ? 'checked' : '' }}>
                                    Active
                                </label>
                                <p class="text-muted"><small>Only active domains are available for subdomain creation.</small></p>
                            </div>
                            @if($domain->subdomains->count() > 0 && !old('is_active', $domain->is_active))
                                <div class="callout callout-warning">
                                    <h4><i class="icon fa fa-warning"></i> Warning</h4>
                                    <p>
                                        This domain has {{ $domain->subdomains->count() }} active subdomain(s). 
                                        Deactivating it will prevent users from creating new subdomains, 
                                        but existing subdomains will continue to work.
                                    </p>
                                </div>
                            @endif
                        </div>

                        <div class="callout callout-info">
                            <h4><i class="icon fa fa-info"></i> Important Information</h4>
                            <p>
                                • Changing the domain or Zone ID will affect all existing subdomains<br>
                                • Make sure the domain is already added to your Cloudflare account<br>
                                • The Cloudflare API token must have "Edit DNS" permissions for this zone<br>
                                • Existing DNS records will remain unchanged
                            </p>
                        </div>
                    </div>
                    <div class="box-footer">
                        <a href="{{ route('admin.gzsubdomain.index') }}?tab=tab_domains" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary pull-right">
                            <i class="fa fa-save"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>

            <!-- Danger Zone -->
            <div class="box box-danger">
                <div class="box-header with-border">
                    <h3 class="box-title">Danger Zone</h3>
                </div>
                <div class="box-body">
                    <p class="text-muted">
                        Deleting this domain will permanently remove it and all associated subdomains from the database. 
                        DNS records in Cloudflare will also be deleted.
                    </p>
                    @if($domain->subdomains->count() > 0)
                        <div class="callout callout-danger">
                            <h4><i class="icon fa fa-exclamation-triangle"></i> Critical Warning</h4>
                            <p>
                                <strong>This domain has {{ $domain->subdomains->count() }} active subdomain(s)!</strong><br>
                                Deleting this domain will permanently remove all these subdomains and their DNS records from Cloudflare.
                                This action cannot be undone!
                            </p>
                            <p class="text-muted">
                                <small>Affected subdomains:</small>
                            </p>
                            <ul style="max-height: 200px; overflow-y: auto;">
                                @foreach($domain->subdomains->take(10) as $subdomain)
                                    <li><code>{{ $subdomain->subdomain }}.{{ $domain->domain }}</code> - Server: {{ $subdomain->server->name ?? 'Deleted' }}</li>
                                @endforeach
                                @if($domain->subdomains->count() > 10)
                                    <li><em>... and {{ $domain->subdomains->count() - 10 }} more</em></li>
                                @endif
                            </ul>
                        </div>
                    @endif
                    <button type="button" class="btn btn-danger" id="delete-domain-btn" data-domain-id="{{ $domain->id }}" data-subdomain-count="{{ $domain->subdomains->count() }}">
                        <i class="fa fa-trash"></i> Delete Domain
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        $(document).ready(function() {
            // Auto-detect Cloudflare Zone ID
            $('#auto-detect-zone').click(function() {
                const btn = $(this);
                const domainInput = $('#domain');
                const zoneIdInput = $('#zone_id');
                const domain = domainInput.val().trim();
                
                if (!domain) {
                    swal('Error!', 'Please enter a domain first.', 'error');
                    domainInput.focus();
                    return;
                }
                
                // Basic domain validation
                const domainRegex = /^[a-zA-Z0-9][a-zA-Z0-9-]{0,61}[a-zA-Z0-9]?\.[a-zA-Z]{2,}$/;
                if (!domainRegex.test(domain)) {
                    swal('Error!', 'Please enter a valid domain name (e.g., example.com).', 'error');
                    domainInput.focus();
                    return;
                }
                
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Detecting...');
                
                $.ajax({
                    url: '{{ route('admin.gzsubdomain.domains.create') }}',
                    type: 'GET',
                    data: {
                        action: 'detect_zone',
                        domain: domain
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success && response.zone_id) {
                            zoneIdInput.val(response.zone_id);
                            swal('Success!', 'Zone ID detected: ' + response.zone_id, 'success');
                        } else {
                            swal('Not Found', response.message || 'Could not find zone for this domain. Please enter it manually.', 'warning');
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = 'Failed to detect zone ID. Please enter it manually.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        swal('Error!', errorMsg, 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html('<i class="fa fa-magic"></i> Auto-detect');
                    }
                });
            });

            // Form validation
            $('#domain-form').submit(function(e) {
                const domain = $('#domain').val().trim();
                const zoneId = $('#zone_id').val().trim();
                
                if (!domain || !zoneId) {
                    e.preventDefault();
                    swal('Error!', 'Please fill in all required fields.', 'error');
                    return false;
                }
                
                // Validate domain format
                const domainRegex = /^[a-zA-Z0-9][a-zA-Z0-9-]{0,61}[a-zA-Z0-9]?\.[a-zA-Z]{2,}$/;
                if (!domainRegex.test(domain)) {
                    e.preventDefault();
                    swal('Error!', 'Please enter a valid domain name (e.g., example.com).', 'error');
                    $('#domain').focus();
                    return false;
                }
                
                return true;
            });

            // Show/hide target hostname field based on record type
            function toggleTargetHostname() {
                const recordType = $('#record_type').val();
                if (recordType === 'SRV') {
                    $('#target-hostname-group').slideDown();
                } else {
                    $('#target-hostname-group').slideUp();
                }
            }
            
            // Initial check
            toggleTargetHostname();
            
            // On change
            $('#record_type').change(toggleTargetHostname);

            // Domain input auto-formatting
            $('#domain').on('blur', function() {
                let domain = $(this).val().trim().toLowerCase();
                // Remove protocol if present
                domain = domain.replace(/^(https?:\/\/)?(www\.)?/, '');
                // Remove trailing slash
                domain = domain.replace(/\/$/, '');
                $(this).val(domain);
            });

            // Delete domain
            $('#delete-domain-btn').click(function() {
                const domainId = $(this).data('domain-id');
                const subdomainCount = $(this).data('subdomain-count');
                
                let warningText = 'Are you sure you want to delete this domain? This action cannot be undone!';
                
                if (subdomainCount > 0) {
                    warningText = 'WARNING: This domain has ' + subdomainCount + ' active subdomain(s)!\n\n' +
                                  'Deleting this domain will permanently remove all subdomains and their DNS records from Cloudflare.\n\n' +
                                  'This action CANNOT be undone!\n\n' +
                                  'Are you absolutely sure you want to continue?';
                }
                
                swal({
                    title: 'Delete Domain?',
                    text: warningText,
                    type: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d9534f',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: subdomainCount > 0 ? 'Yes, delete everything!' : 'Yes, delete it!',
                    closeOnConfirm: false,
                    showLoaderOnConfirm: true
                }, function() {
                    $.ajax({
                        url: '/admin/gzsubdomain/domains/' + domainId,
                        type: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(response) {
                            swal({
                                title: 'Deleted!',
                                text: response.message || 'Domain has been deleted successfully.',
                                type: 'success'
                            }, function() {
                                window.location.href = '{{ route('admin.gzsubdomain.index') }}?tab=tab_domains';
                            });
                        },
                        error: function(xhr) {
                            swal('Error!', xhr.responseJSON?.message || 'Failed to delete domain.', 'error');
                        }
                    });
                });
            });
        });
    </script>
@endsection