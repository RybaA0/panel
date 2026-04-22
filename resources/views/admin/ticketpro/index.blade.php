@extends('layouts.admin')

@section('title')
    TicketPro
@endsection

@section('content-header')
    <h1>TicketPro<small>Support Ticket System</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">TicketPro</li>
    </ol>
@endsection

@section('content')

@if(session('success'))
<div class="alert alert-success alert-dismissible">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    <i class="fa fa-check"></i> {{ session('success') }}
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    <i class="fa fa-times"></i> {{ session('error') }}
</div>
@endif

@if(isset($error) && $error)
<div class="alert alert-danger">
    <i class="fa fa-exclamation-triangle"></i> {{ $error }}
</div>
@endif

@if(isset($settings) && $settings)

@php
    $activeTab = request('tab', 'dashboard');
@endphp

<!-- Tab Navigation -->
<ul class="nav nav-tabs tp-tabs" id="ticketpro-tabs">
    <li class="{{ $activeTab === 'dashboard' ? 'active' : '' }}"><a href="#dashboard" data-toggle="tab"><i class="fa fa-dashboard"></i> Dashboard</a></li>
    <li class="{{ $activeTab === 'tickets' ? 'active' : '' }}"><a href="#tickets" data-toggle="tab"><i class="fa fa-ticket"></i> Tickets</a></li>
    <li class="{{ $activeTab === 'departments' ? 'active' : '' }}"><a href="#departments" data-toggle="tab"><i class="fa fa-building"></i> Departments</a></li>
    <li class="{{ $activeTab === 'statuses' ? 'active' : '' }}"><a href="#statuses" data-toggle="tab"><i class="fa fa-tags"></i> Statuses</a></li>
    <li class="{{ $activeTab === 'settings' ? 'active' : '' }}"><a href="#settings" data-toggle="tab"><i class="fa fa-cogs"></i> Settings</a></li>
</ul>

