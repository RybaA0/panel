@extends('layouts.admin')

@section('title')
    GZTEAM Settings
@endsection

@section('content-header')
    <h1>GZTEAM Settings<small>Configure Discord notifications and manage user registration.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">GZTEAM</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <div class="col-xs-12">
            <div class="nav-tabs-custom nav-tabs-floating">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#tab_discord" data-toggle="tab">Discord Notifications</a></li>
                    <li><a href="#tab_registration" data-toggle="tab">Registration</a></li>
                    <li><a href="#tab_language" data-toggle="tab">Language</a></li>
                    <li><a href="#tab_gpanel_ai" data-toggle="tab">GPanel AI</a></li>
                    <li><a href="#tab_gzfree_servers" data-toggle="tab">GZ Free Servers</a></li>
                    <li><a href="{{ route('admin.gzsubdomain.index') }}">GZ Subdomain</a></li>
                    <li><a href="{{ route('admin.gzplugininstaller.index') }}">GZ Plugin Installer</a></li>
                </ul>
                <div class="tab-content">
                    <!-- Discord Notifications Tab -->
                    <div class="tab-pane active" id="tab_discord">
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">Discord Registration Notifications</h3>
                            </div>
                            <form action="{{ route('admin.gzteam.update') }}" method="POST" id="gzteam-form">
                                <div class="box-body">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label class="control-label">Discord Notifications Status</label>
                                                <div>
                                                    <div class="btn-group" data-toggle="buttons">
                                                        <label class="btn btn-primary @if(!$discord_enabled) active @endif">
                                                            <input type="radio" name="discord_enabled" autocomplete="off" value="0" @if(!$discord_enabled) checked @endif> Disabled
                                                        </label>
                                                        <label class="btn btn-primary @if($discord_enabled) active @endif">
                                                            <input type="radio" name="discord_enabled" autocomplete="off" value="1" @if($discord_enabled) checked @endif> Enabled
                                                        </label>
                                                    </div>
                                                    <p class="text-muted"><small>Enable or disable Discord notifications for new user registrations.</small></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row" id="discord-config" style="@if(!$discord_enabled) display: none; @endif">
                                        <div class="col-md-12">
                                            <hr>
                                            <h4>Discord Configuration</h4>
                                            
                                            <div class="form-group">
                                                <label class="control-label">Notification Type</label>
                                                <div>
                                                    <div class="btn-group" data-toggle="buttons">
                                                        <label class="btn btn-primary @if($notification_type === 'webhook') active @endif">
                                                            <input type="radio" name="notification_type" autocomplete="off" value="webhook" @if($notification_type === 'webhook') checked @endif> Discord Webhook
                                                        </label>
                                                        <label class="btn btn-primary @if($notification_type === 'bot') active @endif">
                                                            <input type="radio" name="notification_type" autocomplete="off" value="bot" @if($notification_type === 'bot') checked @endif> Discord Bot API
                                                        </label>
                                                    </div>
                                                    <p class="text-muted"><small>Choose the method for sending notifications to Discord.</small></p>
                                                </div>
                                            </div>

                                            <!-- Webhook Configuration -->
                                            <div id="webhook-config" style="@if($notification_type !== 'webhook') display: none; @endif">
                                                <div class="form-group">
                                                    <label class="control-label">Webhook URL</label>
                                                    <input type="text" class="form-control" name="webhook_url" value="{{ old('webhook_url', $webhook_url) }}" placeholder="https://discord.com/api/webhooks/...">
                                                    <p class="text-muted">
                                                        <small>
                                                            <strong>How to create a webhook:</strong><br>
                                                            1. Go to Discord server settings → Integrations → Webhooks<br>
                                                            2. Click "New Webhook"<br>
                                                            3. Select a channel and copy the webhook URL
                                                        </small>
                                                    </p>
                                                </div>
                                            </div>

                                            <!-- Bot API Configuration -->
                                            <div id="bot-config" style="@if($notification_type !== 'bot') display: none; @endif">
                                                <div class="form-group">
                                                    <label class="control-label">Bot Token</label>
                                                    <input type="password" class="form-control" name="bot_token" value="{{ old('bot_token', $bot_token) }}" placeholder="Discord bot token">
                                                    <p class="text-muted">
                                                        <small>
                                                            <strong>How to get bot token:</strong><br>
                                                            1. Go to <a href="https://discord.com/developers/applications" target="_blank">Discord Developer Portal</a><br>
                                                            2. Create a new application or select an existing one<br>
                                                            3. Go to the "Bot" section and copy the token<br>
                                                            4. Make sure the bot has "Send Messages" and "Embed Links" permissions
                                                        </small>
                                                    </p>
                                                </div>
                                                <div class="form-group">
                                                    <label class="control-label">Channel ID</label>
                                                    <input type="text" class="form-control" name="channel_id" value="{{ old('channel_id', $channel_id) }}" placeholder="123456789012345678">
                                                    <p class="text-muted">
                                                        <small>
                                                            <strong>How to get Channel ID:</strong><br>
                                                            1. Enable Developer Mode in Discord (Settings → Advanced → Developer Mode)<br>
                                                            2. Right-click on the channel and select "Copy ID"
                                                        </small>
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="form-group">
                                                <button type="button" class="btn btn-info" id="test-connection">
                                                    <i class="fa fa-paper-plane"></i> Test Connection
                                                </button>
                                                <span id="test-result" style="margin-left: 15px;"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="box-footer">
                                    {!! csrf_field() !!}
                                    <button type="submit" class="btn btn-sm btn-primary pull-right">Save Discord Settings</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Registration Tab -->
                    <div class="tab-pane" id="tab_registration">
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">Registration Settings</h3>
                            </div>
                            <form action="{{ route('admin.gzteam.update.registration') }}" method="POST">
                                <div class="box-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="control-label">User Registration</label>
                                                <div>
                                                    <div class="btn-group" data-toggle="buttons">
                                                        @php
                                                            $regEnabled = old('registration_enabled', config('pterodactyl.registration.enabled', false));
                                                        @endphp
                                                        <label class="btn btn-primary @if(!$regEnabled) active @endif">
                                                            <input type="radio" name="registration_enabled" autocomplete="off" value="0" @if(!$regEnabled) checked @endif> Disabled
                                                        </label>
                                                        <label class="btn btn-primary @if($regEnabled) active @endif">
                                                            <input type="radio" name="registration_enabled" autocomplete="off" value="1" @if($regEnabled) checked @endif> Enabled
                                                        </label>
                                                    </div>
                                                    <p class="text-muted"><small>Enable or disable new user registration in the panel.</small></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="callout callout-info">
                                                <h4><i class="icon fa fa-info"></i> Information</h4>
                                                <p>
                                                    When registration is enabled, users can create accounts through the registration form.<br>
                                                    New users automatically receive a unique affiliate code.<br>
                                                    If you have Discord notifications enabled, you will receive a message about each new registration.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="box-footer">
                                    {!! csrf_field() !!}
                                    <button type="submit" class="btn btn-sm btn-primary pull-right">Save Registration Settings</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Language Tab -->
                    <div class="tab-pane" id="tab_language">
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">Language Settings</h3>
                            </div>
                            <form action="{{ route('admin.gzteam.update.language') }}" method="POST">
                                <div class="box-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="control-label">Language Selection</label>
                                                <div>
                                                    <div class="btn-group" data-toggle="buttons">
                                                        @php
                                                            $langEnabled = old('language_enabled', config('pterodactyl.gzteam.language.enabled', true));
                                                        @endphp
                                                        <label class="btn btn-primary @if(!$langEnabled) active @endif">
                                                            <input type="radio" name="language_enabled" autocomplete="off" value="0" @if(!$langEnabled) checked @endif> Disabled
                                                        </label>
                                                        <label class="btn btn-primary @if($langEnabled) active @endif">
                                                            <input type="radio" name="language_enabled" autocomplete="off" value="1" @if($langEnabled) checked @endif> Enabled
                                                        </label>
                                                    </div>
                                                    <p class="text-muted"><small>Allow users to change the panel language in their account settings.</small></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="callout callout-info">
                                                <h4><i class="icon fa fa-info"></i> Information</h4>
                                                <p>
                                                    <strong>Available Languages:</strong><br>
                                                    • English (en) - Default language<br>
                                                    • Polski (pl) - Polish language<br><br>
                                                    
                                                    When language selection is enabled, users can choose their preferred language from their Account settings.<br>
                                                    The selected language will be automatically applied when they log in.<br><br>
                                                    
                                                    <strong>Note:</strong> If you disable this feature, all users will see the panel in English (default language).
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="box-footer">
                                    {!! csrf_field() !!}
                                    <button type="submit" class="btn btn-sm btn-primary pull-right">Save Language Settings</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- GPanel AI Tab -->
                    <div class="tab-pane" id="tab_gpanel_ai">
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">GPanel AI Assistant Settings</h3>
                            </div>
                            <form action="{{ route('admin.gzteam.update.gpanel-ai') }}" method="POST" id="gpanel-ai-form">
                                <div class="box-body">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label class="control-label">GPanel AI Status</label>
                                                <div>
                                                    <div class="btn-group" data-toggle="buttons">
                                                        <label class="btn btn-primary @if(!$gpanel_ai_enabled) active @endif">
                                                            <input type="radio" name="gpanel_ai_enabled" autocomplete="off" value="0" @if(!$gpanel_ai_enabled) checked @endif> Disabled
                                                        </label>
                                                        <label class="btn btn-primary @if($gpanel_ai_enabled) active @endif">
                                                            <input type="radio" name="gpanel_ai_enabled" autocomplete="off" value="1" @if($gpanel_ai_enabled) checked @endif> Enabled
                                                        </label>
                                                    </div>
                                                    <p class="text-muted"><small>Enable or disable GPanel AI console assistant for all users.</small></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row" id="gpanel-ai-config" style="@if(!$gpanel_ai_enabled) display: none; @endif">
                                        <div class="col-md-12">
                                            <hr>
                                            <h4>API Configuration</h4>
                                            
                                            <div class="form-group">
                                                <label class="control-label">Google Gemini API Key</label>
                                                <input type="password" class="form-control" name="api_key" value="{{ old('api_key', $gpanel_ai_api_key) }}" placeholder="AIza...">
                                                <p class="text-muted">
                                                    <small>
                                                        <strong>How to get API key:</strong><br>
                                                        1. Go to <a href="https://makersuite.google.com/app/apikey" target="_blank">Google AI Studio</a><br>
                                                        2. Click "Get API key" and create a new key<br>
                                                        3. Copy the key and paste it here<br><br>
                                                        <strong>Note:</strong> The free tier includes 15 requests per minute (RPM) and 1 million tokens per minute (TPM).
                                                    </small>
                                                </p>
                                            </div>

                                            <div class="form-group">
                                                <label class="control-label">Token Limit per Request</label>
                                                <input type="number" class="form-control" name="limit" value="{{ old('limit', $gpanel_ai_limit) }}" min="1000" max="100000" step="1000">
                                                <p class="text-muted">
                                                    <small>
                                                        Maximum number of tokens (characters) to process in a single AI request.<br>
                                                        Higher values = more context but slower responses. Recommended: 10,000-30,000
                                                    </small>
                                                </p>
                                            </div>

                                            <div class="form-group">
                                                <label class="control-label">AI Response Language</label>
                                                <select class="form-control" name="language">
                                                    <option value="English" @if($gpanel_ai_language === 'English') selected @endif>English</option>
                                                    <option value="Polish" @if($gpanel_ai_language === 'Polish') selected @endif>Polski (Polish)</option>
                                                    <option value="German" @if($gpanel_ai_language === 'German') selected @endif>Deutsch (German)</option>
                                                    <option value="French" @if($gpanel_ai_language === 'French') selected @endif>Français (French)</option>
                                                    <option value="Spanish" @if($gpanel_ai_language === 'Spanish') selected @endif>Español (Spanish)</option>
                                                </select>
                                                <p class="text-muted">
                                                    <small>The language in which AI will respond to users' questions.</small>
                                                </p>
                                            </div>

                                            <div class="form-group">
                                                <button type="button" class="btn btn-info" id="test-gpanel-ai">
                                                    <i class="fa fa-flask"></i> Test API Connection
                                                </button>
                                                <span id="test-gpanel-ai-result" style="margin-left: 15px;"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="callout callout-info">
                                                <h4><i class="icon fa fa-info"></i> About GPanel AI</h4>
                                                <p>
                                                    <strong>GPanel AI</strong> is an intelligent console assistant powered by Google Gemini AI.<br><br>
                                                    
                                                    <strong>Features:</strong><br>
                                                    • Analyzes console logs and server errors<br>
                                                    • Provides intelligent troubleshooting suggestions<br>
                                                    • Explains error messages in simple terms<br>
                                                    • Supports multiple languages<br>
                                                    • Works with all game server types<br><br>
                                                    
                                                    <strong>Privacy:</strong> Console logs are sent to Google Gemini API for analysis. No data is stored permanently.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="box-footer">
                                    {!! csrf_field() !!}
                                    <button type="submit" class="btn btn-sm btn-primary pull-right">Save GPanel AI Settings</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- GZ Free Servers Tab -->
                    <div class="tab-pane" id="tab_gzfree_servers">
                        <div class="box box-default">
                            <div class="box-header with-border">
                                <h3 class="box-title">GZ Free Servers Settings</h3>
                            </div>
                            <form action="{{ route('admin.gzteam.update.gzfree-servers') }}" method="POST">
                                <div class="box-body">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="form-group">
                                                <label class="control-label">GZ Free Servers Status</label>
                                                <div>
                                                    <div class="btn-group" data-toggle="buttons">
                                                        @php
                                                            $gzfreeEnabled = old('gzfree_enabled', config('pterodactyl.gzteam.gzfree_servers.enabled', false));
                                                        @endphp
                                                        <label class="btn btn-primary @if(!$gzfreeEnabled) active @endif">
                                                            <input type="radio" name="gzfree_enabled" autocomplete="off" value="0" @if(!$gzfreeEnabled) checked @endif> Disabled
                                                        </label>
                                                        <label class="btn btn-primary @if($gzfreeEnabled) active @endif">
                                                            <input type="radio" name="gzfree_enabled" autocomplete="off" value="1" @if($gzfreeEnabled) checked @endif> Enabled
                                                        </label>
                                                    </div>
                                                    <p class="text-muted"><small>Enable or disable free server creation for users.</small></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="control-label">Max Free Servers per User</label>
                                                <input type="number" class="form-control" name="limit_per_user"
                                                       value="{{ old('limit_per_user', config('pterodactyl.gzteam.gzfree_servers.limit_per_user', 1)) }}"
                                                       min="1" max="10">
                                                <p class="text-muted"><small>Maximum number of free servers each user can have (1-10, 0 = unlimited).</small></p>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="control-label">Server Duration (hours)</label>
                                                <input type="number" class="form-control" name="duration_hours"
                                                       value="{{ old('duration_hours', config('pterodactyl.gzteam.gzfree_servers.server_duration_hours', 5)) }}"
                                                       min="1" max="720">
                                                <p class="text-muted"><small>How long a free server lasts before expiration (1-720 hours).</small></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="control-label">Max Renewals</label>
                                                <input type="number" class="form-control" name="max_renewals"
                                                       value="{{ old('max_renewals', config('pterodactyl.gzteam.gzfree_servers.max_renewals', 0)) }}"
                                                       min="0" max="100">
                                                <p class="text-muted"><small>Maximum times a server can be renewed (0 = unlimited renewals).</small></p>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="control-label">Delete After Expiration (hours)</label>
                                                <input type="number" class="form-control" name="delete_after_hours"
                                                       value="{{ old('delete_after_hours', config('pterodactyl.gzteam.gzfree_servers.delete_after_expiration_hours', 24)) }}"
                                                       min="0" max="720">
                                                <p class="text-muted"><small>Grace period before deleting expired servers (0 = delete immediately).</small></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="callout callout-info">
                                                <h4><i class="icon fa fa-info"></i> Information</h4>
                                                <p>
                                                    <strong>GZ Free Servers</strong> allows users to create temporary free servers.<br><br>
                                                    
                                                    <strong>Features:</strong><br>
                                                    • Users can create limited free servers from available packages<br>
                                                    • Servers automatically expire after the configured duration<br>
                                                    • Users can renew servers before expiration<br>
                                                    • Expired servers are automatically deleted after grace period<br><br>
                                                    
                                                    <strong>Note:</strong> Free server packages must be created in the <a href="{{ route('admin.gzfreeservers.index') }}">GZ Free Servers</a> section.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="box-footer">
                                    {!! csrf_field() !!}
                                    <button type="submit" class="btn btn-sm btn-primary pull-right">Save GZ Free Servers Settings</button>
                                </div>
                            </form>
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
            // Toggle Discord configuration visibility
            $('input[name="discord_enabled"]').change(function() {
                if ($(this).val() === '1') {
                    $('#discord-config').slideDown();
                } else {
                    $('#discord-config').slideUp();
                }
            });

            // Toggle between webhook and bot configuration
            $('input[name="notification_type"]').change(function() {
                if ($(this).val() === 'webhook') {
                    $('#webhook-config').slideDown();
                    $('#bot-config').slideUp();
                } else {
                    $('#webhook-config').slideUp();
                    $('#bot-config').slideDown();
                }
            });

            // Test Discord connection
            $('#test-connection').click(function() {
                const btn = $(this);
                const resultSpan = $('#test-result');
                
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Testing...');
                resultSpan.html('');

                // Gather form data
                const formData = {
                    discord_enabled: $('input[name="discord_enabled"]:checked').val(),
                    notification_type: $('input[name="notification_type"]:checked').val(),
                    webhook_url: $('input[name="webhook_url"]').val(),
                    bot_token: $('input[name="bot_token"]').val(),
                    channel_id: $('input[name="channel_id"]').val(),
                    _token: '{{ csrf_token() }}'
                };

                $.ajax({
                    url: '{{ route('admin.gzteam.test') }}',
                    type: 'POST',
                    data: formData,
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
                        btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Test Connection');
                    }
                });
            });

            // Toggle GPanel AI configuration visibility
            $('input[name="gpanel_ai_enabled"]').change(function() {
                if ($(this).val() === '1') {
                    $('#gpanel-ai-config').slideDown();
                } else {
                    $('#gpanel-ai-config').slideUp();
                }
            });

            // Test GPanel AI connection
            $('#test-gpanel-ai').click(function() {
                const btn = $(this);
                const resultSpan = $('#test-gpanel-ai-result');
                
                const apiKey = $('input[name="api_key"]').val();
                
                if (!apiKey) {
                    resultSpan.html('<span class="text-danger"><i class="fa fa-times"></i> Please enter an API key first.</span>');
                    return;
                }
                
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Testing...');
                resultSpan.html('');

                $.ajax({
                    url: '{{ route('admin.gzteam.test.gpanel-ai') }}',
                    type: 'POST',
                    data: {
                        api_key: apiKey,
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
                        let errorMsg = 'An error occurred while testing the API connection.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        resultSpan.html('<span class="text-danger"><i class="fa fa-times"></i> ' + errorMsg + '</span>');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html('<i class="fa fa-flask"></i> Test API Connection');
                    }
                });
            });
        });
    </script>
@endsection