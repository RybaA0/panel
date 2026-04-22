@extends('layouts.admin')

@section('title')
    Custom Plans | {{ $category->title }}
@endsection

@section('content-header')
    <h1>{{ $category->title }} <small>Edit Custom Plan</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.shop.categories.games.categories') }}">Categories</a></li>
        <li><a href="{{ route('admin.shop.categories.games', $category->id) }}">{{ $category->title }}</a></li>
        <li class="active">Edit Custom Plan</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <form method="post" action="{{ route('admin.shop.categories.plans.edit', [$category->id, $plan->id]) }}">
            <div class="col-xs-12 col-sm-6">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title">General Details</h3>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <div class="form-group col-xs-12 col-sm-6">
                                <label for="name">Name</label>
                                <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $plan->name) }}" placeholder="Custom Server Plan">
                            </div>
                            <div class="form-group col-xs-12 col-sm-6">
                                <label for="hide">Show</label>
                                <select id="hide" name="hide" class="form-control">
                                    <option value="0" {{ old('hide', $plan->hide) == 0 ? 'selected' : '' }}>Yes</option>
                                    <option value="1" {{ old('hide', $plan->hide) == 1 ? 'selected' : '' }}>No</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="image_url">Image URL</label>
                            <input type="text" id="image_url" name="image_url" class="form-control" value="{{ old('image_url', $plan->image_url) }}" placeholder="Image URL">
                        </div>
                        <div class="form-group">
                            <label for="short_url">Short URL</label>
                            <input type="text" id="short_url" name="short_url" class="form-control" value="{{ old('short_url', $plan->short_url) }}" placeholder="Short URL">
                        </div>
                    </div>
                </div>

                <div class="box box-warning">
                    <div class="box-header with-border">
                        <h3 class="box-title">Move Plan to Another Category</h3>
                    </div>
                    <div class="box-body">
                        <div class="form-group">
                            <label for="move_category">Category</label>
                            <select id="move_category" class="form-control">
                                <option value="">- Select Category -</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" class="btn btn-warning" id="move_plan_button">Move Plan</button>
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
                                <input type="number" id="price_per_memory" name="price_per_memory" class="form-control" value="{{ old('price_per_memory', $plan->price_per_memory) }}" step="0.001" placeholder="0.001">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                            <p class="text-muted small">E.g. 0.001 = 1 {{ $currency }} per 1 GB (1024 MB)</p>
                        </div>
                        <div class="form-group">
                            <label for="price_per_disk">Price per 1 MB Disk</label>
                            <div class="input-group">
                                <input type="number" id="price_per_disk" name="price_per_disk" class="form-control" value="{{ old('price_per_disk', $plan->price_per_disk) }}" step="0.001" placeholder="0.0005">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="price_per_cpu">Price per 1% CPU</label>
                            <div class="input-group">
                                <input type="number" id="price_per_cpu" name="price_per_cpu" class="form-control" value="{{ old('price_per_cpu', $plan->price_per_cpu) }}" step="0.01" placeholder="0.05">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="price_per_database">Price per 1 Database</label>
                            <div class="input-group">
                                <input type="number" id="price_per_database" name="price_per_database" class="form-control" value="{{ old('price_per_database', $plan->price_per_database) }}" step="0.01" placeholder="1.00">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="price_per_backup">Price per 1 Backup</label>
                            <div class="input-group">
                                <input type="number" id="price_per_backup" name="price_per_backup" class="form-control" value="{{ old('price_per_backup', $plan->price_per_backup) }}" step="0.01" placeholder="0.50">
                                <span class="input-group-addon">{{ $currency }}</span>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="price_per_allocation">Price per 1 IP Address</label>
                            <div class="input-group">
                                <input type="number" id="price_per_allocation" name="price_per_allocation" class="form-control" value="{{ old('price_per_allocation', $plan->price_per_allocation) }}" step="0.01" placeholder="0.50">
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
                                <input type="number" id="min_memory" name="min_memory" class="form-control" value="{{ old('min_memory', $plan->min_memory) }}" placeholder="512">
                            </div>
                            <div class="form-group col-xs-6">
                                <label for="max_memory">Max RAM (MB)</label>
                                <input type="number" id="max_memory" name="max_memory" class="form-control" value="{{ old('max_memory', $plan->max_memory) }}" placeholder="16384">
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-xs-6">
                                <label for="min_disk">Min Disk (MB)</label>
                                <input type="number" id="min_disk" name="min_disk" class="form-control" value="{{ old('min_disk', $plan->min_disk) }}" placeholder="1024">
                            </div>
                            <div class="form-group col-xs-6">
                                <label for="max_disk">Max Disk (MB)</label>
                                <input type="number" id="max_disk" name="max_disk" class="form-control" value="{{ old('max_disk', $plan->max_disk) }}" placeholder="102400">
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-xs-6">
                                <label for="min_cpu">Min CPU (%)</label>
                                <input type="number" id="min_cpu" name="min_cpu" class="form-control" value="{{ old('min_cpu', $plan->min_cpu) }}" placeholder="50">
                            </div>
                            <div class="form-group col-xs-6">
                                <label for="max_cpu">Max CPU (%)</label>
                                <input type="number" id="max_cpu" name="max_cpu" class="form-control" value="{{ old('max_cpu', $plan->max_cpu) }}" placeholder="400">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="max_databases">Max Databases</label>
                            <input type="number" id="max_databases" name="max_databases" class="form-control" value="{{ old('max_databases', $plan->max_databases) }}" placeholder="5">
                        </div>
                        <div class="form-group">
                            <label for="max_backups">Max Backups</label>
                            <input type="number" id="max_backups" name="max_backups" class="form-control" value="{{ old('max_backups', $plan->max_backups) }}" placeholder="5">
                        </div>
                        <div class="form-group">
                            <label for="max_allocations">Max IP Addresses</label>
                            <input type="number" id="max_allocations" name="max_allocations" class="form-control" value="{{ old('max_allocations', $plan->max_allocations) }}" placeholder="5">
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
                            <input type="number" id="base_days" name="base_days" class="form-control" value="{{ old('base_days', $plan->base_days) }}" placeholder="60">
                            <p class="text-muted small">E.g. 60 days - base package duration</p>
                        </div>
                        <div class="form-group">
                            <label for="price_per_day">Price per Additional Day</label>
                            <div class="input-group">
                                <input type="number" id="price_per_day" name="price_per_day" class="form-control" value="{{ old('price_per_day', $plan->price_per_day) }}" step="0.01" placeholder="0.10">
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
                                    <option value="{{ $egg->id }}" {{ old('egg_id', $plan->egg_id) == $egg->id ? 'selected' : '' }}>{{ $egg->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="node_ids">Available Node(s)</label>
                            <select id="node_ids" name="node_ids[]" class="form-control" multiple>
                                @foreach ($nodes as $node)
                                    <option value="{{ $node->id }}" {{ in_array($node->id, explode(',', old('node_ids', $plan->node_ids))) ? 'selected' : '' }}>{{ $node->name }}</option>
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
                        <button class="btn btn-success pull-right" type="submit">Save Changes</button>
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

        $('#move_category').select2({
            placeholder: '- Select Category -',
        });

        $('#move_plan_button').click(function (event) {
            event.preventDefault();
            let categoryId = $('#move_category').val();

            if (!categoryId) {
                swal({
                    type: 'error',
                    title: 'Error',
                    text: 'Please select a category first.'
                });
                return;
            }

            swal({
                title: 'Move Plan',
                type: 'warning',
                text: 'Are you sure you want to move this plan to another category?',
                showCancelButton: true,
                confirmButtonText: 'Move',
                confirmButtonColor: '#f39c12',
                closeOnConfirm: false,
                showLoaderOnConfirm: true,
                cancelButtonText: 'Cancel',
            }, function () {
                $.ajax({
                    method: 'POST',
                    url: '{{ route('admin.shop.categories.plans.move', [$category->id, $plan->id]) }}',
                    headers: {'X-CSRF-TOKEN': $('meta[name="_token"]').attr('content')},
                    data: {
                        category_id: categoryId,
                    }
                }).done((data) => {
                    window.location.href = data.redirect;
                }).fail((jqXHR) => {
                    swal({
                        type: 'error',
                        title: 'Error',
                        text: (typeof jqXHR.responseJSON.errors !== 'undefined') ? jqXHR.responseJSON.errors[0].detail : 'A system error has occurred!'
                    });
                });
            });
        });
    </script>
@endsection