<div class="tab-content tp-tab-content">

    <!-- Dashboard Tab -->
    <div class="tab-pane {{ $activeTab === 'dashboard' ? 'active' : '' }}" id="dashboard">
        <div class="row" style="margin-top: 20px;">
            <div class="col-md-4">
                <div class="tp-stat tp-stat-open">
                    <h2>{{ $stats['open'] ?? 0 }}</h2>
                    <p>Open Tickets</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="tp-stat tp-stat-closed">
                    <h2>{{ $stats['closed'] ?? 0 }}</h2>
                    <p>Closed Tickets</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="tp-stat tp-stat-total">
                    <h2>{{ $stats['total'] ?? 0 }}</h2>
                    <p>Total Tickets</p>
                </div>
            </div>
        </div>

        <!-- Recent Tickets -->
        <div class="box tp-card" style="margin-top: 20px;">
            <div class="box-header">
                <h3><i class="fa fa-clock-o"></i> Recent Tickets</h3>
            </div>
            <div class="box-body">
                @if(isset($tickets) && $tickets->count() > 0)
                <div class="table-responsive">
                    <table class="table table-hover tp-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Subject</th>
                                <th>User</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Priority</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tickets->take(10) as $ticket)
                            <tr class="tp-ticket-row" data-ticket-id="{{ $ticket->id }}">
                                <td>{{ $ticket->id }}</td>
                                <td><strong>{{ $ticket->subject }}</strong></td>
                                <td>{{ $ticket->username }}</td>
                                <td>{{ $ticket->department_name }}</td>
                                <td><span class="label" style="background-color: {{ $ticket->status_color }};">{{ $ticket->status_name }}</span></td>
                                <td><span class="label tp-priority-{{ $ticket->priority }}">{{ ucfirst($ticket->priority) }}</span></td>
                                <td>{{ \Carbon\Carbon::parse($ticket->created_at)->diffForHumans() }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i> No tickets found.
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Tickets Tab -->
    <div class="tab-pane {{ $activeTab === 'tickets' ? 'active' : '' }}" id="tickets">
        <div style="margin-top: 20px;">
            <!-- Create Ticket Button -->
            <button class="btn btn-success btn-sm pull-right" onclick="document.getElementById('create-ticket-section').style.display='block'">
                <i class="fa fa-plus"></i> Create Ticket
            </button>
            <div class="clearfix"></div>

            <!-- Create Ticket Form (hidden by default) -->
            <div id="create-ticket-section" class="box tp-card" style="display: none; margin-top: 15px;">
                <div class="box-header">
                    <h3><i class="fa fa-plus"></i> Create ticket on behalf of a user</h3>
                    <button class="btn btn-xs btn-default pull-right" onclick="document.getElementById('create-ticket-section').style.display='none'">
                        <i class="fa fa-times"></i>
                    </button>
                </div>
                <div class="box-body">
                    <form method="POST" action="{{ route('admin.ticketpro') }}">
                        @csrf
                        <input type="hidden" name="action" value="create_ticket">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Search User</label>
                                    <input type="text" id="tp-user-search" class="form-control tp-input" placeholder="Username or email..." autocomplete="off">
                                    <div id="tp-user-results" class="tp-search-results"></div>
                                    <input type="hidden" name="user_id" id="tp-selected-user-id">
                                    <small id="tp-selected-user-display" class="text-muted"></small>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Department</label>
                                    <select name="department_id" class="form-control tp-input" required>
                                        @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Priority</label>
                                    <select name="priority" class="form-control tp-input">
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                        <option value="critical">Critical</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Subject</label>
                            <input type="text" name="subject" class="form-control tp-input" required placeholder="Ticket subject...">
                        </div>
                        <div class="form-group">
                            <label>Message</label>
                            <textarea name="message" class="form-control tp-input" rows="4" required placeholder="Message..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-paper-plane"></i> Create Ticket
                        </button>
                    </form>
                </div>
            </div>

            <!-- Tickets List -->
            <div class="box tp-card" style="margin-top: 15px;">
                <div class="box-header">
                    <h3><i class="fa fa-ticket"></i> All Tickets</h3>
                </div>
                <div class="box-body">
                    @if(isset($tickets) && $tickets->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover tp-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Subject</th>
                                    <th>User</th>
                                    <th>Department</th>
                                    <th>Status</th>
                                    <th>Priority</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tickets as $ticket)
                                <tr>
                                    <td>{{ $ticket->id }}</td>
                                    <td><strong>{{ $ticket->subject }}</strong></td>
                                    <td>{{ $ticket->username }}<br><small class="text-muted">{{ $ticket->email }}</small></td>
                                    <td>{{ $ticket->department_name }}</td>
                                    <td><span class="label" style="background-color: {{ $ticket->status_color }};">{{ $ticket->status_name }}</span></td>
                                    <td><span class="label tp-priority-{{ $ticket->priority }}">{{ ucfirst($ticket->priority) }}</span></td>
                                    <td>{{ \Carbon\Carbon::parse($ticket->created_at)->format('m/d/Y H:i') }}</td>
                                    <td>
                                        <button class="btn btn-xs btn-primary tp-view-ticket" data-ticket-id="{{ $ticket->id }}">
                                            <i class="fa fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> No tickets found.
                    </div>
                    @endif
                </div>
            </div>

            <!-- Ticket Detail (shown via JS) -->
            <div id="tp-ticket-detail" class="box tp-card" style="display: none; margin-top: 15px;">
                <div class="box-header">
                    <h3><i class="fa fa-ticket"></i> Ticket Detail</h3>
                    <button class="btn btn-xs btn-default pull-right" onclick="document.getElementById('tp-ticket-detail').style.display='none'">
                        <i class="fa fa-times"></i> Close
                    </button>
                </div>
                <div class="box-body" id="tp-ticket-detail-content">
                    <!-- Filled by JavaScript -->
                </div>
            </div>
        </div>
    </div>

    <!-- Departments Tab -->
    <div class="tab-pane {{ $activeTab === 'departments' ? 'active' : '' }}" id="departments">
        <div style="margin-top: 20px;">
            <div class="box tp-card">
                <div class="box-header">
                    <h3><i class="fa fa-plus"></i> Add/Edit Department</h3>
                </div>
                <div class="box-body">
                    <form method="POST" action="{{ route('admin.ticketpro') }}">
                        @csrf
                        <input type="hidden" name="action" value="save_department">
                        <input type="hidden" name="department_id" id="edit-dept-id" value="">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Name</label>
                                    <input type="text" name="name" id="edit-dept-name" class="form-control tp-input" required placeholder="Department name">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Description</label>
                                    <input type="text" name="description" id="edit-dept-desc" class="form-control tp-input" placeholder="Description (optional)">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Order</label>
                                    <input type="number" name="display_order" id="edit-dept-order" class="form-control tp-input" value="0" min="0">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Enabled</label>
                                    <div style="margin-top: 5px;">
                                        <label class="tp-toggle">
                                            <input type="checkbox" name="dept_enabled" id="edit-dept-enabled" value="1" checked>
                                            <span class="tp-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Save
                        </button>
                        <button type="button" class="btn btn-default" onclick="resetDeptForm()">
                            <i class="fa fa-undo"></i> Reset
                        </button>
                    </form>
                </div>
            </div>

            <div class="box tp-card">
                <div class="box-header">
                    <h3><i class="fa fa-building"></i> Departments</h3>
                </div>
                <div class="box-body">
                    @if($departments->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover tp-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Description</th>
                                    <th>Order</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($departments as $dept)
                                <tr>
                                    <td><strong>{{ $dept->name }}</strong></td>
                                    <td class="text-muted">{{ $dept->description ?? '-' }}</td>
                                    <td>{{ $dept->display_order }}</td>
                                    <td>
                                        @if($dept->enabled)
                                            <span class="label label-success">Active</span>
                                        @else
                                            <span class="label label-default">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <button class="btn btn-xs btn-primary" onclick="editDept({{ $dept->id }}, '{{ addslashes($dept->name) }}', '{{ addslashes($dept->description ?? '') }}', {{ $dept->display_order }}, {{ $dept->enabled }})">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        <form method="POST" action="{{ route('admin.ticketpro') }}" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this department?')">
                                            @csrf
                                            <input type="hidden" name="action" value="delete_department">
                                            <input type="hidden" name="department_id" value="{{ $dept->id }}">
                                            <button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> No departments found.
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Statuses Tab -->
    <div class="tab-pane {{ $activeTab === 'statuses' ? 'active' : '' }}" id="statuses">
        <div style="margin-top: 20px;">
            <div class="box tp-card">
                <div class="box-header">
                    <h3><i class="fa fa-plus"></i> Add/Edit Status</h3>
                </div>
                <div class="box-body">
                    <form method="POST" action="{{ route('admin.ticketpro') }}">
                        @csrf
                        <input type="hidden" name="action" value="save_status">
                        <input type="hidden" name="status_id" id="edit-status-id" value="">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Name</label>
                                    <input type="text" name="name" id="edit-status-name" class="form-control tp-input" required placeholder="Status name">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Color</label>
                                    <input type="color" name="color" id="edit-status-color" class="form-control" value="#6b7280" style="height: 38px; padding: 3px;">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Order</label>
                                    <input type="number" name="display_order" id="edit-status-order" class="form-control tp-input" value="0" min="0">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Default</label>
                                    <div style="margin-top: 5px;">
                                        <label class="tp-toggle">
                                            <input type="checkbox" name="is_default" id="edit-status-default" value="1">
                                            <span class="tp-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Closed State</label>
                                    <div style="margin-top: 5px;">
                                        <label class="tp-toggle">
                                            <input type="checkbox" name="is_closed_state" id="edit-status-closed" value="1">
                                            <span class="tp-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Save
                        </button>
                        <button type="button" class="btn btn-default" onclick="resetStatusForm()">
                            <i class="fa fa-undo"></i> Reset
                        </button>
                    </form>
                </div>
            </div>

            <div class="box tp-card">
                <div class="box-header">
                    <h3><i class="fa fa-tags"></i> Status Definitions</h3>
                </div>
                <div class="box-body">
                    @if($statuses->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover tp-table">
                            <thead>
                                <tr>
                                    <th>Color</th>
                                    <th>Name</th>
                                    <th>Order</th>
                                    <th>Default</th>
                                    <th>Closed</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($statuses as $status)
                                <tr>
                                    <td><span class="tp-color-dot" style="background-color: {{ $status->color }};"></span></td>
                                    <td><strong>{{ $status->name }}</strong></td>
                                    <td>{{ $status->display_order }}</td>
                                    <td>@if($status->is_default) <i class="fa fa-check text-success"></i> @endif</td>
                                    <td>@if($status->is_closed_state) <i class="fa fa-check text-danger"></i> @endif</td>
                                    <td>
                                        <button class="btn btn-xs btn-primary" onclick="editStatus({{ $status->id }}, '{{ addslashes($status->name) }}', '{{ $status->color }}', {{ $status->display_order }}, {{ $status->is_default }}, {{ $status->is_closed_state }})">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        @if(!$status->is_default && !$status->is_closed_state && $status->display_order > 4)
                                        <form method="POST" action="{{ route('admin.ticketpro') }}" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this status?')">
                                            @csrf
                                            <input type="hidden" name="action" value="delete_status">
                                            <input type="hidden" name="status_id" value="{{ $status->id }}">
                                            <button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i></button>
                                        </form>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="alert alert-info">
                        <i class="fa fa-info-circle"></i> No status definitions found.
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Settings Tab -->
    <div class="tab-pane {{ $activeTab === 'settings' ? 'active' : '' }}" id="settings">
        <div style="margin-top: 20px;">
            <div class="box tp-card">
                <div class="box-header">
                    <h3><i class="fa fa-cogs"></i> Settings</h3>
                </div>
                <div class="box-body">
                    <form method="POST" action="{{ route('admin.ticketpro') }}">
                        @csrf
                        <input type="hidden" name="action" value="save_settings">

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Extension Enabled</label>
                                    <div style="margin-top: 5px;">
                                        <label class="tp-toggle">
                                            <input type="checkbox" name="enabled" value="1" {{ $settings->enabled ? 'checked' : '' }}>
                                            <span class="tp-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Users Can Close Tickets</label>
                                    <div style="margin-top: 5px;">
                                        <label class="tp-toggle">
                                            <input type="checkbox" name="allow_user_close" value="1" {{ $settings->allow_user_close ? 'checked' : '' }}>
                                            <span class="tp-slider"></span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr style="border-color: #333;">
                        <h4 style="color: #3b82f6;"><i class="fa fa-paperclip"></i> File Upload</h4>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Max Attachments Per Message</label>
                                    <input type="number" name="max_attachments_per_message" class="form-control tp-input" value="{{ $settings->max_attachments_per_message }}" min="0" max="10">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Max File Size (MB)</label>
                                    <input type="number" name="max_attachment_size_mb" class="form-control tp-input" value="{{ $settings->max_attachment_size_mb }}" min="1" max="100">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Allowed File Types (comma-separated)</label>
                                    <input type="text" name="allowed_file_types" class="form-control tp-input" value="{{ $settings->allowed_file_types }}" placeholder="jpg,png,pdf,zip">
                                </div>
                            </div>
                        </div>

                        <hr style="border-color: #333;">
                        <h4 style="color: #3b82f6;"><i class="fa fa-bell"></i> Notifications</h4>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Admin: New Ticket</label>
                                    <div><label class="tp-toggle"><input type="checkbox" name="notify_admin_new_ticket" value="1" {{ $settings->notify_admin_new_ticket ? 'checked' : '' }}><span class="tp-slider"></span></label></div>
                                </div>
                                <div class="form-group">
                                    <label>Admin: User Reply</label>
                                    <div><label class="tp-toggle"><input type="checkbox" name="notify_admin_user_reply" value="1" {{ $settings->notify_admin_user_reply ? 'checked' : '' }}><span class="tp-slider"></span></label></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>User: Admin Reply</label>
                                    <div><label class="tp-toggle"><input type="checkbox" name="notify_user_admin_reply" value="1" {{ $settings->notify_user_admin_reply ? 'checked' : '' }}><span class="tp-slider"></span></label></div>
                                </div>
                                <div class="form-group">
                                    <label>User: Status Change</label>
                                    <div><label class="tp-toggle"><input type="checkbox" name="notify_user_status_change" value="1" {{ $settings->notify_user_status_change ? 'checked' : '' }}><span class="tp-slider"></span></label></div>
                                </div>
                            </div>
                        </div>

                        <hr style="border-color: #333;">
                        <h4 style="color: #7289da;"><i class="fa fa-commenting"></i> Discord Webhook</h4>
                        <p class="text-muted" style="margin-bottom: 15px;">Optional: Enter a Discord Webhook URL to receive ticket notifications in a Discord channel. Leave empty to disable.</p>

                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label>Webhook URL</label>
                                    <input type="url" name="discord_webhook_url" class="form-control tp-input" value="{{ $settings->discord_webhook_url ?? '' }}" placeholder="https://discord.com/api/webhooks/...">
                                    <small class="text-muted">Notifications will only be sent when the corresponding toggle above is enabled AND a webhook URL is set.</small>
                                </div>
                            </div>
                        </div>

                        <hr style="border-color: #333;">
                        <button type="submit" class="btn btn-success btn-lg">
                            <i class="fa fa-save"></i> Save Settings
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function escapeHtml(text) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(text));
    return div.textContent;
}

document.addEventListener('DOMContentLoaded', function() {
    // User search for admin ticket creation
    var userSearch = document.getElementById('tp-user-search');
    var userResults = document.getElementById('tp-user-results');
    var selectedUserId = document.getElementById('tp-selected-user-id');
    var selectedUserDisplay = document.getElementById('tp-selected-user-display');
    var debounce;

    if (userSearch) {
        userSearch.addEventListener('input', function() {
            clearTimeout(debounce);
            var query = this.value.trim();
            if (query.length < 2) { userResults.style.display = 'none'; return; }

            debounce = setTimeout(function() {
                fetch('{{ route('admin.ticketpro') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
                    body: 'action=search_users&query=' + encodeURIComponent(query)
                })
                .then(function(r) { return r.json(); })
                .then(function(users) {
                    while (userResults.firstChild) { userResults.removeChild(userResults.firstChild); }
                    if (users.length === 0) {
                        var noResult = document.createElement('div');
                        noResult.className = 'tp-result-item text-muted';
                        noResult.textContent = 'No users found';
                        userResults.appendChild(noResult);
                    } else {
                        users.forEach(function(u) {
                            var div = document.createElement('div');
                            div.className = 'tp-result-item';
                            var strong = document.createElement('strong');
                            strong.textContent = u.username;
                            var small = document.createElement('small');
                            small.textContent = ' (' + u.email + ')';
                            div.appendChild(strong);
                            div.appendChild(small);
                            div.addEventListener('click', function() {
                                selectedUserId.value = u.id;
                                selectedUserDisplay.textContent = u.username + ' (' + u.email + ')';
                                userResults.style.display = 'none';
                                userSearch.value = '';
                            });
                            userResults.appendChild(div);
                        });
                    }
                    userResults.style.display = 'block';
                });
            }, 300);
        });

        document.addEventListener('click', function(e) {
            if (!userSearch.contains(e.target) && !userResults.contains(e.target)) {
                userResults.style.display = 'none';
            }
        });
    }

    // Ticket detail view
    document.querySelectorAll('.tp-view-ticket').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var ticketId = this.dataset.ticketId;
            loadTicketDetail(ticketId);
        });
    });
});

