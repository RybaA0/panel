@extends('layouts.admin')

@section('title')
    Add Domain
@endsection

@section('content-header')
    <h1>Add Domain<small>Add a new domain for subdomain management</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.gzsubdomain.index') }}">GZ Subdomain</a></li>
        <li class="active">Add Domain</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Domain Details</h3>
                </div>
                <form method="POST" action="{{ route('admin.gzsubdomain.domains.store') }}" id="domain-form">
                    {!! csrf_field() !!}
                    <div class="box-body">
                        <div class="form-group">
                            <label for="domain" class="control-label">Domain <span class="text-danger">*</span></label>
                            <input type="text" id="domain" name="domain" class="form-control" value="{{ old('domain') }}" placeholder="example.com" required>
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
                                <input type="text" id="zone_id" name="zone_id" class="form-control" value="{{ old('zone_id') }}" placeholder="abc123..." required>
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
                                <option value="">Select Record Type</option>
                                <option value="A" {{ old('record_type') == 'A' ? 'selected' : '' }}>A Record (IP Address)</option>
                                <option value="CNAME" {{ old('record_type') == 'CNAME' ? 'selected' : '' }}>CNAME Record (Domain Alias)</option>
                                <option value="SRV" {{ old('record_type') == 'SRV' ? 'selected' : '' }}>SRV Record (Service with Port)</option>
                            </select>
                            <p class="text-muted">
                                <small>
                                    <strong>A Record:</strong> Points subdomain directly to server IP<br>
                                    <strong>CNAME:</strong> Points subdomain to another domain<br>
                                    <strong>SRV:</strong> Points subdomain to server IP with port (for game servers)
                                </small>
                            </p>
                            @if ($errors->has('record_type'))
                                <p class="text-danger small">{{ $errors->first('record_type') }}</p>
                            @endif
                        </div>

                        <div class="form-group" id="target-hostname-group" style="display: none;">
                            <label for="target_hostname" class="control-label">Target Hostname (for SRV records)</label>
                            <input type="text" id="target_hostname" name="target_hostname" class="form-control" value="{{ old('target_hostname') }}" placeholder="node1.ngzhost.pl">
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
                                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                                    Active
                                </label>
                                <p class="text-muted"><small>Only active domains are available for subdomain creation.</small></p>
                            </div>
                        </div>

                        <div class="callout callout-info">
                            <h4><i class="icon fa fa-info"></i> Important Information</h4>
                            <p>
                                • Make sure the domain is already added to your Cloudflare account<br>
                                • The Cloudflare API token must have "Edit DNS" permissions for this zone<br>
                                • Subdomains will be created as A records pointing to server IPs<br>
                                • You can manage multiple domains for users to choose from
                            </p>
                        </div>
                    </div>
                    <div class="box-footer">
                        <a href="{{ route('admin.gzsubdomain.index') }}?tab=tab_domains" class="btn btn-default">
                            <i class="fa fa-arrow-left"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-primary pull-right">
                            <i class="fa fa-save"></i> Add Domain
                        </button>
                    </div>
                </form>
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
        });
    </script>
@endsection