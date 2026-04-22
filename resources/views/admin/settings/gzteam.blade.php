@extends('layouts.admin')
@include('partials/admin.settings.nav', ['activeTab' => 'gzteam'])

@section('title')
    GZTEAM Settings
@endsection

@section('content-header')
    <h1>GZTEAM Settings<small>Konfiguruj powiadomienia Discord i inne ustawienia GZTEAM.</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li class="active">GZTEAM Settings</li>
    </ol>
@endsection

@section('content')
    @yield('settings::nav')
    <div class="row">
        <div class="col-xs-12">
            <div class="box">
                <div class="box-header with-border">
                    <h3 class="box-title">Powiadomienia Discord o Rejestracji</h3>
                </div>
                <form action="{{ route('admin.gzteam.update') }}" method="POST" id="gzteam-form">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="control-label">Status Powiadomień Discord</label>
                                    <div>
                                        <div class="btn-group" data-toggle="buttons">
                                            <label class="btn btn-primary @if(!$discord_enabled) active @endif">
                                                <input type="radio" name="discord_enabled" autocomplete="off" value="0" @if(!$discord_enabled) checked @endif> Wyłączone
                                            </label>
                                            <label class="btn btn-primary @if($discord_enabled) active @endif">
                                                <input type="radio" name="discord_enabled" autocomplete="off" value="1" @if($discord_enabled) checked @endif> Włączone
                                            </label>
                                        </div>
                                        <p class="text-muted"><small>Włącz lub wyłącz powiadomienia Discord o nowych rejestracjach użytkowników.</small></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row" id="discord-config" style="@if(!$discord_enabled) display: none; @endif">
                            <div class="col-md-12">
                                <hr>
                                <h4>Konfiguracja Discord</h4>
                                
                                <div class="form-group">
                                    <label class="control-label">Typ Powiadomień</label>
                                    <div>
                                        <div class="btn-group" data-toggle="buttons">
                                            <label class="btn btn-primary @if($notification_type === 'webhook') active @endif">
                                                <input type="radio" name="notification_type" autocomplete="off" value="webhook" @if($notification_type === 'webhook') checked @endif> Discord Webhook
                                            </label>
                                            <label class="btn btn-primary @if($notification_type === 'bot') active @endif">
                                                <input type="radio" name="notification_type" autocomplete="off" value="bot" @if($notification_type === 'bot') checked @endif> Discord Bot API
                                            </label>
                                        </div>
                                        <p class="text-muted"><small>Wybierz metodę wysyłania powiadomień do Discord.</small></p>
                                    </div>
                                </div>

                                <!-- Webhook Configuration -->
                                <div id="webhook-config" style="@if($notification_type !== 'webhook') display: none; @endif">
                                    <div class="form-group">
                                        <label class="control-label">Webhook URL</label>
                                        <input type="text" class="form-control" name="webhook_url" value="{{ old('webhook_url', $webhook_url) }}" placeholder="https://discord.com/api/webhooks/...">
                                        <p class="text-muted">
                                            <small>
                                                <strong>Jak utworzyć webhook:</strong><br>
                                                1. Przejdź do ustawień serwera Discord → Integracje → Webhooki<br>
                                                2. Kliknij "Nowy Webhook"<br>
                                                3. Wybierz kanał i skopiuj URL webhooka
                                            </small>
                                        </p>
                                    </div>
                                </div>

                                <!-- Bot API Configuration -->
                                <div id="bot-config" style="@if($notification_type !== 'bot') display: none; @endif">
                                    <div class="form-group">
                                        <label class="control-label">Bot Token</label>
                                        <input type="password" class="form-control" name="bot_token" value="{{ old('bot_token', $bot_token) }}" placeholder="Token bota Discord">
                                        <p class="text-muted">
                                            <small>
                                                <strong>Jak uzyskać bot token:</strong><br>
                                                1. Przejdź do <a href="https://discord.com/developers/applications" target="_blank">Discord Developer Portal</a><br>
                                                2. Utwórz nową aplikację lub wybierz istniejącą<br>
                                                3. Przejdź do sekcji "Bot" i skopiuj token<br>
                                                4. Upewnij się, że bot ma uprawnienia "Send Messages" i "Embed Links"
                                            </small>
                                        </p>
                                    </div>
                                    <div class="form-group">
                                        <label class="control-label">Channel ID</label>
                                        <input type="text" class="form-control" name="channel_id" value="{{ old('channel_id', $channel_id) }}" placeholder="123456789012345678">
                                        <p class="text-muted">
                                            <small>
                                                <strong>Jak uzyskać Channel ID:</strong><br>
                                                1. Włącz tryb deweloperski w Discord (Ustawienia → Zaawansowane → Tryb deweloperski)<br>
                                                2. Kliknij prawym przyciskiem na kanał i wybierz "Kopiuj ID"
                                            </small>
                                        </p>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <button type="button" class="btn btn-info" id="test-connection">
                                        <i class="fa fa-paper-plane"></i> Testuj Połączenie
                                    </button>
                                    <span id="test-result" style="margin-left: 15px;"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-sm btn-primary pull-right">Zapisz Ustawienia</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('footer-scripts')
    @parent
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
                
                btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Testowanie...');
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
                        let errorMsg = 'Wystąpił błąd podczas testowania połączenia.';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMsg = xhr.responseJSON.message;
                        }
                        resultSpan.html('<span class="text-danger"><i class="fa fa-times"></i> ' + errorMsg + '</span>');
                    },
                    complete: function() {
                        btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Testuj Połączenie');
                    }
                });
            });
        });
    </script>
@endsection