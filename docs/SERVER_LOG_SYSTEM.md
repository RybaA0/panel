# Server Log System - Complete Documentation

## Overview

The Server Log System is a comprehensive logging solution integrated into Pterodactyl Panel that tracks and displays server errors, crashes, and important events. It features a hamburger menu interface with three tabs for easy navigation.

## Features

### 📋 Three-Tab Interface
1. **Activity Log** - Standard Pterodactyl activity logs (existing functionality)
2. **Server Log** - NEW: Server errors and crash logs
3. **Console Log** - NEW: Server console output logs

### 🔍 Server Log Capabilities
- Tracks server crashes and errors
- Captures EULA acceptance issues
- Monitors Java version mismatches
- Detects port conflicts
- Logs Wings network errors
- Records permission denied errors
- Stores missing files/directories errors
- Supports bilingual error messages (English/Polish)

## Architecture

### Backend Components

#### 1. Database
**Migration**: `database/migrations/2026_04_05_110849_create_server_logs_table.php`
```php
Schema::create('server_logs', function (Blueprint $table) {
    $table->id();
    $table->unsignedInteger('server_id');
    $table->string('level'); // 'error', 'warning', 'info'
    $table->string('type'); // Error type identifier
    $table->text('message'); // Human-readable message
    $table->json('details')->nullable(); // Additional context
    $table->timestamps();
});
```

#### 2. Model
**File**: `app/Models/ServerLog.php`
- Eloquent model for server logs
- Relationship: `belongsTo(Server::class)`
- Auto-casts `details` to array

#### 3. Controller
**File**: `app/Http/Controllers/Api/Client/Servers/ServerLogController.php`
- Method: `index()` - Returns paginated server logs
- Authorization: Requires `activity.*` permission
- Returns: Transformed JSON response

#### 4. Transformer
**File**: `app/Transformers/Api/Client/ServerLogTransformer.php`
- Transforms ServerLog models to API responses
- Includes: id, level, type, message, details, timestamps

#### 5. API Route
**File**: `routes/api-client.php`
```php
Route::get('/servers/{server}/server-logs', [ServerLogController::class, 'index'])
    ->name('api:client:server.server-logs');
```

#### 6. Language Files
**English**: `resources/lang/en/server_log.php`
**Polish**: `resources/lang/pl/server_log.php`

Supported error types:
- `startup_failed` - Server startup failure
- `missing_files` - Missing required files
- `permission_denied` - Permission issues
- `eula_not_accepted` - Minecraft EULA not accepted
- `java_version_mismatch` - Incompatible Java version
- `port_in_use` - Port already in use
- `wings_connection_error` - Wings connection failed
- `wings_network_error` - Wings network error
- `out_of_memory` - Out of memory
- `disk_full` - Disk space full

### Frontend Components

#### 1. Main Container
**File**: `resources/scripts/components/server/ServerActivityLogContainer.tsx`
- Renders the three-tab interface
- Manages active tab state
- Coordinates tab content display

#### 2. Tab Navigation
**File**: `resources/scripts/components/server/activity/TabNavigation.tsx`
- Hamburger menu with 3 tabs
- Responsive design (select on mobile, buttons on desktop)
- Icons: ClipboardListIcon, ExclamationCircleIcon, TerminalIcon

#### 3. Server Log Container
**File**: `resources/scripts/components/server/activity/ServerLogContainer.tsx`
- Fetches and displays server error logs
- Pagination support
- Real-time updates with SWR

#### 4. Server Log Entry
**File**: `resources/scripts/components/server/activity/ServerLogEntry.tsx`
- Displays individual log entries
- Color-coded by severity (error=red, warning=yellow, info=blue)
- Shows timestamp, type, message, and details
- Expandable details section

#### 5. Console Log Container
**File**: `resources/scripts/components/server/activity/ConsoleLogContainer.tsx`
- Placeholder for future console log implementation
- Designed to capture real-time console output

#### 6. API Hooks
**Server Logs**: `resources/scripts/api/server/serverLogs.ts`
```typescript
useServerLogs(serverId: string, config?: SWRConfiguration)
```

**Console Logs**: `resources/scripts/api/server/consoleLogs.ts`
```typescript
useConsoleLogs(serverId: string, config?: SWRConfiguration)
```

## Usage

### Automatic Logging (Recommended)

The system automatically captures errors from Wings through the Activity Processing Controller:

**File**: `app/Http/Controllers/Api/Remote/ActivityProcessingController.php`

