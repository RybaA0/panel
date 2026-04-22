<?php

namespace Pterodactyl\Services\Admin;

use Pterodactyl\Models\AdminLog;
use Pterodactyl\Models\User;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

class AdminLogService
{
    /**
     * Log admin action.
     */
    public function log(
        User $admin,
        string $action,
        string $description,
        string $url,
        string $method,
        ?array $details = null
    ): AdminLog {
        $category = $this->getCategoryFromUrl($url);

        return AdminLog::create([
            'admin_id' => $admin->id,
            'admin_username' => $admin->username,
            'action' => $action,
            'action_category' => $category,
            'description' => $description,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'url' => $url,
            'method' => $method,
            'details' => $details,
        ]);
    }

    /**
     * Get action category from URL.
     */
    public function getCategoryFromUrl(string $url): string
    {
        if (Str::contains($url, '/admin/servers')) {
            return 'server';
        } elseif (Str::contains($url, '/admin/users')) {
            return 'user';
        } elseif (Str::contains($url, '/admin/settings')) {
            return 'settings';
        } elseif (Str::contains($url, '/admin/nodes')) {
            return 'node';
        } elseif (Str::contains($url, '/admin/databases')) {
            return 'database';
        } elseif (Str::contains($url, '/admin/locations')) {
            return 'location';
        } elseif (Str::contains($url, '/admin/nests')) {
            return 'nest';
        } elseif (Str::contains($url, '/admin/mounts')) {
            return 'mount';
        } elseif (Str::contains($url, '/admin/api')) {
            return 'api';
        } elseif (Str::contains($url, '/admin/shop')) {
            return 'shop';
        } elseif (Str::contains($url, '/admin/gzteam')) {
            return 'gzteam';
        } elseif (Str::contains($url, '/admin/gzfreeservers')) {
            return 'gzfree';
        } elseif (Str::contains($url, '/admin/ticketpro')) {
            return 'ticketpro';
        } else {
            return 'admin';
        }
    }

    /**
     * Generate description from route and parameters.
     * Returns action verb (viewed/edited/deleted/created) + resource name.
     */
    public function generateDescription(string $routeName, string $method, array $params = []): string
    {
        $verb = $this->getActionVerb($method);
        
        // Server actions
        if (Str::contains($routeName, 'admin.servers')) {
            if (Str::contains($routeName, 'view')) {
                return "{$verb} server details";
            } elseif (Str::contains($routeName, 'new') || $method === 'POST' && !Str::contains($routeName, 'view')) {
                return "Created new server";
            } elseif ($method === 'PATCH') {
                return "Edited server";
            } elseif ($method === 'DELETE') {
                return "Deleted server";
            } elseif (Str::contains($routeName, 'suspension')) {
                return "Edited server suspension status";
            } elseif (Str::contains($routeName, 'reinstall')) {
                return "Created server reinstall";
            }
            return "{$verb} server";
        }

        // User actions
        if (Str::contains($routeName, 'admin.users')) {
            if (Str::contains($routeName, 'view')) {
                return "{$verb} user profile";
            } elseif (Str::contains($routeName, 'new') || $method === 'POST') {
                return "Created new user";
            } elseif ($method === 'PATCH') {
                return "Edited user";
            } elseif ($method === 'DELETE') {
                return "Deleted user";
            }
            return "{$verb} user";
        }

        // Settings
        if (Str::contains($routeName, 'admin.settings')) {
            return $method === 'GET' ? "Viewed panel settings" : "Edited panel settings";
        }

        // Node actions
        if (Str::contains($routeName, 'admin.nodes')) {
            if (Str::contains($routeName, 'view')) {
                return "{$verb} node details";
            } elseif (Str::contains($routeName, 'new') || $method === 'POST' && !Str::contains($routeName, 'view')) {
                return "Created new node";
            } elseif ($method === 'PATCH') {
                return "Edited node";
            } elseif ($method === 'DELETE') {
                return "Deleted node";
            }
            return "{$verb} node";
        }

        // Database actions
        if (Str::contains($routeName, 'admin.databases')) {
            if (Str::contains($routeName, 'view')) {
                return "{$verb} database host details";
            } elseif ($method === 'POST') {
                return "Created new database host";
            } elseif ($method === 'PATCH') {
                return "Edited database host";
            } elseif ($method === 'DELETE') {
                return "Deleted database host";
            }
            return "{$verb} database host";
        }

        // Location actions
        if (Str::contains($routeName, 'admin.locations')) {
            if (Str::contains($routeName, 'view')) {
                return "{$verb} location details";
            } elseif ($method === 'POST') {
                return "Created new location";
            } elseif ($method === 'PATCH') {
                return "Edited location";
            } elseif ($method === 'DELETE') {
                return "Deleted location";
            }
            return "{$verb} location";
        }

        // Shop actions
        if (Str::contains($routeName, 'admin.shop')) {
            if (Str::contains($routeName, 'settings')) {
                return $method === 'GET' ? "Viewed shop settings" : "Edited shop settings";
            } elseif (Str::contains($routeName, 'payments')) {
                return "Viewed payments list";
            }
            return "{$verb} shop";
        }

        // GZTEAM actions
        if (Str::contains($routeName, 'admin.gzteam')) {
            return $method === 'GET' ? "Viewed GZTEAM settings" : "Edited GZTEAM settings";
        }

        // Nest actions
        if (Str::contains($routeName, 'admin.nests')) {
            return match($method) {
                'GET' => "Viewed nest",
                'POST' => "Created new nest",
                'PATCH' => "Edited nest",
                'DELETE' => "Deleted nest",
                default => "{$verb} nest",
            };
        }

        // Egg actions (contained in nests routes)
        if (Str::contains($routeName, 'eggs')) {
            return match($method) {
                'GET' => "Viewed egg",
                'POST' => "Created new egg",
                'PATCH' => "Edited egg",
                'DELETE' => "Deleted egg",
                default => "{$verb} egg",
            };
        }

        // Mount actions
        if (Str::contains($routeName, 'admin.mounts')) {
            return match($method) {
                'GET' => "Viewed mount",
                'POST' => "Created new mount",
                'PATCH' => "Edited mount",
                'DELETE' => "Deleted mount",
                default => "{$verb} mount",
            };
        }

        // Default with verb
        return match($method) {
            'GET' => "Viewed page",
            'POST' => "Created resource",
            'PATCH', 'PUT' => "Edited resource",
            'DELETE' => "Deleted resource",
            default => "Performed action",
        };
    }

    /**
     * Get action verb based on HTTP method.
     */
    private function getActionVerb(string $method): string
    {
        return match($method) {
            'GET' => 'Viewed',
            'POST' => 'Created',
            'PATCH', 'PUT' => 'Edited',
            'DELETE' => 'Deleted',
            default => 'Performed',
        };
    }
}