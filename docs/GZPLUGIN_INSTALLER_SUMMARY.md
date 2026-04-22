# GZ Plugin Installer - Complete System Summary

## Overview

**GZ Plugin Installer** is a comprehensive Minecraft plugin management system integrated directly into Pterodactyl Panel, allowing users to search, browse, and install plugins from multiple repositories without leaving their game server console.

## Core Features

### 🎯 Multi-Provider Support
- **Modrinth**: Modern, fast, and reliable plugin repository
- **SpigotMC**: The largest and most established plugin repository
- **Hangar**: PaperMC's official plugin repository
- **CurseForge**: Popular repository with mods and plugins (requires API key)

### 🎮 User Features
- Search plugins across multiple providers simultaneously
- Browse plugin details (description, downloads, versions)
- One-click installation directly to server
- View download counts and popularity metrics
- Support for multiple Minecraft server types

### 🔧 Admin Features
- Enable/disable the entire feature from admin panel
- Control which server types (eggs) can use plugin installer
- Enable/disable individual plugin providers
- Monitor all plugin installations via activity logs
- Receive Discord notifications for plugin installations

### 📊 Logging & Monitoring
- **Activity Logs**: Track all user plugin searches and installations
- **Discord Notifications**: Real-time alerts for plugin installations
- **Error Tracking**: Log and report failed installation attempts

## System Architecture

### Backend Components

#### 1. **Services Layer** (`app/Services/Minecraft/`)

**MinecraftSoftwareService.php**
- Main orchestrator for plugin operations
- Handles provider selection and coordination
- Manages search across multiple providers
- Coordinates plugin downloads and installations

**Plugins/MinecraftPluginProvider.php**
- Enum defining available providers: MODRINTH, SPIGOTMC, HANGAR, CURSEFORGE
- Type-safe provider identification

**Plugins/AbstractPluginService.php**
- Base class for all plugin provider implementations
- Defines common interface: `search()`, `getDownloadUrl()`, `install()`
- Handles HTTP client configuration
- Provides file download and installation logic

**Plugins/ModrinthPluginService.php**
- Implements Modrinth API integration
- Searches plugins via `/search` endpoint
- Retrieves latest version and download URL
- Supports Fabric, Forge, Paper, Spigot, Bukkit

**Plugins/SpigotMCPluginService.php**
- Implements SpigotMC API integration
- Searches Spiget API for resources
- Handles SpigotMC's unique download flow
- Supports all Bukkit-based servers

**Plugins/HangarPluginService.php**
- Implements Hangar (PaperMC) API integration
- Searches Paper's plugin repository
- Optimized for Paper/Purpur servers
- Handles Hangar's platform-specific versions

**Plugins/CurseForgePluginService.php**
- Implements CurseForge API integration
- Requires API key authentication
- Searches for Minecraft Bukkit plugins
- Handles CurseForge's file system

#### 2. **Controllers**

**Api/Client/Servers/MinecraftPluginInstallerController.php**
- **search()**: Searches plugins across enabled providers
  - Validates feature is enabled
  - Checks egg restrictions
  - Queries all enabled providers
  - Logs activity
  - Sends Discord notifications for searches
  
- **install()**: Downloads and installs plugin to server
  - Validates plugin provider
  - Gets download URL from provider
  - Downloads plugin file via MinecraftSoftwareService
  - Installs to server's `/plugins` directory
  - Logs activity and sends Discord notification
  - Returns success/error response

**Admin/GZPluginInstallerController.php**
- **index()**: Display admin configuration page
  - Shows current settings
  - Lists all available eggs
  - Provider status indicators
  
- **update()**: Save admin configuration
  - Updates enable/disable status
  - Saves allowed eggs list
  - Updates provider states
  - Logs admin action
  - Sends Discord notification

#### 3. **Configuration**

**config/pterodactyl.php** - `gzteam.plugin_installer` section:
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

**config/services.php** - CurseForge API:
```php
'curseforge' => [
    'api_key' => env('CURSEFORGE_API_KEY'),
],
```

### Frontend Components

#### Admin Panel

**resources/views/admin/gzplugininstaller/index.blade.php**
- Single-page admin interface
- Feature enable/disable toggle
- Multi-select egg chooser
- Provider enable/disable checkboxes
- Informational callouts about each provider
- Save button with CSRF protection

**resources/views/layouts/admin.blade.php**
- Added menu entry: **GZTEAM SETTINGS** → **GZ Plugin Installer**
- Icon: `fa-plug`
- Active state detection

### Routes

