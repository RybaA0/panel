@extends('layouts.admin')

@section('title')
    GZ Free Servers
@endsection

@section('content-header')
    <h1>GZ Free Servers<small>Manage free server packages</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">GZ Free Servers</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-xs-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Free Server Packages</h3>
                <div class="box-tools">
                    <a href="{{ route('admin.gzfreeservers.create') }}" class="btn btn-sm btn-success">
                        <i class="fa fa-plus"></i> Create New Package
                    </a>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Eggs</th>
                            <th>Nodes</th>
                            <th>Resources</th>
                            <th>Active</th>
                            <th>Servers</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($packages as $package)
                            <tr>
                                <td>{{ $package->id }}</td>
                                <td>
                                    <strong>{{ $package->name }}</strong>
                                    @if($package->description)
                                        <br><small class="text-muted">{{ Str::limit($package->description, 50) }}</small>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $eggs = $package->getEggs();
                                    @endphp
                                    @if($eggs->count() > 0)
                                        @foreach($eggs->take(2) as $egg)
                                            <span class="label label-info">{{ $egg->name }}</span><br>
                                        @endforeach
                                        @if($eggs->count() > 2)
                                            <small class="text-muted">+{{ $eggs->count() - 2 }} more</small>
                                        @endif
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $nodes = $package->getNodes();
                                    @endphp
                                    @if($nodes->count() > 0)
                                        @foreach($nodes->take(2) as $node)
                                            <span class="label label-primary">{{ $node->name }}</span><br>
                                        @endforeach
                                        @if($nodes->count() > 2)
                                            <small class="text-muted">+{{ $nodes->count() - 2 }} more</small>
                                        @endif
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                                <td>
                                    <small>
                                        <i class="fa fa-microchip"></i> {{ $package->cpu }}%<br>
                                        <i class="fa fa-memory"></i> {{ $package->memory }} MB<br>
                                        <i class="fa fa-hdd-o"></i> {{ $package->disk }} MB
                                    </small>
                                </td>
                                <td>
                                    @if($package->is_active)
                                        <span class="label label-success">Active</span>
                                    @else
                                        <span class="label label-default">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="label label-default">{{ $package->servers()->count() }}</span>
                                </td>
                                <td>
                                    <a href="{{ route('admin.gzfreeservers.edit', $package->id) }}" class="btn btn-xs btn-primary">
                                        <i class="fa fa-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-xs btn-danger" data-action="delete" data-id="{{ $package->id }}">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    <p style="margin: 20px 0;">No free server packages found. Create one to get started!</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        $(document).ready(function() {
            $('[data-action="delete"]').click(function() {
                const packageId = $(this).data('id');
                const row = $(this).closest('tr');
                
                swal({
                    title: 'Delete Package',
                    text: 'Are you sure you want to delete this package? This action cannot be undone.',
                    type: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d9534f',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Yes, delete it!'
                }, function() {
                    $.ajax({
                        url: '/admin/gzfreeservers/delete/' + packageId,
                        type: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function() {
                            row.fadeOut(function() {
                                $(this).remove();
                            });
                            swal('Deleted!', 'Package has been deleted.', 'success');
                        },
                        error: function(xhr) {
                            swal('Error!', xhr.responseJSON?.message || 'Failed to delete package.', 'error');
                        }
                    });
                });
            });
        });
    </script>
@endsection