function loadTicketDetail(ticketId) {
    var detail = document.getElementById('tp-ticket-detail');
    var content = document.getElementById('tp-ticket-detail-content');
    content.textContent = 'Loading...';
    detail.style.display = 'block';

    fetch('/admin/ticketpro/ticket/' + ticketId, {
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        // Clear content safely
        while (content.firstChild) { content.removeChild(content.firstChild); }

        var row = document.createElement('div');
        row.className = 'row';

        // Left column: ticket info + messages
        var leftCol = document.createElement('div');
        leftCol.className = 'col-md-8';

        var h4 = document.createElement('h4');
        h4.className = 'tp-ticket-subject';
        h4.style.cssText = 'color:#ffffff;font-weight:600;margin-bottom:5px;font-size:1.4em;';
        h4.textContent = data.ticket.subject;
        leftCol.appendChild(h4);

        var meta = document.createElement('p');
        meta.className = 'text-muted';
        meta.textContent = 'Created: ' + data.ticket.created_at + ' | Priority: ' + data.ticket.priority;
        leftCol.appendChild(meta);

        var hr = document.createElement('hr');
        hr.style.borderColor = '#333';
        leftCol.appendChild(hr);

        // Messages - Chat Bubble Layout
        if (data.messages && data.messages.length > 0) {
            var messagesContainer = document.createElement('div');
            messagesContainer.className = 'tp-messages-container';
            messagesContainer.style.cssText = 'display:flex;flex-direction:column;gap:16px;padding:10px 0;width:100%;';

            data.messages.forEach(function(msg) {
                var isAdmin = msg.is_admin_reply;

                // Outer row (flex row for avatar + bubble)
                var msgRow = document.createElement('div');
                msgRow.className = 'tp-message-row ' + (isAdmin ? 'tp-message-row-admin' : 'tp-message-row-user');
                msgRow.style.cssText = 'display:flex;align-items:flex-start;gap:10px;max-width:85%;' +
                    (isAdmin ? 'align-self:flex-end;flex-direction:row-reverse;' : 'align-self:flex-start;flex-direction:row;');

                // Avatar circle
                var avatar = document.createElement('div');
                avatar.className = 'tp-message-avatar ' + (isAdmin ? 'tp-message-avatar-admin' : 'tp-message-avatar-user');
                avatar.style.cssText = 'width:36px;height:36px;min-width:36px;min-height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:14px;line-height:1;' +
                    (isAdmin ? 'background:rgba(59,130,246,0.2);border:1px solid #3b82f6;color:#60a5fa;' : 'background:rgba(107,114,128,0.3);border:1px solid #6b7280;color:#9ca3af;');
                var avatarIcon = document.createElement('i');
                avatarIcon.className = isAdmin ? 'fa fa-shield' : 'fa fa-user';
                avatar.appendChild(avatarIcon);
                msgRow.appendChild(avatar);

                // Bubble
                var bubble = document.createElement('div');
                bubble.className = 'tp-message-bubble ' + (isAdmin ? 'tp-message-bubble-admin' : 'tp-message-bubble-user');
                bubble.style.cssText = 'padding:10px 14px;border-radius:12px;position:relative;min-width:120px;flex:1;display:flex;flex-direction:column;' +
                    (isAdmin ? 'background:rgba(59,130,246,0.1);border:1px solid rgba(59,130,246,0.25);border-top-right-radius:4px;' : 'background:rgba(255,255,255,0.06);border:1px solid rgba(107,114,128,0.3);border-top-left-radius:4px;');

                // Header inside bubble
                var header = document.createElement('div');
                header.className = 'tp-message-header' + (isAdmin ? ' tp-message-header-admin' : '');
                header.style.cssText = 'margin-bottom:6px;font-size:0.85em;display:flex;align-items:center;gap:6px;' +
                    (isAdmin ? 'justify-content:flex-end;' : '');

                var nameSpan = document.createElement('span');
                nameSpan.className = 'tp-message-name';
                nameSpan.style.cssText = 'font-weight:600;color:#e5e7eb;';
                nameSpan.textContent = msg.username;
                header.appendChild(nameSpan);

                if (isAdmin) {
                    var badge = document.createElement('span');
                    badge.className = 'tp-message-badge';
                    badge.style.cssText = 'background:#3b82f6;color:#fff;font-size:0.7em;padding:1px 6px;border-radius:3px;font-weight:600;display:inline-block;';
                    badge.textContent = 'Admin';
                    header.appendChild(badge);
                }

                var time = document.createElement('span');
                time.className = 'tp-message-time';
                time.style.cssText = 'color:#6b7280;font-size:0.8em;';
                time.textContent = msg.created_at;
                header.appendChild(time);

                bubble.appendChild(header);

                // Body inside bubble
                var body = document.createElement('div');
                body.className = 'tp-message-body';
                body.style.cssText = 'color:#ddd;line-height:1.5;word-wrap:break-word;white-space:pre-wrap;display:block;width:100%;';
                body.textContent = msg.message;
                bubble.appendChild(body);

                // Attachments inside bubble
                if (msg.attachments && msg.attachments.length > 0) {
                    var attDiv = document.createElement('div');
                    attDiv.className = 'tp-message-attachments';
                    attDiv.style.cssText = 'margin-top:8px;padding-top:8px;border-top:1px solid rgba(255,255,255,0.08);';
                    msg.attachments.forEach(function(att) {
                        var link = document.createElement('a');
                        link.href = '/api/client/account/ticketpro/attachments/' + att.id;
                        link.className = 'btn btn-xs btn-default';
                        link.textContent = att.original_name;
                        var icon = document.createElement('i');
                        icon.className = 'fa fa-download';
                        icon.style.marginRight = '3px';
                        link.insertBefore(icon, link.firstChild);
                        attDiv.appendChild(link);
                        attDiv.appendChild(document.createTextNode(' '));
                    });
                    bubble.appendChild(attDiv);
                }

                msgRow.appendChild(bubble);
                messagesContainer.appendChild(msgRow);
            });

            leftCol.appendChild(messagesContainer);
        }

        // Right column: actions
        var rightCol = document.createElement('div');
        rightCol.className = 'col-md-4';

        // Status change form
        var statusBox = document.createElement('div');
        statusBox.className = 'tp-sidebar-box';
        var statusTitle = document.createElement('h5');
        statusTitle.textContent = 'Change Status';
        statusBox.appendChild(statusTitle);

        var statusForm = document.createElement('form');
        statusForm.method = 'POST';
        statusForm.action = '{{ route('admin.ticketpro') }}';

        var csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = '_token';
        csrfInput.value = '{{ csrf_token() }}';
        statusForm.appendChild(csrfInput);

        var actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'change_status';
        statusForm.appendChild(actionInput);

        var ticketInput = document.createElement('input');
        ticketInput.type = 'hidden';
        ticketInput.name = 'ticket_id';
        ticketInput.value = ticketId;
        statusForm.appendChild(ticketInput);

        var statusSelect = document.createElement('select');
        statusSelect.name = 'status_id';
        statusSelect.className = 'form-control tp-input';
        statusSelect.style.marginBottom = '10px';
        @foreach($statuses as $status)
        var opt = document.createElement('option');
        opt.value = '{{ $status->id }}';
        opt.textContent = '{{ $status->name }}';
        statusSelect.appendChild(opt);
        @endforeach
        statusForm.appendChild(statusSelect);

        var statusBtn = document.createElement('button');
        statusBtn.type = 'submit';
        statusBtn.className = 'btn btn-sm btn-primary btn-block';
        statusBtn.textContent = 'Update';
        statusForm.appendChild(statusBtn);
        statusBox.appendChild(statusForm);
        rightCol.appendChild(statusBox);

        // Reply form (AJAX-based with file upload)
        var replyBox = document.createElement('div');
        replyBox.className = 'tp-sidebar-box';
        replyBox.style.marginTop = '15px';
        var replyTitle = document.createElement('h5');
        replyTitle.textContent = 'Reply';
        replyBox.appendChild(replyTitle);

        var textarea = document.createElement('textarea');
        textarea.className = 'form-control tp-input';
        textarea.rows = 4;
        textarea.placeholder = 'Write your reply...';
        replyBox.appendChild(textarea);

        // File upload area
        var uploadArea = document.createElement('div');
        uploadArea.style.cssText = 'margin-top:10px;border:2px dashed #444;border-radius:6px;padding:12px;text-align:center;cursor:pointer;transition:border-color 0.2s;color:#888;font-size:12px;';
        var uploadIcon = document.createElement('i');
        uploadIcon.className = 'fa fa-cloud-upload';
        uploadArea.appendChild(uploadIcon);
        uploadArea.appendChild(document.createTextNode(' Drop files here or click to upload'));

        var fileInput = document.createElement('input');
        fileInput.type = 'file';
        fileInput.multiple = true;
        fileInput.style.display = 'none';
        replyBox.appendChild(fileInput);

        uploadArea.addEventListener('click', function() { fileInput.click(); });
        uploadArea.addEventListener('dragover', function(e) { e.preventDefault(); uploadArea.style.borderColor = '#3b82f6'; });
        uploadArea.addEventListener('dragleave', function() { uploadArea.style.borderColor = '#444'; });
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            uploadArea.style.borderColor = '#444';
            handleFiles(e.dataTransfer.files);
        });
        replyBox.appendChild(uploadArea);

        // Attachment list container
        var attachmentList = document.createElement('div');
        attachmentList.style.marginTop = '8px';
        replyBox.appendChild(attachmentList);

        var replyAttachmentIds = [];

        fileInput.addEventListener('change', function() {
            handleFiles(this.files);
            this.value = '';
        });

        function handleFiles(files) {
            for (var i = 0; i < files.length; i++) {
                uploadFile(files[i]);
            }
        }

        function uploadFile(file) {
            var formData = new FormData();
            formData.append('file', file);
            formData.append('action', 'upload_attachment');
            formData.append('_token', '{{ csrf_token() }}');

            var item = document.createElement('div');
            item.style.cssText = 'display:flex;align-items:center;justify-content:space-between;padding:4px 8px;margin-top:4px;background:#2a2a2e;border-radius:4px;font-size:12px;';
            var itemSpan = document.createElement('span');
            var spinner = document.createElement('i');
            spinner.className = 'fa fa-spinner fa-spin';
            itemSpan.appendChild(spinner);
            itemSpan.appendChild(document.createTextNode(' ' + file.name));
            item.appendChild(itemSpan);
            attachmentList.appendChild(item);

            fetch('/admin/ticketpro/upload', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                body: formData
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                while (item.firstChild) { item.removeChild(item.firstChild); }
                if (data.error) {
                    var errSpan = document.createElement('span');
                    errSpan.style.color = '#ef4444';
                    var errIcon = document.createElement('i');
                    errIcon.className = 'fa fa-times';
                    errSpan.appendChild(errIcon);
                    errSpan.appendChild(document.createTextNode(' ' + file.name + ' - ' + data.error));
                    item.appendChild(errSpan);
                    setTimeout(function() { item.remove(); }, 3000);
                } else {
                    replyAttachmentIds.push(data.attachment_id);
                    var okSpan = document.createElement('span');
                    var clipIcon = document.createElement('i');
                    clipIcon.className = 'fa fa-paperclip';
                    okSpan.appendChild(clipIcon);
                    okSpan.appendChild(document.createTextNode(' ' + data.original_name));
                    item.appendChild(okSpan);
                    var removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'btn btn-xs btn-link';
                    removeBtn.style.color = '#ef4444';
                    var removeIcon = document.createElement('i');
                    removeIcon.className = 'fa fa-times';
                    removeBtn.appendChild(removeIcon);
                    removeBtn.addEventListener('click', function() {
                        var idx = replyAttachmentIds.indexOf(data.attachment_id);
                        if (idx > -1) replyAttachmentIds.splice(idx, 1);
                        item.remove();
                    });
                    item.appendChild(removeBtn);
                }
            })
            .catch(function() {
                while (item.firstChild) { item.removeChild(item.firstChild); }
                var failSpan = document.createElement('span');
                failSpan.style.color = '#ef4444';
                var failIcon = document.createElement('i');
                failIcon.className = 'fa fa-times';
                failSpan.appendChild(failIcon);
                failSpan.appendChild(document.createTextNode(' Upload failed'));
                item.appendChild(failSpan);
                setTimeout(function() { item.remove(); }, 3000);
            });
        }

        // Send button
        var replyBtn = document.createElement('button');
        replyBtn.type = 'button';
        replyBtn.className = 'btn btn-success btn-block';
        replyBtn.style.marginTop = '10px';
        replyBtn.textContent = 'Send';
        replyBtn.addEventListener('click', function() {
            var msg = textarea.value.trim();
            if (!msg) { textarea.focus(); return; }
            replyBtn.disabled = true;
            replyBtn.textContent = 'Sending...';

            fetch('/admin/ticketpro/ticket/reply', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    ticket_id: ticketId,
                    message: msg,
                    attachment_ids: replyAttachmentIds
                })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.error) {
                    alert(data.error);
                    replyBtn.disabled = false;
                    replyBtn.textContent = 'Send';
                } else {
                    loadTicketDetail(ticketId);
                }
            })
            .catch(function() {
                alert('Failed to send reply.');
                replyBtn.disabled = false;
                replyBtn.textContent = 'Send';
            });
        });
        replyBox.appendChild(replyBtn);
        rightCol.appendChild(replyBox);

        row.appendChild(leftCol);
        row.appendChild(rightCol);
        content.appendChild(row);

        detail.scrollIntoView({ behavior: 'smooth' });
    })
    .catch(function() {
        content.textContent = 'Failed to load ticket.';
    });
}

