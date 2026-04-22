# GZ Plugin Installer - Installation Guide

## Overview

GZ Plugin Installer is a powerful Minecraft plugin management system integrated into Pterodactyl Panel. It allows users to easily search, browse, and install Minecraft plugins directly from multiple popular plugin repositories without leaving the game server console.

## Features

- **Multi-Provider Support**: Search and install plugins from Modrinth, SpigotMC, Hangar, and CurseForge
- **One-Click Installation**: Install plugins directly to server with a single click
- **Activity Logging**: Track all plugin installations in user activity logs
- **Discord Notifications**: Get notified when users install plugins
- **Admin Control**: Enable/disable the feature and control which server types can use it
- **Egg-Based Restrictions**: Limit plugin installer to specific Minecraft server types

## Prerequisites

- Pterodactyl Panel (compatible version)
- PHP 8.1 or higher
- Composer
- CurseForge API Key (optional, for CurseForge provider)

## Installation Steps

### 1. Verify Files Are in Place

All GZ Plugin Installer files should already be present in your Pterodactyl installation. Verify the following files exist:

**Services:**
```
app/Services/Minecraft/MinecraftSoftwareService.php
app/Services/Minecraft/Plugins/MinecraftPluginProvider.php
app/Services/Minecraft/Plugins/AbstractPluginService.php
app/Services/Minecraft/Plugins/ModrinthPluginService.php
app/Services/Minecraft/Plugins/SpigotMCPluginService.php
app/Services/Minecraft/Plugins/HangarPluginService.php
app/Services/Minecraft/Plugins/CurseForgePluginService.php
```

**Controllers:**
```
app/Http/Controllers/Api/Client/Servers/MinecraftPluginInstallerController.php
app/Http/Controllers/Admin/GZPluginInstallerController.php
```

**Views:**
```
resources/views/admin/gzplugininstaller/index.blade.php
```

**Translations:**
```
resources/lang/en/gzplugin_installer.php
resources/lang/pl/gzplugin_installer.php
resources/lang/en/activity_gzplugin.php
resources/lang/pl/activity_gzplugin.php
```

### 2. Configure CurseForge API (Optional)

If you want to enable CurseForge provider, you need to obtain an API key:

1. Go to https://console.curseforge.com/
2. Create an account or log in
3. Navigate to "API Keys" section
4. Generate a new API key
5. Add it to your `config/services.php`:

```php
'curseforge' => [
    'api_key' => env('CURSEFORGE_API_KEY'),
],
```

6. Add to your `.env` file:

```env
CURSEFORGE_API_KEY=your_api_key_here
```

### 3. Configure Pterodactyl Settings

The plugin installer configuration is located in `config/pterodactyl.php` under the `gzteam.plugin_installer` section:

```php
'plugin_installer' => [
    'enabled' => env('GZPLUGIN_INSTALLER_ENABLED', false),
    'allowed_eggs' => env('GZPLUGIN_INSTALLER_ALLOWED_EGGS', ''),
    'providers' => [
        'modrinth' => env('GZPLUGIN_PROVIDER_MODRINTH', true),
        'spigotmc' => env('GZPLUGIN_PROVIDER_SPIGOTMC', true),
        'hangar' => env('GZPLUGIN_PROVIDER_HANGAR', true),
        'curseforge' => env('GZPLUGIN_PROVIDER_CURSEFORGE', false),
    ],
],
```

Add these to your `.env` file to configure:

```env
# Enable/disable the entire plugin installer feature
GZPLUGIN_INSTALLER_ENABLED=true

# Comma-separated list of egg IDs that can use plugin installer
# Example: "1,2,3" or leave empty for all eggs
GZPLUGIN_INSTALLER_ALLOWED_EGGS="1,15,16"

# Enable/disable specific providers
GZPLUGIN_PROVIDER_MODRINTH=true
GZPLUGIN_PROVIDER_SPIGOTMC=true
GZPLUGIN_PROVIDER_HANGAR=true
GZPLUGIN_PROVIDER_CURSEFORGE=false
```

### 4. Clear Configuration Cache

After modifying configuration files, clear the cache:

```bash
cd /var/www/pterodactyl
php artisan config:clear
php artisan cache:clear
```

### 5. Verify Routes

Routes should already be registered in `routes/api-client.php` and `routes/admin.php`. Verify they exist:

**Client API Routes** (`routes/api-client.php`):
```php
Route::group(['prefix' => '/servers/{server}/minecraft'], function () {
    Route::get('/plugins/search', [MinecraftPluginInstallerController::class, 'search']);
    Route::post('/plugins/install', [MinecraftPluginInstallerController::class, 'install']);
});
```

**Admin Routes** (`routes/admin.php`):
```php
Route::group(['prefix' => 'gzplugininstaller'], function () {
    Route::get('/', [GZPluginInstallerController::class, 'index'])->name('admin.gzplugininstaller.index');
    Route::post('/update', [GZPluginInstallerController::class, 'update'])->name('admin.gzplugininstaller.update');
});
```

### 6. Access Admin Panel

