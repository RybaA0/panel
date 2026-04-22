@extends('layouts.admin')

@section('title')
    All Subdomains
@endsection

@section('content-header')
    <h1>All Subdomains<small>View and manage all created subdomains</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.gzsubdomain.index') }}">GZ Subdomain</a></li>
        <li class="active">All Subdomains</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <div class="col-xs-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Subdomain Management</h3>
                    <div class="box-tools">
                        <a href="{{ route('admin.gzsubdomain.index') }}" class="btn btn-sm btn-primary">
                            <i class="fa fa-arrow-left"></i> Back to Settings
                        </a>
                    </div>
                </div>
                
                <!-- Filters -->
                <div class="box-body">
                    <form method="GET" action="{{ route('admin.gzsubdomain.subdomains') }}">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <option value="">All Statuses</option>
                                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                                        <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>Failed</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Domain</label>
                                    <select name="domain_id" class="form-control">
                                        <option value="">All Domains</option>
                                        @foreach($domains as $domain)
                                            <option value="{{ $domain->id }}" {{ request('domain_id') == $domain->id ? 'selected' : '' }}>
                                                {{ $domain->domain }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Search</label>
                                    <input type="text" name="search" class="form-control" placeholder="Subdomain name..." value="{{ request('search') }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fa fa-search"></i> Filter
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="box-body table-responsive no-padding">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Subdomain</th>
                                <th>Domain</th>
                                <th>Server</th>
                                <th>Target</th>
                                <th>Status</th>
                                <th>User</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($subdomains as $subdomain)
                                <tr>
                                    <td>{{ $subdomain->id }}</td>
                                    <td>
                                        <a href="http://{{ $subdomain->full_domain }}" target="_blank" class="text-primary">
                                            <strong>{{ $subdomain->full_domain }}</strong>
                                            <i class="fa fa-external-link" style="font-size: 10px;"></i>
                                        </a>
                                    </td>
                                    <td>{{ $subdomain->domain->domain }}</td>
                                    <td>
                                        @if($subdomain->server)
                                            <a href="{{ route('admin.servers.view', $subdomain->server->id) }}">
                                                {{ $subdomain->server->name }}
                                            </a>
                                        @else
                                            <span class="text-muted">Deleted</span>
                                        @endif
                                    </td>
                                    <td>
                                        <code>{{ $subdomain->target }}:{{ $subdomain->port }}</code>
                                    </td>
                                    <td>
                                        @if($subdomain->status === 'active')
                                            <span class="label label-success">Active</span>
                                        @elseif($subdomain->status === 'pending')
                                            <span class="label label-warning">Pending</span>
                                        @else
                                            <span class="label label-danger">Failed</span>
                                        @endif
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
                                    <td>{{ $subdomain->created_at->format('Y-m-d H:i') }}</td>
                                    <td>
                                        <button type="button" class="btn btn-xs btn-info" data-action="sync-subdomain" data-id="{{ $subdomain->id }}" title="Sync">
                                            <i class="fa fa-refresh"></i>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-danger" data-action="delete-subdomain" data-id="{{ $subdomain->id }}" title="Delete">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted">
                                        <p style="margin: 20px 0;">No subdomains found.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($subdomains->hasPages())
                    <div class="box-footer clearfix">
                        {{ $subdomains->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        $(document).ready(function() {
            // Sync subdomain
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
                    success: function() {
                        swal('Success!', 'Subdomain synced successfully.', 'success');
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    },
                    error: function(xhr) {
                        swal('Error!', xhr.responseJSON?.message || 'Failed to sync subdomain.', 'error');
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
                    text: 'Are you sure? This will remove the DNS record from Cloudflare.',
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