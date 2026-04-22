<?php

use Pterodactyl\Enum\ResourceLimit;
use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Api\Client;
use Pterodactyl\Http\Middleware\Activity\ServerSubject;
use Pterodactyl\Http\Middleware\Activity\AccountSubject;
use Pterodactyl\Http\Middleware\RequireTwoFactorAuthentication;
use Pterodactyl\Http\Middleware\Api\Client\Server\ResourceBelongsToServer;
use Pterodactyl\Http\Middleware\Api\Client\Server\AuthenticateServerAccess;

/*
|--------------------------------------------------------------------------
| Client Control API
|--------------------------------------------------------------------------
|
| Endpoint: /api/client
|
*/
Route::get('/', [Client\ClientController::class, 'index'])->name('api:client.index');
Route::get('/permissions', [Client\ClientController::class, 'permissions']);

/*
|--------------------------------------------------------------------------
| Shop API
|--------------------------------------------------------------------------
|
| Endpoint: /api/shop
|
*/
Route::group(['prefix' => '/shop'], function () {
    Route::get('/categories', [Client\Shop\ShopController::class, 'categories']);
    Route::get('/categories/{category}', [Client\Shop\ShopController::class, 'games']);
    Route::get('/payment/invoice/{id}', [Client\Shop\PaymentController::class, 'viewInvoice']);
    Route::post('/order', [Client\Shop\ShopController::class, 'order']);

    Route::post('/payment', [Client\Shop\PaymentController::class, 'getDetails']);
    Route::post('/payment/paypal', [Client\Shop\PaymentController::class, 'paypal']);
    Route::post('/payment/stripe', [Client\Shop\PaymentController::class, 'stripe']);

    Route::group(['prefix' => '/affiliate'], function () {
        Route::get('/', [Client\Shop\AffiliateController::class, 'index']);
        Route::post('/withdraw', [Client\Shop\AffiliateController::class, 'withdraw']);
        Route::post('/code', [Client\Shop\AffiliateController::class, 'updateCode']);
    });
});

/*
|--------------------------------------------------------------------------
| GZ Free Servers API
|--------------------------------------------------------------------------
|
| Endpoint: /api/client/gzfreeservers
|
*/
Route::group(['prefix' => '/gzfreeservers'], function () {
    Route::get('/packages', [Client\GzFreeServersController::class, 'getPackages']);
    Route::get('/user-info', [Client\GzFreeServersController::class, 'getUserInfo']);
    Route::post('/create', [Client\GzFreeServersController::class, 'createServer']);
    Route::post('/renew/{server}', [Client\GzFreeServersController::class, 'renewServer']);
    Route::delete('/delete/{server}', [Client\GzFreeServersController::class, 'deleteServer']);
});

Route::prefix('/account')->middleware(AccountSubject::class)->group(function () {
    Route::prefix('/')->withoutMiddleware(RequireTwoFactorAuthentication::class)->group(function () {
        Route::get('/', [Client\AccountController::class, 'index'])->name('api:client.account');
        Route::get('/two-factor', [Client\TwoFactorController::class, 'index']);
        Route::post('/two-factor', [Client\TwoFactorController::class, 'store']);
        Route::post('/two-factor/disable', [Client\TwoFactorController::class, 'delete']);
    });

    Route::put('/email', [Client\AccountController::class, 'updateEmail'])
        ->middleware('throttle')
        ->name('api:client.account.update-email');
    Route::put('/password', [Client\AccountController::class, 'updatePassword'])->name('api:client.account.update-password');
    Route::put('/language', [Client\AccountController::class, 'updateLanguage'])->name('api:client.account.update-language');

    Route::get('/activity', Client\ActivityLogController::class)->name('api:client.account.activity');

    Route::get('/api-keys', [Client\ApiKeyController::class, 'index']);
    Route::post('/api-keys', [Client\ApiKeyController::class, 'store']);
    Route::delete('/api-keys/{identifier}', [Client\ApiKeyController::class, 'delete']);

    Route::get('/personal', [Client\PersonalSettingsController::class, 'index']);
    Route::post('/personal', [Client\PersonalSettingsController::class, 'savePersonalSettings']);

    Route::prefix('/ssh-keys')->group(function () {
        Route::get('/', [Client\SSHKeyController::class, 'index']);
        Route::post('/', [Client\SSHKeyController::class, 'store']);
        Route::post('/remove', [Client\SSHKeyController::class, 'delete']);
    });

    // TicketPro Routes
    Route::prefix('/ticketpro')->group(function () {
        Route::get('/departments', [Client\TicketPro\TicketController::class, 'getDepartments']);
        Route::get('/tickets', [Client\TicketPro\TicketController::class, 'listTickets']);
        Route::post('/tickets', [Client\TicketPro\TicketController::class, 'createTicket']);
        Route::get('/tickets/{id}', [Client\TicketPro\TicketController::class, 'getTicket']);
        Route::post('/tickets/{id}/reply', [Client\TicketPro\TicketController::class, 'replyTicket']);
        Route::post('/tickets/{id}/close', [Client\TicketPro\TicketController::class, 'closeTicket']);
        Route::get('/unread', [Client\TicketPro\TicketController::class, 'getUnreadCount']);
        Route::post('/attachments', [Client\TicketPro\TicketController::class, 'uploadAttachment']);
        Route::get('/attachments/{id}', [Client\TicketPro\TicketController::class, 'downloadAttachment']);
    });
});