1. Log in to your Pterodactyl admin panel
2. Navigate to **GZTEAM SETTINGS** → **GZ Plugin Installer**
3. Configure settings:
   - **Enable/Disable** the plugin installer
   - **Select Allowed Eggs** (server types that can use the installer)
   - **Enable/Disable Providers** (Modrinth, SpigotMC, Hangar, CurseForge)

## Configuration Options

### Admin Panel Settings

#### Feature Status
- **Enabled**: Users can search and install plugins
- **Disabled**: Plugin installer is hidden from all users

#### Allowed Eggs
Select which Minecraft server types (eggs) can use the plugin installer. Common options:
- Vanilla
- Paper
- Spigot
- Bukkit
- Purpur
- Fabric
- Forge

#### Plugin Providers
Enable or disable individual plugin sources:
- **Modrinth**: Modern, fast plugin repository
- **SpigotMC**: Classic, largest plugin repository
- **Hangar**: PaperMC's official plugin repository
- **CurseForge**: Popular mod and plugin repository (requires API key)

### Environment Variables

| Variable | Type | Default | Description |
|----------|------|---------|-------------|
| `GZPLUGIN_INSTALLER_ENABLED` | boolean | `false` | Enable/disable plugin installer |
| `GZPLUGIN_INSTALLER_ALLOWED_EGGS` | string | `""` | Comma-separated egg IDs |
| `GZPLUGIN_PROVIDER_MODRINTH` | boolean | `true` | Enable Modrinth provider |
| `GZPLUGIN_PROVIDER_SPIGOTMC` | boolean | `true` | Enable SpigotMC provider |
| `GZPLUGIN_PROVIDER_HANGAR` | boolean | `true` | Enable Hangar provider |
| `GZPLUGIN_PROVIDER_CURSEFORGE` | boolean | `false` | Enable CurseForge provider |
| `CURSEFORGE_API_KEY` | string | - | CurseForge API key (required for CurseForge) |

## Activity Logging

All plugin operations are automatically logged:

### User Activity Log
- Plugin searches with query
- Successful plugin installations
- Failed installation attempts

### Discord Notifications
If Discord notifications are enabled in GZTEAM Settings, admins will receive notifications when:
- Users install plugins
- Plugin installations fail

## Troubleshooting

### Plugin Installer Not Visible

**Problem**: Users don't see plugin installer in their console.

**Solutions**:
1. Verify `GZPLUGIN_INSTALLER_ENABLED=true` in `.env`
2. Check if server's egg ID is in allowed eggs list
3. Clear config cache: `php artisan config:clear`
4. Check that frontend was rebuilt if you modified frontend code

### CurseForge Not Working

**Problem**: CurseForge provider returns errors.

**Solutions**:
1. Verify you have a valid CurseForge API key
2. Check `CURSEFORGE_API_KEY` is set in `.env`
3. Ensure `GZPLUGIN_PROVIDER_CURSEFORGE=true`
4. Verify API key permissions in CurseForge console

### Plugins Not Installing

**Problem**: Plugin downloads but doesn't install.

**Solutions**:
1. Check server has a `/plugins` directory
2. Verify Wings has write permissions to `/plugins` folder
3. Check server is a supported Minecraft server type
4. Review Wings logs for permission errors
5. Ensure server is stopped before installing (some plugins require this)

### Activity Logs Not Recording

**Problem**: Plugin installations not showing in activity logs.

**Solutions**:
1. Verify activity logging is enabled in Pterodactyl
2. Check `activity_gzplugin.php` translation files exist
3. Clear cache: `php artisan cache:clear`

## Security Considerations

1. **Provider Trust**: Only enable trusted plugin providers
2. **Egg Restrictions**: Limit plugin installer to appropriate server types
3. **User Awareness**: Educate users about plugin safety
4. **Activity Monitoring**: Regularly review activity logs for unusual installations
5. **Discord Alerts**: Enable Discord notifications to monitor plugin installations in real-time

## Uninstallation

To remove GZ Plugin Installer:

1. Set `GZPLUGIN_INSTALLER_ENABLED=false` in `.env`
2. Clear cache: `php artisan config:clear`
3. (Optional) Remove files:
   ```bash
   rm -rf app/Services/Minecraft/
   rm app/Http/Controllers/Api/Client/Servers/MinecraftPluginInstallerController.php
   rm app/Http/Controllers/Admin/GZPluginInstallerController.php
   rm -rf resources/views/admin/gzplugininstaller/
   rm resources/lang/*/gzplugin_installer.php
   rm resources/lang/*/activity_gzplugin.php
   ```
4. Remove routes from `routes/api-client.php` and `routes/admin.php`
5. Remove menu entry from `resources/views/layouts/admin.blade.php`

## Support

For issues, questions, or feature requests:
- Check the troubleshooting section above
- Review activity logs for error details
- Contact GZHOST support

## Version History

- **v1.0.0** (2026-04-14): Initial release
  - Multi-provider support (Modrinth, SpigotMC, Hangar, CurseForge)
  - Admin configuration panel
  - Activity logging and Discord notifications
  - Egg-based restrictions

---

**Made by GZHOST** - Pterodactyl Panel Enhancement Suite