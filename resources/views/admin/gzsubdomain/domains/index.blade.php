@extends('layouts.admin')

@section('title')
    Domain Management
@endsection

@section('content-header')
    <h1>Domain Management<small>Manage domains for subdomain system</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.gzsubdomain.index') }}">GZ Subdomain</a></li>
        <li class="active">Domains</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <div class="col-xs-12">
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
                                <th>Record Type</th>
                                <th>Status</th>
                                <th>Subdomains</th>
                                <th>Created</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($domains as $domain)
                                <tr>
                                    <td>{{ $domain->id }}</td>
                                    <td>
                                        <strong>{{ $domain->domain }}</strong>
                                        @if($domain->description)
                                            <br><small class="text-muted">{{ $domain->description }}</small>
                                        @endif
                                    </td>
                                    <td>
                                        @if($domain->cloudflare_zone_id)
                                            <code>{{ Str::limit($domain->cloudflare_zone_id, 20) }}</code>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="label label-{{ $domain->record_type_badge }}">
                                            {{ $domain->record_type }}
                                        </span>
                                    </td>
                                    <td>
                                        @if($domain->is_active)
                                            <span class="label label-success">Active</span>
                                        @else
                                            <span class="label label-default">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge">{{ $domain->subdomains_count ?? 0 }}</span>
                                    </td>
                                    <td>{{ $domain->created_at->format('Y-m-d') }}</td>
                                    <td class="text-center">
                                        <a href="{{ route('admin.gzsubdomain.domains.edit', $domain->id) }}" class="btn btn-xs btn-primary" title="Edit">
                                            <i class="fa fa-pencil"></i>
                                        </a>
                                        <button type="button" class="btn btn-xs btn-danger" data-action="delete-domain" data-id="{{ $domain->id }}" title="Delete">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted">
                                        <p style="margin: 20px 0;">
                                            No domains found. <a href="{{ route('admin.gzsubdomain.domains.create') }}">Add your first domain</a>
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($domains->hasPages())
                    <div class="box-footer clearfix">
                        {{ $domains->links() }}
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
            $('[data-action="delete-domain"]').click(function() {
                const domainId = $(this).data('id');
                const row = $(this).closest('tr');
                
                swal({
                    title: 'Delete Domain',
                    text: 'Are you sure? This will also delete all subdomains using this domain.',
                    type: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d9534f',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'Cancel'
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
                                
                                // Check if table is empty
                                if ($('tbody tr').length === 0) {
                                    location.reload();
                                }
                            });
                            swal('Deleted!', 'Domain has been deleted.', 'success');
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