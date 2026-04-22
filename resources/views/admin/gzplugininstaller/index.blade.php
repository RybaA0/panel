@extends('layouts.admin')

@section('title')
    GZ Plugin Installer
@endsection

@section('content-header')
    <h1>GZ Plugin Installer<small>Manage Minecraft plugin installation settings</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.gzteam.index') }}">GZTEAM Settings</a></li>
        <li class="active">GZ Plugin Installer</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <div class="col-xs-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">GZ Plugin Installer Settings</h3>
                </div>
                <form action="{{ route('admin.gzplugininstaller.settings') }}" method="POST">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group">
                                    <label class="control-label">GZ Plugin Installer Status</label>
                                    <div>
                                        <div class="btn-group" data-toggle="buttons">
                                            <label class="btn btn-primary @if(!$enabled) active @endif">
                                                <input type="radio" name="enabled" autocomplete="off" value="0" @if(!$enabled) checked @endif> Disabled
                                            </label>
                                            <label class="btn btn-primary @if($enabled) active @endif">
                                                <input type="radio" name="enabled" autocomplete="off" value="1" @if($enabled) checked @endif> Enabled
                                            </label>
                                        </div>
                                        <p class="text-muted"><small>Enable or disable the plugin installer for users.</small></p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="plugin-installer-config" style="@if(!$enabled) display: none; @endif">
                            <div class="row">
                                <div class="col-md-12">
                                    <hr>
                                    <h4>Allowed Eggs</h4>
                                    
                                    <div class="form-group">
                                        <label class="control-label">Select Eggs</label>
                                        <p class="text-muted"><small>Select which eggs (server types) can use the plugin installer. Hold Ctrl/Cmd to select multiple. Leave empty to allow all eggs.</small></p>
                                        <div style="margin-bottom: 10px;">
                                            <button type="button" class="btn btn-xs btn-success" id="select-all-eggs">
                                                <i class="fa fa-check-square-o"></i> Select All
                                            </button>
                                            <button type="button" class="btn btn-xs btn-warning" id="deselect-all-eggs">
                                                <i class="fa fa-square-o"></i> Deselect All
                                            </button>
                                        </div>
                                        <select name="allowed_eggs[]" id="allowed-eggs-select" class="form-control" multiple size="10" style="height: auto;">
                                            @foreach($eggs as $egg)
                                                <option value="{{ $egg->id }}" @if(in_array($egg->id, $allowed_eggs)) selected @endif>
                                                    {{ $egg->name }} ({{ $egg->nest->name }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <hr>
                                    <h4>Plugin Providers</h4>
                                    <p class="text-muted">Enable or disable specific plugin sources.</p>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="control-label">
                                                    <input type="checkbox" name="provider_modrinth" value="1" @if($modrinth_enabled) checked @endif>
                                                    <img src="https://cdn.modrinth.com/favicon.ico" style="width: 16px; height: 16px; vertical-align: middle;" alt="Modrinth">
                                                    Modrinth
                                                </label>
                                                <p class="text-muted"><small>Modern plugin hosting platform with extensive API.</small></p>
                                            </div>

                                            <div class="form-group">
                                                <label class="control-label">
                                                    <input type="checkbox" name="provider_spigotmc" value="1" @if($spigotmc_enabled) checked @endif>
                                                    <i class="fa fa-plug" style="color: #ff9800;"></i>
                                                    SpigotMC
                                                </label>
                                                <p class="text-muted"><small>Popular Minecraft plugin repository.</small></p>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="control-label">
                                                    <input type="checkbox" name="provider_hangar" value="1" @if($hangar_enabled) checked @endif>
                                                    <i class="fa fa-paper-plane" style="color: #00bcd4;"></i>
                                                    Hangar
                                                </label>
                                                <p class="text-muted"><small>Modern plugin hosting for Paper/Velocity projects.</small></p>
                                            </div>

                                            <div class="form-group">
                                                <label class="control-label">
                                                    <input type="checkbox" name="provider_curseforge" value="1" @if($curseforge_enabled) checked @endif>
                                                    <i class="fa fa-fire" style="color: #f16436;"></i>
                                                    CurseForge
                                                </label>
                                                <p class="text-muted"><small>Large mod and plugin repository. Requires API key.</small></p>
                                            </div>
                                        </div>
                                    </div>

                                    <hr>
                                    <h4>CurseForge Configuration</h4>

                                    <div class="form-group">
                                        <label class="control-label">CurseForge API Key</label>
                                        <input type="text" name="curseforge_api_key" class="form-control" value="{{ $curseforge_api_key }}" placeholder="Enter your CurseForge API key">
                                        <p class="text-muted">
                                            <small>
                                                Required to use CurseForge provider. Get your API key from
                                                <a href="https://console.curseforge.com/" target="_blank">console.curseforge.com</a>
                                            </small>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <div class="callout callout-info">
                                        <h4><i class="icon fa fa-info"></i> About GZ Plugin Installer</h4>
                                        <p>
                                            <strong>GZ Plugin Installer</strong> allows users to easily search and install Minecraft plugins directly from their server console.<br><br>
                                            
                                            <strong>Supported Providers:</strong><br>
                                            • <strong>Modrinth</strong> - Modern, fast API with extensive plugin catalog<br>
                                            • <strong>SpigotMC</strong> - One of the largest Minecraft plugin repositories<br>
                                            • <strong>Hangar</strong> - Official plugin platform for Paper and Velocity<br>
                                            • <strong>CurseForge</strong> - Popular mod and plugin platform (requires API key)<br><br>
                                            
                                            <strong>Features:</strong><br>
                                            • Search plugins across multiple providers<br>
                                            • One-click installation<br>
                                            • Automatic version detection<br>
                                            • Discord notifications for installations<br>
                                            • Activity logging for all plugin actions<br>
                                            • Egg-based restrictions<br><br>
                                            
                                            <strong>Setup:</strong><br>
                                            1. Enable the system and select allowed eggs<br>
                                            2. Choose which plugin providers to enable<br>
                                            3. For CurseForge: Enter your API key in the field above<br>
                                            4. Users can then install plugins from their server console<br><br>
                                            
                                            <strong>Security:</strong> Plugins are downloaded directly from official sources. Always verify plugin legitimacy before installation.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="box-footer">
                        {!! csrf_field() !!}
                        <button type="submit" class="btn btn-sm btn-primary pull-right">Save Settings</button>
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
            // Toggle plugin installer configuration visibility
            $('input[name="enabled"]').change(function() {
                if ($(this).val() === '1') {
                    $('#plugin-installer-config').slideDown();
                } else {
                    $('#plugin-installer-config').slideUp();
                }
            });

            // Select all eggs
            $('#select-all-eggs').on('click', function(e) {
                e.preventDefault();
                $('#allowed-eggs-select option').prop('selected', true);
            });

            // Deselect all eggs
            $('#deselect-all-eggs').on('click', function(e) {
                e.preventDefault();
                $('#allowed-eggs-select option').prop('selected', false);
            });

            // Form validation
            $('form').submit(function(e) {
                const enabled = $('input[name="enabled"]:checked').val();
                
                if (enabled === '1') {
                    // Check if at least one provider is enabled
                    const anyProviderChecked = $('input[name^="provider_"]:checked').length > 0;
                    
                    if (!anyProviderChecked) {
                        e.preventDefault();
                        swal({
                            title: 'Validation Error',
                            text: 'At least one plugin provider must be enabled when GZ Plugin Installer is enabled.',
                            type: 'warning',
                            confirmButtonText: 'OK'
                        });
                        return false;
                    }
                }
            });
        });
    </script>
@endsection