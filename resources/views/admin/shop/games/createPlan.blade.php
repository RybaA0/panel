@extends('layouts.admin')

@section('title')
    Custom Plans | {{ $category->title }}
@endsection

@section('content-header')
    <h1>{{ $category->title }} <small>Create Custom Plan</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.shop.categories.games.categories') }}">Categories</a></li>
        <li><a href="{{ route('admin.shop.categories.games', $category->id) }}">{{ $category->title }}</a></li>
        <li class="active">Create Custom Plan</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <form method="post" action="{{ route('admin.shop.categories.plans.create', $category->id) }}">
            <div class="col-xs-12 col-sm-6">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">General Details</h3>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="form-group col-xs-12 col-sm-6">
                                <label for="name">Name</label>
                                <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" placeholder="Custom Server Plan">
                            </div>
                            <div class="form-group col-xs-12 col-sm-6">
                                <label for="hide">Show</label>
                                <select id="hide" name="hide" class="form-control">
                                    <option value="0" {{ old('hide', 0) == 0 ? 'selected' : '' }}>Yes</option>
                                    <option value="1" {{ old('hide', 0) == 1 ? 'selected' : '' }}>No</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="image_url">Image URL</label>
                            <input type="text" id="image_url" name="image_url" class="form-control" value="{{ old('image_url') }}" placeholder="Image URL">
                        </div>
                        <div class="form-group">
                            <label for="short_url">Short URL</label>
                            <input type="text" id="short_url" name="short_url" class="form-control" value="{{ old('short_url') }}" placeholder="Short URL">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xs-12 col-sm-6">
                <div class="box box-success">
                    <div class="box-header with-border">
                        <h3 class="box-title">Resource Pricing</h3>
                    </div>
                    <div class="box-body">
                        <div class="form-group">
                            <label for="price_per_memory">Price per 1 MB RAM</label>
                            <div class="input-group">
                                <input type="number" id="price_per_memory" name="price_per_memory" class="form-control" value="{{ old('price_per_memory', 0) }}" step="0.001" placeholder="0.001">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                            <p class="text-muted small">E.g. 0.001 = 1 {{ $currency }} per 1 GB (1024 MB)</p>
                        </div>
                        <div class="form-group">
                            <label for="price_per_disk">Price per 1 MB Disk</label>
                            <div class="input-group">
                                <input type="number" id="price_per_disk" name="price_per_disk" class="form-control" value="{{ old('price_per_disk', 0) }}" step="0.001" placeholder="0.0005">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="price_per_cpu">Price per 1% CPU</label>
                            <div class="input-group">
                                <input type="number" id="price_per_cpu" name="price_per_cpu" class="form-control" value="{{ old('price_per_cpu', 0) }}" step="0.01" placeholder="0.05">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="price_per_database">Price per 1 Database</label>
                            <div class="input-group">
                                <input type="number" id="price_per_database" name="price_per_database" class="form-control" value="{{ old('price_per_database', 0) }}" step="0.01" placeholder="1.00">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="price_per_backup">Price per 1 Backup</label>
                            <div class="input-group">
                                <input type="number" id="price_per_backup" name="price_per_backup" class="form-control" value="{{ old('price_per_backup', 0) }}" step="0.01" placeholder="0.50">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="price_per_allocation">Price per 1 IP Address</label>
                            <div class="input-group">
                                <input type="number" id="price_per_allocation" name="price_per_allocation" class="form-control" value="{{ old('price_per_allocation', 0) }}" step="0.01" placeholder="0.50">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xs-12 col-sm-6">
                <div class="box box-warning">
                    <div class="box-header with-border">
                        <h3 class="box-title">Resource Limits (Min/Max)</h3>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="form-group col-xs-6">
                                <label for="min_memory">Min RAM (MB)</label>
                                <input type="number" id="min_memory" name="min_memory" class="form-control" value="{{ old('min_memory', 512) }}" placeholder="512">
                            </div>
                            <div class="form-group col-xs-6">
                                <label for="max_memory">Max RAM (MB)</label>
                                <input type="number" id="max_memory" name="max_memory" class="form-control" value="{{ old('max_memory', 16384) }}" placeholder="16384">
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-xs-6">
                                <label for="min_disk">Min Disk (MB)</label>
                                <input type="number" id="min_disk" name="min_disk" class="form-control" value="{{ old('min_disk', 1024) }}" placeholder="1024">
                            </div>
                            <div class="form-group col-xs-6">
                                <label for="max_disk">Max Disk (MB)</label>
                                <input type="number" id="max_disk" name="max_disk" class="form-control" value="{{ old('max_disk', 102400) }}" placeholder="102400">
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-xs-6">
                                <label for="min_cpu">Min CPU (%)</label>
                                <input type="number" id="min_cpu" name="min_cpu" class="form-control" value="{{ old('min_cpu', 50) }}" placeholder="50">
                            </div>
                            <div class="form-group col-xs-6">
                                <label for="max_cpu">Max CPU (%)</label>
                                <input type="number" id="max_cpu" name="max_cpu" class="form-control" value="{{ old('max_cpu', 400) }}" placeholder="400">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="max_databases">Max Databases</label>
                            <input type="number" id="max_databases" name="max_databases" class="form-control" value="{{ old('max_databases', 5) }}" placeholder="5">
                        </div>
                        <div class="form-group">
                            <label for="max_backups">Max Backups</label>
                            <input type="number" id="max_backups" name="max_backups" class="form-control" value="{{ old('max_backups', 5) }}" placeholder="5">
                        </div>
                        <div class="form-group">
                            <label for="max_allocations">Max IP Addresses</label>
                            <input type="number" id="max_allocations" name="max_allocations" class="form-control" value="{{ old('max_allocations', 5) }}" placeholder="5">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xs-12 col-sm-6">
                <div class="box box-info">
                    <div class="box-header with-border">
                        <h3 class="box-title">Duration Options</h3>
                    </div>
                    <div class="box-body">
                        <div class="form-group">
                            <label for="base_days">Base Days</label>
                            <input type="number" id="base_days" name="base_days" class="form-control" value="{{ old('base_days', 60) }}" placeholder="60">
                            <p class="text-muted small">E.g. 60 days - base package duration</p>
                        </div>
                        <div class="form-group">
                            <label for="price_per_day">Price per Additional Day</label>
                            <div class="input-group">
                                <input type="number" id="price_per_day" name="price_per_day" class="form-control" value="{{ old('price_per_day', 0) }}" step="0.01" placeholder="0.10">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                            <p class="text-muted small">Price added to total for each day beyond base amount</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xs-12 col-sm-6">
                <div class="box box-danger">
                    <div class="box-header with-border">
                        <h3 class="box-title">Deployment</h3>
                    </div>
                    <div class="box-body">
                        <div class="form-group">
                            <label for="egg_id">Egg</label>
                            <select id="egg_id" name="egg_id" class="form-control">
                                @foreach ($eggs as $egg)
                                    <option value="{{ $egg->id }}" {{ old('egg_id', 0) == $egg->id ? 'selected' : '' }}>{{ $egg->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="node_ids">Available Node(s)</label>
                            <select id="node_ids" name="node_ids[]" class="form-control" multiple>
                                @foreach ($nodes as $node)
                                    <option value="{{ $node->id }}" {{ in_array($node->id, old('node_ids', [])) ? 'selected' : '' }}>{{ $node->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xs-12">
                <div class="box box-success">
                    <div class="box-footer">
                        {!! csrf_field() !!}
                        <a class="btn btn-default" href="{{ route('admin.shop.categories.games', $category->id) }}">Back</a>
                        <button class="btn btn-success pull-right" type="submit">Create Plan</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        $('#egg_id').select2({
            placeholder: '- Select Egg -',
        });

        $('#node_ids').select2({
            placeholder: '- Select Node(s) -',
        });
    </script>
@endsection