**routes/api-client.php**:
```php
Route::group(['prefix' => '/servers/{server}/minecraft'], function () {
    Route::get('/plugins/search', [MinecraftPluginInstallerController::class, 'search']);
    Route::post('/plugins/install', [MinecraftPluginInstallerController::class, 'install']);
});
```

**routes/admin.php**:
```php
Route::group(['prefix' => 'gzplugininstaller'], function () {
    Route::get('/', [GZPluginInstallerController::class, 'index'])
        ->name('admin.gzplugininstaller.index');
    Route::post('/update', [GZPluginInstallerController::class, 'update'])
        ->name('admin.gzplugininstaller.update');
});
```

### Translations

**English** (`resources/lang/en/`):
- `gzplugin_installer.php`: Error messages and notifications
- `activity_gzplugin.php`: Activity log descriptions

**Polish** (`resources/lang/pl/`):
- `gzplugin_installer.php`: Polskie komunikaty błędów
- `activity_gzplugin.php`: Opisy dziennika aktywności

## Integration Points

### 1. Activity Logging
Every plugin operation generates an activity log entry:
- **plugin.search**: User searched for plugins
- **plugin.install**: User installed a plugin
- **plugin.install_failed**: Plugin installation failed

### 2. Discord Notifications
Integrates with GZTEAM Discord notification system:
- Search notifications (with query and results count)
- Installation notifications (plugin name, provider, server)
- Error notifications (failed installations with error details)

### 3. Admin Logging
Admin configuration changes are logged:
- Category: `gzplugin_installer`
- Actions tracked: enable/disable, egg changes, provider changes

## Security Features

### 1. **Access Control**
- Feature can be globally disabled
- Egg-based restrictions limit which server types can use installer
- Admin-only configuration panel

### 2. **Provider Validation**
- Only enabled providers can be queried
- Provider names validated against enum
- Invalid providers rejected before API calls

### 3. **Input Validation**
- Search queries sanitized
- Plugin IDs validated
- File downloads verified before installation

### 4. **Activity Tracking**
- All searches logged with query and results
- All installations logged with plugin and provider
- Failed attempts logged with error details
- Discord notifications provide real-time monitoring

## Data Flow

### Plugin Search Flow
```
User → Controller (search) → MinecraftSoftwareService
    → Provider Services (parallel) → External APIs
    → Aggregate Results → Activity Log → Discord
    → Return to User
```

### Plugin Installation Flow
```
User → Controller (install) → Validate Provider
    → Get Download URL from Provider Service
    → Download Plugin File (MinecraftSoftwareService)
    → Install to /plugins Directory (via Wings)
    → Activity Log → Discord Notification
    → Success Response to User
```

### Admin Configuration Flow
```
Admin → Controller (update) → Validate Input
    → Update Config File → Admin Log
    → Discord Notification → Redirect with Success
```

## API Endpoints Used

### Modrinth
- **Search**: `GET https://api.modrinth.com/v2/search`
- **Project**: `GET https://api.modrinth.com/v2/project/{id}`
- **Versions**: `GET https://api.modrinth.com/v2/project/{id}/version`

### SpigotMC (Spiget)
- **Search**: `GET https://api.spiget.org/v2/search/resources/{query}`
- **Resource**: `GET https://api.spiget.org/v2/resources/{id}`
- **Download**: `GET https://api.spiget.org/v2/resources/{id}/download`

### Hangar
- **Search**: `GET https://hangar.papermc.io/api/v1/projects`
- **Versions**: `GET https://hangar.papermc.io/api/v1/projects/{slug}/versions`
- **Download**: `GET https://hangar.papermc.io/api/v1/projects/{author}/{name}/versions/{version}/PAPER/download`

### CurseForge
- **Search**: `GET https://api.curseforge.com/v1/mods/search`
- **Files**: `GET https://api.curseforge.com/v1/mods/{id}/files`
- **Download**: `GET {file.downloadUrl}`

## File Structure

```
app/
├── Http/
│   └── Controllers/
│       ├── Admin/
│       │   └── GZPluginInstallerController.php
│       └── Api/
│           └── Client/
│               └── Servers/
│                   └── MinecraftPluginInstallerController.php
└── Services/
    └── Minecraft/
        ├── MinecraftSoftwareService.php
        └── Plugins/
            ├── AbstractPluginService.php
            ├── MinecraftPluginProvider.php
            ├── ModrinthPluginService.php
            ├── SpigotMCPluginService.php
            ├── HangarPluginService.php
            └── CurseForgePluginService.php

config/
├── pterodactyl.php (gzteam.plugin_installer section)
└── services.php (curseforge section)

resources/
├── lang/
│   ├── en/
│   │   ├── gzplugin_installer.php
│   │   └── activity_gzplugin.php
│   └── pl/
│       ├── gzplugin_installer.php
│       └── activity_gzplugin.php
└── views/
    ├── admin/
    │   └── gzplugininstaller/
    │       └── index.blade.php
    └── layouts/
        └── admin.blade.php (menu entry)

routes/
├── admin.php (admin routes)
└── api-client.php (client API routes)

docs/
├── GZPLUGIN_INSTALLER_INSTALLATION.md
└── GZPLUGIN_INSTALLER_SUMMARY.md
```