Example logged events:
- EULA acceptance failures
- Java version mismatches  
- Port conflicts
- Permission errors
- Missing files

### Manual Logging

You can manually create server logs in your code:

```php
use Pterodactyl\Models\ServerLog;

ServerLog::create([
    'server_id' => $server->id,
    'level' => 'error',
    'type' => 'startup_failed',
    'message' => 'Server failed to start',
    'details' => [
        'exit_code' => 1,
        'error' => 'Cannot bind to port 25565',
    ],
]);
```

### Event Listeners

Create custom event listeners to automatically log errors:

```php
<?php

namespace App\Listeners;

use Pterodactyl\Events\Server\Installed;
use Pterodactyl\Models\ServerLog;

class ServerInstallationListener
{
    public function handle(Installed $event): void
    {
        if (!$event->server->installed) {
            ServerLog::create([
                'server_id' => $event->server->id,
                'level' => 'error',
                'type' => 'installation_failed',
                'message' => 'Server installation failed',
                'details' => ['timestamp' => now()],
            ]);
        }
    }
}
```

## Accessing the Interface

Navigate to:
```
http://your-panel.com/server/{server-uuid}/activity
```

The interface will display three tabs:
1. **Activity Log** - User actions and system events
2. **Server Log** - Server errors and crashes (NEW)
3. **Console Log** - Server console output (Coming soon)

## Testing

### Add Test Logs

```php
php artisan tinker
```

```php
use Pterodactyl\Models\ServerLog;

// Find your server
$server = \Pterodactyl\Models\Server::find(1);

// Create test log
ServerLog::create([
    'server_id' => $server->id,
    'level' => 'error',
    'type' => 'eula_not_accepted',
    'message' => 'EULA must be accepted to start the server',
    'details' => [
        'console' => 'You need to agree to the EULA in order to run the server',
    ],
]);
```

### View Logs

```php
// Get all logs for a server
$logs = ServerLog::where('server_id', 1)->get();

// Get error logs only
$errors = ServerLog::where('server_id', 1)
    ->where('level', 'error')
    ->orderBy('created_at', 'desc')
    ->get();
```

## API Endpoints

### Get Server Logs
```
GET /api/client/servers/{server}/server-logs
```

**Response**:
```json
{
  "data": [
    {
      "id": 1,
      "level": "error",
      "type": "eula_not_accepted",
      "message": "EULA must be accepted to start the server",
      "details": {
        "console": "You need to agree to the EULA..."
      },
      "created_at": "2026-04-05T16:00:00.000Z",
      "updated_at": "2026-04-05T16:00:00.000Z"
    }
  ],
  "meta": {
    "pagination": {
      "total": 10,
      "count": 10,
      "per_page": 50,
      "current_page": 1,
      "total_pages": 1
    }
  }
}
```

## Customization

### Adding New Error Types

1. **Add to language files**:
```php
// resources/lang/en/server_log.php
'types' => [
    'your_custom_error' => 'Your Custom Error Description',
],
```

2. **Log the error**:
```php
ServerLog::create([
    'server_id' => $serverId,
    'level' => 'warning',
    'type' => 'your_custom_error',
    'message' => 'Something went wrong',
    'details' => ['context' => 'Additional info'],
]);
```

### Styling

The interface uses Tailwind CSS. Customize colors in:
- `ServerLogEntry.tsx` - Individual log entry styles
- `TabNavigation.tsx` - Tab button styles
- `ServerLogContainer.tsx` - Container and layout styles

## Troubleshooting

### Logs not appearing
1. Check server ID matches: `SELECT * FROM server_logs WHERE server_id = YOUR_ID;`
2. Clear Laravel cache: `php artisan cache:clear`
3. Clear route cache: `php artisan route:clear`
4. Rebuild frontend: `npm run build`

### Permission errors
- Ensure user has `activity.*` permission on the server
- Check route middleware in `routes/api-client.php`

### Translation not working
- Verify language files exist in `resources/lang/{locale}/server_log.php`
- Check user's language setting in database
- Clear config cache: `php artisan config:clear`

## Future Enhancements

- [ ] Real-time console log streaming
- [ ] Export logs to file
- [ ] Advanced filtering (by level, type, date range)
- [ ] Email notifications for critical errors
- [ ] Automatic error pattern detection
- [ ] Integration with external monitoring tools

## Credits

Developed for Pterodactyl Panel
Created: April 5, 2026
Version: 1.0.0