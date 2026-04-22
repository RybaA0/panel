<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pterodactyl\Services\Admin\AdminLogService;
use Pterodactyl\Models\AdminLog;
use Illuminate\Support\Facades\Route;

class AdminActivityLogger
{
    private AdminLogService $logService;

    public function __construct(AdminLogService $logService)
    {
        $this->logService = $logService;
    }

    /**
     * Handle an incoming request and log admin activity.
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Only log if user is authenticated and is admin
        if ($request->user() && $request->user()->root_admin) {
            $this->logActivity($request);
        }

        return $response;
    }

    /**
     * Log the admin activity.
     */
    private function logActivity(Request $request): void
    {
        try {
            $routeName = Route::currentRouteName() ?? 'unknown';
            $method = $request->method();
            $url = $request->fullUrl();
            $params = $request->route()->parameters();

            // Skip logging for logs page itself to avoid infinite loop
            if (str_contains($url, '/admin/logs')) {
                return;
            }

            // Generate action name
            $action = $this->generateActionName($routeName, $method);

            // Generate description
            $description = $this->logService->generateDescription($routeName, $method, $params);

            // Add context to description based on parameters
            $description = $this->enrichDescription($description, $params, $request);

            // Check if last 3 logs have the same description (skip if too repetitive)
            if ($this->shouldSkipDuplicate($description, $request->user()->id)) {
                return;
            }

            // Collect relevant details
            $details = $this->collectDetails($request, $params);

            // Log the activity
            $this->logService->log(
                $request->user(),
                $action,
                $description,
                $url,
                $method,
                $details
            );
        } catch (\Exception $e) {
            // Silently fail to not interrupt the application
            \Log::error('Failed to log admin activity', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Generate action name from route.
     */
    private function generateActionName(string $routeName, string $method): string
    {
        $parts = explode('.', $routeName);
        return implode('.', array_slice($parts, 1)); // Remove 'admin.' prefix
    }

    /**
     * Enrich description with context.
     */
    private function enrichDescription(string $description, array $params, Request $request): string
    {
        // Add server name if available
        if (isset($params['server'])) {
            $server = $params['server'];
            if (is_object($server) && isset($server->name)) {
                $description .= " \"{$server->name}\"";
            }
        }

        // Add user username if available
        if (isset($params['user'])) {
            $user = $params['user'];
            if (is_object($user) && isset($user->username)) {
                $description .= " \"{$user->username}\"";
            }
        }

        // Add node name if available
        if (isset($params['node'])) {
            $node = $params['node'];
            if (is_object($node) && isset($node->name)) {
                $description .= " \"{$node->name}\"";
            }
        }

        // Add location short code if available
        if (isset($params['location'])) {
            $location = $params['location'];
            if (is_object($location) && isset($location->short)) {
                $description .= " \"{$location->short}\"";
            }
        }

        return $description;
    }

    /**
     * Collect relevant details from request.
     */
    private function collectDetails(Request $request, array $params): array
    {
        $details = [];

        // Add route parameters
        if (!empty($params)) {
            $details['parameters'] = array_map(function ($param) {
                if (is_object($param)) {
                    return [
                        'id' => $param->id ?? null,
                        'type' => get_class($param),
                    ];
                }
                return $param;
            }, $params);
        }

        // Add relevant request data (exclude sensitive fields)
        $inputData = $request->except(['password', 'password_confirmation', '_token', '_method']);
        if (!empty($inputData)) {
            $details['input'] = $inputData;
        }

        return $details;
    }

    /**
     * Check if we should skip logging due to too many duplicates.
     * Returns true if last 3 logs have the exact same description.
     */
    private function shouldSkipDuplicate(string $description, int $adminId): bool
    {
        $recentLogs = AdminLog::where('admin_id', $adminId)
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->pluck('description')
            ->toArray();

        // If we have at least 3 recent logs and all match this description, skip
        if (count($recentLogs) >= 3) {
            $allMatch = true;
            foreach ($recentLogs as $log) {
                if ($log !== $description) {
                    $allMatch = false;
                    break;
                }
            }
            if ($allMatch) {
                return true;
            }
        }

        return false;
    }
}