## Configuration Examples

### Basic Setup
```env
# Enable plugin installer for all eggs
GZPLUGIN_INSTALLER_ENABLED=true
GZPLUGIN_INSTALLER_ALLOWED_EGGS=

# Enable all free providers
GZPLUGIN_PROVIDER_MODRINTH=true
GZPLUGIN_PROVIDER_SPIGOTMC=true
GZPLUGIN_PROVIDER_HANGAR=true
GZPLUGIN_PROVIDER_CURSEFORGE=false
```

### Restricted Setup
```env
# Enable only for specific Minecraft eggs
GZPLUGIN_INSTALLER_ENABLED=true
GZPLUGIN_INSTALLER_ALLOWED_EGGS=1,15,16

# Enable only Modrinth and Hangar
GZPLUGIN_PROVIDER_MODRINTH=true
GZPLUGIN_PROVIDER_SPIGOTMC=false
GZPLUGIN_PROVIDER_HANGAR=true
GZPLUGIN_PROVIDER_CURSEFORGE=false
```

### Full Setup with CurseForge
```env
# Enable all providers including CurseForge
GZPLUGIN_INSTALLER_ENABLED=true
GZPLUGIN_INSTALLER_ALLOWED_EGGS=

GZPLUGIN_PROVIDER_MODRINTH=true
GZPLUGIN_PROVIDER_SPIGOTMC=true
GZPLUGIN_PROVIDER_HANGAR=true
GZPLUGIN_PROVIDER_CURSEFORGE=true
CURSEFORGE_API_KEY=your_api_key_here
```

## Future Enhancement Possibilities

1. **Version Selection**: Allow users to choose specific plugin versions
2. **Auto-Updates**: Automatically update installed plugins
3. **Plugin Management**: View and remove installed plugins
4. **Dependency Resolution**: Auto-install plugin dependencies
5. **Plugin Categories**: Filter by category (economy, permissions, etc.)
6. **Rating System**: Show plugin ratings and reviews
7. **Backup Before Install**: Automatically backup before plugin installation
8. **Bulk Installation**: Install multiple plugins at once
9. **Custom Repositories**: Support private/custom plugin repositories
10. **Update Notifications**: Notify users when plugin updates are available

## Known Limitations

1. **No Version Control**: Always installs latest version
2. **No Dependency Management**: Doesn't auto-install dependencies
3. **No Rollback**: No automatic backup before installation
4. **Limited Metadata**: Shows basic info only (name, description, downloads)
5. **CurseForge Requires Key**: CurseForge needs API key (free providers don't)
6. **No Plugin Removal**: Can't uninstall plugins via panel (must use file manager)

## Performance Considerations

- **Parallel Searches**: Queries all providers simultaneously for speed
- **Caching**: API responses could be cached (future enhancement)
- **Rate Limiting**: Respects provider API rate limits
- **Async Downloads**: Plugin downloads don't block other operations

## Maintenance

### Regular Tasks
1. Monitor activity logs for unusual plugin installations
2. Review Discord notifications for installation patterns
3. Update allowed eggs list as new Minecraft versions release
4. Check provider API status for any deprecated endpoints
5. Review and rotate CurseForge API key periodically

### Updates
1. Check provider API documentation for changes
2. Test plugin installations after Pterodactyl updates
3. Update translations as needed for new features
4. Monitor provider download counts for accuracy

## Conclusion

GZ Plugin Installer provides a seamless, integrated plugin management experience for Minecraft servers in Pterodactyl Panel. It combines powerful multi-provider search with simple one-click installation, all while maintaining comprehensive logging and administrative control.

The system is designed to be:
- **User-Friendly**: Simple interface for end users
- **Administrator-Controlled**: Full control over feature availability
- **Secure**: Multiple validation layers and access controls
- **Monitored**: Complete activity tracking and Discord integration
- **Extensible**: Easy to add new providers or features

---

**Made by GZHOST** - Part of the Pterodactyl Panel Enhancement Suite

**Version**: 1.0.0  
**Last Updated**: 2026-04-14  
**Documentation**: Complete system overview and technical reference