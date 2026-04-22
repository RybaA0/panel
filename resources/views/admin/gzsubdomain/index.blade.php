@extends('layouts.admin')

@section('title')
    GZ Subdomain
@endsection

@section('content-header')
    <h1>GZ Subdomain<small>Manage subdomains and Cloudflare integration</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.gzteam.index') }}">GZTEAM Settings</a></li>
        <li class="active">GZ Subdomain</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <div class="col-xs-12">
            <div class="nav-tabs-custom nav-tabs-floating">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#tab_settings" data-toggle="tab">Settings</a></li>
                    <li><a href="#tab_domains" data-toggle="tab">Domains</a></li>
                    <li><a href="#tab_subdomains" data-toggle="tab">All Subdomains</a></li>
                </ul>
                <div class="tab-content">
                    <!-- Settings Tab -->
                    <div class="tab-pane active" id="tab_settings">
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">GZ Subdomain Settings</h3>
                            </div>
                            <form action="{{ route('admin.gzsubdomain.settings') }}" method="POST" id="gzsubdomain-settings-form">
                                <div class="box-body">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label class="control-label">GZ Subdomain Status</label>
                                                <div>
                                                    <div class="btn-group" data-toggle="buttons">
                                                        <label class="btn btn-primary @if(!$enabled) active @endif">
                                                            <input type="radio" name="enabled" autocomplete="off" value="0" @if(!$enabled) checked @endif> Disabled
                                                        </label>
                                                        <label class="btn btn-primary @if($enabled) active @endif">
                                                            <input type="radio" name="enabled" autocomplete="off" value="1" @if($enabled) checked @endif> Enabled
                                                        </label>
                                                    </div>
                                                    <p class="text-muted"><small>Enable or disable subdomain management for all users.</small></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row" id="subdomain-config" style="@if(!$enabled) display: none; @endif">
                                        <div class="col-md-12">
                                            <hr>
                                            <h4>Cloudflare Configuration</h4>
                                            
                                            <div class="form-group">
                                                <label class="control-label">Cloudflare API Token</label>
                                                <input type="password" class="form-control" name="api_token" value="{{ old('api_token', $api_token) }}" placeholder="Your Cloudflare API Token">
                                                <p class="text-muted">
                                                    <small>
                                                        <strong>How to get API Token:</strong><br>
                                                        1. Go to <a href="https://dash.cloudflare.com/profile/api-tokens" target="_blank">Cloudflare API Tokens</a><br>
                                                        2. Click "Create Token" → Use "Edit zone DNS" template<br>
                                                        3. Select the zones you want to manage<br>
                                                        4. Copy the token and paste it here<br><br>
                                                        <strong>Required Permissions:</strong> Zone:DNS:Edit
                                                    </small>
                                                </p>
                                            </div>

                                            <div class="form-group">
                                                <button type="button" class="btn btn-info" id="test-cloudflare">
                                                    <i class="fa fa-flask"></i> Test Cloudflare Connection
                                                </button>
                                                <span id="test-cloudflare-result" style="margin-left: 15px;"></span>
                                            </div>

                                            <hr>
                                            <h4>Subdomain Limits</h4>

                                            <div class="form-group">
                                                <label class="control-label">Max Subdomains per Server</label>
                                                <input type="number" class="form-control" name="max_per_server" value="{{ old('max_per_server', $max_per_server) }}" min="0" max="10" style="max-width: 200px;">
                                                <p class="text-muted">
                                                    <small>Maximum number of subdomains each server can have (0 = unlimited).</small>
                                                </p>
                                            </div>

                                            <hr>
                                            <h4>Notifications</h4>

                                            <div class="form-group">
                                                <label class="control-label">Discord Notifications</label>
                                                <div>
                                                    <label class="checkbox-inline">
                                                        <input type="checkbox" name="discord_notifications" value="1" @if($discord_notifications) checked @endif>
                                                        Enable subdomain notifications
                                                    </label>
                                                    <p class="text-muted"><small>Send Discord notifications when users create/delete subdomains.</small></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="callout callout-info">
                                                <h4><i class="icon fa fa-info"></i> About GZ Subdomain</h4>
                                                <p>
                                                    <strong>GZ Subdomain</strong> allows users to create custom subdomains for their game servers using Cloudflare DNS.<br><br>
                                                    
                                                    <strong>Features:</strong><br>
                                                    • Automatic DNS record creation via Cloudflare API<br>
                                                    • Multiple domains support<br>
                                                    • Per-server subdomain limits<br>
                                                    • Discord notifications for subdomain actions<br>
                                                    • Automatic cleanup when servers are deleted<br><br>
                                                    
                                                    <strong>Setup:</strong><br>
                                                    1. Configure Cloudflare API Token above<br>
                                                    2. Add domains in the "Domains" tab<br>
                                                    3. Users can then create subdomains for their servers<br><br>
                                                    
                                                    <strong>Privacy:</strong> Subdomain data is managed through your Cloudflare account. Only DNS A records are created.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="box-footer">
                                    {!! csrf_field() !!}
                                    <button type="submit" class="btn btn-sm btn-primary pull-right">Save Settings</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Domains Tab -->
                    <div class="tab-pane" id="tab_domains">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <h3 class="box-title">Available Domains</h3>
                                <div class="box-tools">
                                    <a href="{{ route('admin.gzsubdomain.domains.create') }}" class="btn btn-sm btn-success">
                                        <i class="fa fa-plus"></i> Add New Domain
                                    </a>
                                </div>
                            </div>
                            <div class="box-body table-responsive no-padding">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Domain</th>
                                            <th>Zone ID</th>
                                            <th>Active</th>
                                            <th>Subdomains</th>
                                            <th>Created At</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($domains as $domain)
                                            <tr>
                                                <td>{{ $domain->id }}</td>
                                                <td>
                                                    <strong>{{ $domain->domain }}</strong>
                                                </td>
                                                <td>
                                                    <code class="text-muted" style="font-size: 11px;">{{ Str::limit($domain->zone_id, 20) }}</code>
                                                </td>
                                                <td>
                                                    @if($domain->is_active)
                                                        <span class="label label-success">Active</span>
                                                    @else
                                                        <span class="label label-default">Inactive</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="label label-info">{{ $domain->subdomains_count }}</span>
                                                </td>
                                                <td>
                                                    <span class="text-muted" style="font-size: 12px;">{{ $domain->created_at->format('Y-m-d H:i') }}</span>
                                                </td>
                                                <td>
                                                    <a href="{{ route('admin.gzsubdomain.domains.edit', $domain->id) }}" class="btn btn-xs btn-primary">
                                                        <i class="fa fa-pencil"></i>
                                                    </a>
                                                    <button type="button" class="btn btn-xs btn-danger" data-action="delete-domain" data-id="{{ $domain->id }}" data-has-subdomains="{{ $domain->subdomains_count > 0 }}">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center text-muted">
                                                    <p style="margin: 20px 0;">No domains configured. Add a domain to get started!</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- All Subdomains Tab -->
                    <div class="tab-pane" id="tab_subdomains">
                        <div class="box box-info">
                            <div class="box-header with-border">
                                <h3 class="box-title">All Created Subdomains</h3>
                                <div class="box-tools">
                                    <span class="label label-primary">Total: {{ $all_subdomains->count() }}</span>
                                </div>
                            </div>
                            <div class="box-body table-responsive no-padding">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Subdomain</th>
                                            <th>Domain</th>
                                            <th>Server</th>
                                            <th>Server IP</th>
                                            <th>DNS Record ID</th>
                                            <th>Created By</th>
                                            <th>Created At</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($all_subdomains as $subdomain)
                                            <tr>
                                                <td>{{ $subdomain->id }}</td>
                                                <td>
                                                    <a href="http://{{ $subdomain->subdomain }}.{{ $subdomain->domain->domain }}" target="_blank" class="text-primary">
                                                        <strong>{{ $subdomain->subdomain }}.{{ $subdomain->domain->domain }}</strong>
                                                        <i class="fa fa-external-link" style="font-size: 10px;"></i>
                                                    </a>
                                                </td>
                                                <td>{{ $subdomain->domain->domain }}</td>
                                                <td>
                                                    @if($subdomain->server)
                                                        <a href="{{ route('admin.servers.view', $subdomain->server->id) }}" class="text-info">
                                                            {{ $subdomain->server->name }}
                                                        </a>
                                                    @else
                                                        <span class="text-muted">Deleted</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <code>{{ $subdomain->record_value }}</code>
                                                </td>
                                                <td>
                                                    <code class="text-muted" style="font-size: 11px;">{{ Str::limit($subdomain->dns_record_id, 15) }}</code>
                                                </td>
                                                <td>
                                                    @if($subdomain->user)
                                                        <a href="{{ route('admin.users.view', $subdomain->user->id) }}">
                                                            {{ $subdomain->user->email }}
                                                        </a>
                                                    @else
                                                        <span class="text-muted">Unknown</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="text-muted" style="font-size: 12px;">{{ $subdomain->created_at->format('Y-m-d H:i') }}</span>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-xs btn-info" data-action="sync-subdomain" data-id="{{ $subdomain->id }}" title="Sync DNS record">
                                                        <i class="fa fa-refresh"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-danger" data-action="delete-subdomain" data-id="{{ $subdomain->id }}">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="9" class="text-center text-muted">
                                                    <p style="margin: 20px 0;">No subdomains have been created yet.</p>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            @if($all_subdomains->count() >= 50)
                                <div class="box-footer clearfix">
                                    <div class="text-center">
                                        <p class="text-muted">Showing last 50 subdomains. <a href="{{ route('admin.gzsubdomain.subdomains') }}">View all subdomains</a></p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('footer-scripts')
    @parent
    <style>
        .nav-tabs-custom > .tab-content {
            background: transparent !important;
        }
        .tab-pane .box-footer {
            margin: 0 !important;
        }
    </style>
    <script>
        $(document).ready(function() {
            // Handle tab switching from URL query parameter
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab');
            if (tab) {
                $('.nav-tabs a[href="#' + tab + '"]').tab('show');
            }

            // Toggle subdomain configuration visibility
            $('input[name="enabled"]').change(function() {
                if ($(this).val() === '1') {
                    $('#subdomain-config').slideDown();
                } else {
                    $('#subdomain-config').slideUp();
                }
            });

            // Test Cloudflare connection
            $('#test-cloudflare').click(function() {
                const btn = $(this);
                const resultSpan = $('#test-cloudflare-result');
                const apiToken = $('input[name="api_token"]').val();
                
                if (!apiToken) {
                    resultSpan.html('<span class="text-danger"><i class="fa fa-times"></i> Please enter an API token first.</span>');
                    return;
                }
                
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Testing...');
                resultSpan.html('');

                $.ajax({
                    url: '{{ route('admin.gzsubdomain.test-cloudflare') }}',
                    type: 'POST',
                    data: {
                        api_token: apiToken,
                        _token: '{{ csrf_token() }}'
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            resultSpan.html('<span class="text-success"><i class="fa fa-check"></i> ' + response.message + '</span>');
                        } else {
                            resultSpan.html('<span class="text-danger"><i class="fa fa-times"></i> ' + response.message + '</span>');
                        }
                    },
                    error: function(xhr) {
                        let errorMsg = 'An error occurred while testing the connection.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        resultSpan.html('<span class="text-danger"><i class="fa fa-times"></i> ' + errorMsg + '</span>');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html('<i class="fa fa-flask"></i> Test Cloudflare Connection');
                    }
                });
            });

            // Delete domain
            $('[data-action="delete-domain"]').click(function() {
                const domainId = $(this).data('id');
                const hasSubdomains = $(this).data('has-subdomains');
                const row = $(this).closest('tr');
                
                let warningText = 'Are you sure you want to delete this domain?';
                if (hasSubdomains) {
                    warningText += ' This will also delete all subdomains using this domain!';
                }
                
                swal({
                    title: 'Delete Domain',
                    text: warningText,
                    type: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d9534f',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it!'
                }, function() {
                    $.ajax({
                        url: '/admin/gzsubdomain/domains/' + domainId,
                        type: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function() {
                            row.fadeOut(function() {
                                $(this).remove();
                            });
                            swal('Deleted!', 'Domain has been deleted.', 'success');
                        },
                        error: function(xhr) {
                            swal('Error!', xhr.responseJSON?.message || 'Failed to delete domain.', 'error');
                        }
                    });
                });
            });

            // Sync subdomain DNS record
            $('[data-action="sync-subdomain"]').click(function() {
                const btn = $(this);
                const subdomainId = $(this).data('id');
                const originalHtml = btn.html();
                
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
                
                $.ajax({
                    url: '/admin/gzsubdomain/subdomains/' + subdomainId + '/sync',
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        swal('Success!', response.message || 'DNS record synced successfully.', 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    },
                    error: function(xhr) {
                        swal('Error!', xhr.responseJSON?.message || 'Failed to sync DNS record.', 'error');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html(originalHtml);
                    }
                });
            });

            // Delete subdomain
            $('[data-action="delete-subdomain"]').click(function() {
                const subdomainId = $(this).data('id');
                const row = $(this).closest('tr');
                
                swal({
                    title: 'Delete Subdomain',
                    text: 'Are you sure you want to delete this subdomain? This will also remove the DNS record from Cloudflare.',
                    type: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d9534f',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it!'
                }, function() {
                    $.ajax({
                        url: '/admin/gzsubdomain/subdomains/' + subdomainId,
                        type: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function() {
                            row.fadeOut(function() {
                                $(this).remove();
                            });
                            swal('Deleted!', 'Subdomain has been deleted.', 'success');
                        },
                        error: function(xhr) {
                            swal('Error!', xhr.responseJSON?.message || 'Failed to delete subdomain.', 'error');
                        }
                    });
                });
            });
        });
    </script>
@endsection