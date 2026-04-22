@extends('layouts.admin')

@section('title')
    Create Free Server Package
@endsection

@section('content-header')
    <h1>Create Free Server Package<small>Add a new free server package</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.gzfreeservers.index') }}">GZ Free Servers</a></li>
        <li class="active">Create</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-md-12">
        <form action="{{ route('admin.gzfreeservers.store') }}" method="POST">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Package Information</h3>
                </div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="name">Package Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="name" class="form-control" value="{{ old('name') }}" required>
                                <p class="text-muted small">Display name for this package</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="is_active">Status</label>
                                <select name="is_active" id="is_active" class="form-control">
                                    <option value="1" selected>Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                                <p class="text-muted small">Only active packages can be used</p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea name="description" id="description" class="form-control" rows="3">{{ old('description') }}</textarea>
                                <p class="text-muted small">Optional description for users</p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="image">Image URL <span class="text-danger">*</span></label>
                                <input type="text" name="image" id="image" class="form-control" value="{{ old('image') }}" required>
                                <p class="text-muted small">URL to package image (e.g., https://example.com/image.png)</p>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h4>Server Configuration</h4>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="egg_ids">Eggs <span class="text-danger">*</span></label>
                                <select name="egg_ids[]" id="egg_ids" class="form-control" multiple required style="height: 150px;">
                                    @foreach($eggs as $egg)
                                        <option value="{{ $egg->id }}">{{ $egg->name }}</option>
                                    @endforeach
                                </select>
                                <p class="text-muted small">Hold Ctrl/Cmd to select multiple eggs</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="node_ids">Nodes <span class="text-danger">*</span></label>
                                <select name="node_ids[]" id="node_ids" class="form-control" multiple required style="height: 150px;">
                                    @foreach($nodes as $node)
                                        <option value="{{ $node->id }}">{{ $node->name }}</option>
                                    @endforeach
                                </select>
                                <p class="text-muted small">Hold Ctrl/Cmd to select multiple nodes</p>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="cpu">CPU Limit (%) <span class="text-danger">*</span></label>
                                <input type="number" name="cpu" id="cpu" class="form-control" value="{{ old('cpu', 100) }}" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="memory">Memory (MB) <span class="text-danger">*</span></label>
                                <input type="number" name="memory" id="memory" class="form-control" value="{{ old('memory', 512) }}" min="128" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="disk">Disk (MB) <span class="text-danger">*</span></label>
                                <input type="number" name="disk" id="disk" class="form-control" value="{{ old('disk', 1024) }}" min="512" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="swap">Swap (MB)</label>
                                <input type="number" name="swap" id="swap" class="form-control" value="{{ old('swap', 0) }}" min="0">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="io">IO Weight</label>
                                <input type="number" name="io" id="io" class="form-control" value="{{ old('io', 500) }}" min="10" max="1000">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="database_limit">Database Limit</label>
                                <input type="number" name="database_limit" id="database_limit" class="form-control" value="{{ old('database_limit', 0) }}" min="0">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="allocation_limit">Allocation Limit</label>
                                <input type="number" name="allocation_limit" id="allocation_limit" class="form-control" value="{{ old('allocation_limit', 1) }}" min="1">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="backup_limit">Backup Limit</label>
                                <input type="number" name="backup_limit" id="backup_limit" class="form-control" value="{{ old('backup_limit', 0) }}" min="0">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="box-footer">
                    {!! csrf_field() !!}
                    <a href="{{ route('admin.gzfreeservers.index') }}" class="btn btn-sm btn-default">Cancel</a>
                    <button type="submit" class="btn btn-sm btn-success pull-right">Create Package</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection