@extends('layouts.admin')

@section('title')
    Admin Logs
@endsection

@section('content-header')
    <h1>Admin Activity Logs<small>Last 100 administrator actions in the panel</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">Logs</li>
    </ol>
@endsection

@section('content')
<div class="row">
    <div class="col-xs-12">
        <div class="box box-primary">
            <div class="box-header with-border">
                <h3 class="box-title">Filters</h3>
                <div class="box-tools">
                    <button type="button" class="btn btn-box-tool" data-widget="collapse">
                        <i class="fa fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="box-body">
                <form method="GET" action="{{ route('admin.logs.index') }}">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Administrator</label>
                                <select name="admin_id" class="form-control">
                                    <option value="">All Administrators</option>
                                    @foreach($admins as $admin)
                                        <option value="{{ $admin->id }}" {{ $filters['admin_id'] == $admin->id ? 'selected' : '' }}>
                                            {{ $admin->username }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Category</label>
                                <select name="category" class="form-control">
                                    <option value="">All Categories</option>
                                    @foreach($categories as $key => $name)
                                        <option value="{{ $key }}" {{ $filters['category'] == $key ? 'selected' : '' }}>
                                            {{ $name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Date From</label>
                                <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Date To</label>
                                <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <div>
                                    <button type="submit" class="btn btn-primary btn-block">
                                        <i class="fa fa-filter"></i> Filter
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    @if($filters['admin_id'] || $filters['category'] || $filters['date_from'] || $filters['date_to'])
                        <div class="row">
                            <div class="col-md-12">
                                <a href="{{ route('admin.logs.index') }}" class="btn btn-default">
                                    <i class="fa fa-times"></i> Clear Filters
                                </a>
                            </div>
                        </div>
                    @endif
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-xs-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Activity Logs</h3>
                <div class="box-tools">
                    <span class="label label-info">Showing last 100 actions</span>
                </div>
            </div>
            <div class="box-body table-responsive no-padding">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th style="width: 50px;">#</th>
                            <th style="width: 150px;">Administrator</th>
                            <th style="width: 120px;">Category</th>
                            <th>Action Description</th>
                            <th style="width: 120px;">IP</th>
                            <th style="width: 80px;">Method</th>
                            <th style="width: 150px;">Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td>{{ $log->id }}</td>
                                <td>
                                    @if($log->admin)
                                        <a href="{{ route('admin.users.view', $log->admin_id) }}">
                                            {{ $log->admin_username }}
                                        </a>
                                    @else
                                        <span class="text-muted">{{ $log->admin_username }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="label label-default">
                                        <i class="fa {{ $log->category_icon }}"></i>
                                        {{ $categories[$log->action_category] ?? $log->action_category }}
                                    </span>
                                </td>
                                <td>
                                    {{ $log->description }}
                                    @if($log->details)
                                        <button type="button" class="btn btn-xs btn-default" data-toggle="modal" data-target="#details-modal-{{ $log->id }}">
                                            <i class="fa fa-info-circle"></i> Details
                                        </button>
                                    @endif
                                </td>
                                <td>
                                    <code>{{ $log->ip_address }}</code>
                                </td>
                                <td>
                                    <span class="label label-{{ $log->method_badge }}">
                                        {{ $log->method }}
                                    </span>
                                </td>
                                <td>
                                    <span data-toggle="tooltip" title="{{ $log->created_at->format('d.m.Y H:i:s') }}">
                                        {{ $log->time_ago }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    <i class="fa fa-info-circle"></i> No logs to display
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="box-footer clearfix">
                    <div class="pull-right">
                        {{ $logs->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<!-- Modals (outside table for proper rendering) -->
@foreach($logs as $log)
    @if($log->details)
        <div class="modal fade" id="details-modal-{{ $log->id }}" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Zamknij">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title">Szczegóły Akcji #{{ $log->id }}</h4>
                    </div>
                    <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                        <dl class="dl-horizontal">
                            <dt>Administrator:</dt>
                            <dd>{{ $log->admin_username }}</dd>
                            
                            <dt>Akcja:</dt>
                            <dd>{{ $log->description }}</dd>
                            
                            <dt>URL:</dt>
                            <dd><code style="word-break: break-all;">{{ $log->url }}</code></dd>
                            
                            <dt>Metoda HTTP:</dt>
                            <dd><span class="label label-{{ $log->method_badge }}">{{ $log->method }}</span></dd>
                            
                            <dt>IP:</dt>
                            <dd><code>{{ $log->ip_address }}</code></dd>
                            
                            <dt>User Agent:</dt>
                            <dd><small style="word-break: break-word;">{{ $log->user_agent }}</small></dd>
                            
                            <dt>Data:</dt>
                            <dd>{{ $log->created_at->format('d.m.Y H:i:s') }}</dd>
                        </dl>

                        <hr>
                        <h5><strong>Dodatkowe Szczegóły:</strong></h5>
                        <pre style="max-height: 300px; overflow-y: auto; white-space: pre-wrap; word-break: break-word;">{{ json_encode($log->details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-dismiss="modal">Zamknij</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endforeach
@endsection

@section('footer-scripts')
    @parent
    <script>
        $(function() {
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>
@endsection