function editDept(id, name, desc, order, enabled) {
    document.getElementById('edit-dept-id').value = id;
    document.getElementById('edit-dept-name').value = name;
    document.getElementById('edit-dept-desc').value = desc;
    document.getElementById('edit-dept-order').value = order;
    document.getElementById('edit-dept-enabled').checked = enabled == 1;
    document.querySelector('[href="#departments"]').click();
}

function resetDeptForm() {
    document.getElementById('edit-dept-id').value = '';
    document.getElementById('edit-dept-name').value = '';
    document.getElementById('edit-dept-desc').value = '';
    document.getElementById('edit-dept-order').value = '0';
    document.getElementById('edit-dept-enabled').checked = true;
}

function editStatus(id, name, color, order, isDefault, isClosed) {
    document.getElementById('edit-status-id').value = id;
    document.getElementById('edit-status-name').value = name;
    document.getElementById('edit-status-color').value = color;
    document.getElementById('edit-status-order').value = order;
    document.getElementById('edit-status-default').checked = isDefault == 1;
    document.getElementById('edit-status-closed').checked = isClosed == 1;
    document.querySelector('[href="#statuses"]').click();
}

function resetStatusForm() {
    document.getElementById('edit-status-id').value = '';
    document.getElementById('edit-status-name').value = '';
    document.getElementById('edit-status-color').value = '#6b7280';
    document.getElementById('edit-status-order').value = '0';
    document.getElementById('edit-status-default').checked = false;
    document.getElementById('edit-status-closed').checked = false;
}
</script>

@else
<div class="alert alert-warning">
    <i class="fa fa-exclamation-triangle"></i> Settings could not be loaded. Please reload the page.
</div>
@endif
@endsection