/*
|--------------------------------------------------------------------------
| Client Control API
|--------------------------------------------------------------------------
|
| Endpoint: /api/client/servers/{server}
|
*/
Route::group([
    'prefix' => '/servers/{server}',
    'middleware' => [
        ServerSubject::class,
        AuthenticateServerAccess::class,
        ResourceBelongsToServer::class,
    ],
], function () {
    Route::get('/', [Client\Servers\ServerController::class, 'index'])->name('api:client:server.view');
    Route::middleware([ResourceLimit::Websocket->middleware()])
        ->get('/websocket', Client\Servers\WebsocketController::class)
        ->name('api:client:server.ws');
    Route::get('/resources', Client\Servers\ResourceUtilizationController::class)->name('api:client:server.resources');
    Route::get('/activity', Client\Servers\ActivityLogController::class)->name('api:client:server.activity');
    Route::get('/server-logs', Client\Servers\ServerLogController::class)->name('api:client:server.server-logs');

    Route::get('/command-history', [Client\Servers\CommandHistoryController::class, 'index']);
    Route::post('/command-history', [Client\Servers\CommandHistoryController::class, 'store']);
    Route::post('/command', [Client\Servers\CommandController::class, 'index']);
    Route::post('/power', [Client\Servers\PowerController::class, 'index']);
    Route::post('/gpanel-ai', [Client\Servers\GPanelAIController::class, 'analyze']);

    Route::group(['prefix' => '/databases'], function () {
        Route::get('/', [Client\Servers\DatabaseController::class, 'index']);
        Route::middleware([ResourceLimit::Database->middleware()])
            ->post('/', [Client\Servers\DatabaseController::class, 'store']);
        Route::post('/{database}/rotate-password', [Client\Servers\DatabaseController::class, 'rotatePassword']);
        Route::delete('/{database}', [Client\Servers\DatabaseController::class, 'delete']);
    });

    Route::group(['prefix' => '/files'], function () {
        Route::get('/list', [Client\Servers\FileController::class, 'directory']);
        Route::get('/contents', [Client\Servers\FileController::class, 'contents']);
        Route::get('/download', [Client\Servers\FileController::class, 'download']);
        Route::put('/rename', [Client\Servers\FileController::class, 'rename']);
        Route::post('/copy', [Client\Servers\FileController::class, 'copy']);
        Route::post('/write', [Client\Servers\FileController::class, 'write']);
        Route::post('/compress', [Client\Servers\FileController::class, 'compress']);
        Route::post('/decompress', [Client\Servers\FileController::class, 'decompress']);
        Route::post('/delete', [Client\Servers\FileController::class, 'delete']);
        Route::post('/create-folder', [Client\Servers\FileController::class, 'create']);
        Route::post('/chmod', [Client\Servers\FileController::class, 'chmod']);
        Route::middleware([ResourceLimit::FilePull->middleware()])
            ->post('/pull', [Client\Servers\FileController::class, 'pull']);
        Route::get('/upload', Client\Servers\FileUploadController::class);
    });

    Route::group(['prefix' => '/schedules'], function () {
        Route::get('/', [Client\Servers\ScheduleController::class, 'index']);
        Route::middleware([ResourceLimit::Schedule->middleware()])
            ->post('/', [Client\Servers\ScheduleController::class, 'store']);
        Route::get('/{schedule}', [Client\Servers\ScheduleController::class, 'view']);
        Route::post('/{schedule}', [Client\Servers\ScheduleController::class, 'update']);
        Route::post('/{schedule}/execute', [Client\Servers\ScheduleController::class, 'execute']);
        Route::delete('/{schedule}', [Client\Servers\ScheduleController::class, 'delete']);

        Route::post('/{schedule}/tasks', [Client\Servers\ScheduleTaskController::class, 'store']);
        Route::post('/{schedule}/tasks/{task}', [Client\Servers\ScheduleTaskController::class, 'update']);
        Route::delete('/{schedule}/tasks/{task}', [Client\Servers\ScheduleTaskController::class, 'delete']);
    });

    Route::group(['prefix' => '/network'], function () {
        Route::get('/allocations', [Client\Servers\NetworkAllocationController::class, 'index']);
        Route::middleware([ResourceLimit::Allocation->middleware()])
            ->post('/allocations', [Client\Servers\NetworkAllocationController::class, 'store']);
        Route::post('/allocations/{allocation}', [Client\Servers\NetworkAllocationController::class, 'update']);
        Route::post('/allocations/{allocation}/primary', [Client\Servers\NetworkAllocationController::class, 'setPrimary']);
        Route::delete('/allocations/{allocation}', [Client\Servers\NetworkAllocationController::class, 'delete']);
    });

    Route::group(['prefix' => '/users'], function () {
        Route::get('/', [Client\Servers\SubuserController::class, 'index']);
        Route::middleware([ResourceLimit::Subuser->middleware()])
            ->post('/', [Client\Servers\SubuserController::class, 'store']);
        Route::get('/{user}', [Client\Servers\SubuserController::class, 'view']);
        Route::post('/{user}', [Client\Servers\SubuserController::class, 'update']);
        Route::delete('/{user}', [Client\Servers\SubuserController::class, 'delete']);
    });

    Route::group(['prefix' => '/backups'], function () {
        Route::get('/', [Client\Servers\BackupController::class, 'index']);
        Route::post('/', [Client\Servers\BackupController::class, 'store']);
        Route::get('/{backup}', [Client\Servers\BackupController::class, 'view']);
        Route::get('/{backup}/download', [Client\Servers\BackupController::class, 'download']);
        Route::post('/{backup}/lock', [Client\Servers\BackupController::class, 'toggleLock']);
        Route::middleware([ResourceLimit::Backup->middleware()])
            ->post('/{backup}/restore', [Client\Servers\BackupController::class, 'restore']);
        Route::delete('/{backup}', [Client\Servers\BackupController::class, 'delete']);
    });

    Route::group(['prefix' => '/startup'], function () {
        Route::get('/', [Client\Servers\StartupController::class, 'index']);
        Route::put('/variable', [Client\Servers\StartupController::class, 'update']);
    });

    Route::group(['prefix' => '/subdomains'], function () {
        Route::get('/', [Client\Servers\SubdomainController::class, 'index']);
        Route::get('/domains', [Client\Servers\SubdomainController::class, 'availableDomains']);
        Route::post('/', [Client\Servers\SubdomainController::class, 'store']);
        Route::get('/{subdomain}', [Client\Servers\SubdomainController::class, 'show']);
        Route::delete('/{subdomain}', [Client\Servers\SubdomainController::class, 'destroy']);
    });

    Route::group(['prefix' => '/minecraft'], function () {
        Route::get('/plugins/settings', [Client\Servers\MinecraftPluginInstallerController::class, 'getSettings']);
        Route::get('/plugins/server-version', [Client\Servers\MinecraftPluginInstallerController::class, 'getServerMinecraftVersion']);
        Route::get('/plugins', [Client\Servers\MinecraftPluginInstallerController::class, 'index']);
        Route::get('/plugins/installed', [Client\Servers\MinecraftPluginInstallerController::class, 'getInstalledPlugins']);
        Route::get('/plugins/{pluginId}/versions', [Client\Servers\MinecraftPluginInstallerController::class, 'versions']);
        Route::get('/plugins/minecraft-versions', [Client\Servers\MinecraftPluginInstallerController::class, 'getMinecraftVersions']);
        Route::get('/plugins/loaders', [Client\Servers\MinecraftPluginInstallerController::class, 'getPluginLoaders']);
        Route::post('/plugins/install', [Client\Servers\MinecraftPluginInstallerController::class, 'install']);
        Route::delete('/plugins/{pluginId}', [Client\Servers\MinecraftPluginInstallerController::class, 'removePlugin']);
    });

    Route::group(['prefix' => '/settings'], function () {
        Route::post('/rename', [Client\Servers\SettingsController::class, 'rename']);
        Route::post('/reinstall', [Client\Servers\SettingsController::class, 'reinstall']);
        Route::put('/docker-image', [Client\Servers\SettingsController::class, 'dockerImage']);

        Route::get('/renew', [Client\Servers\ServerRenewController::class, 'index'])->withoutMiddleware([AuthenticateServerAccess::class]);
        Route::post('/renew', [Client\Servers\ServerRenewController::class, 'renew'])->withoutMiddleware([AuthenticateServerAccess::class]);
    });
});
