<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\AdminLog;
use Pterodactyl\Models\User;

class AdminLogsController extends Controller
{
    /**
     * Display the admin logs page with filtering and pagination.
     */
    public function index(Request $request): View
    {
        $query = AdminLog::with('admin')->recent();

        // Filter by admin
        if ($request->filled('admin_id')) {
            $query->byAdmin($request->input('admin_id'));
        }

        // Filter by category
        if ($request->filled('category')) {
            $query->byCategory($request->input('category'));
        }

        // Filter by date range
        if ($request->filled('date_from') || $request->filled('date_to')) {
            $query->dateRange(
                $request->input('date_from'),
                $request->input('date_to')
            );
        }

        // Paginate results (25 per page)
        $logs = $query->paginate(25)->withQueryString();

        // Get list of admins for filter dropdown
        $admins = User::where('root_admin', true)
            ->orderBy('username')
            ->get(['id', 'username']);

        // Get available categories
        $categories = [
            'server' => 'Servers',
            'user' => 'Users',
            'settings' => 'Settings',
            'node' => 'Nodes',
            'database' => 'Databases',
            'location' => 'Locations',
            'nest' => 'Nests',
            'egg' => 'Eggs',
            'mount' => 'Mounts',
            'api' => 'API',
            'shop' => 'Shop',
            'gzteam' => 'GZTEAM',
            'gzfree' => 'Free Servers',
            'ticketpro' => 'TicketPro',
            'admin' => 'Admin',
        ];

        return view('admin.logs.index', [
            'logs' => $logs,
            'admins' => $admins,
            'categories' => $categories,
            'filters' => [
                'admin_id' => $request->input('admin_id'),
                'category' => $request->input('category'),
                'date_from' => $request->input('date_from'),
                'date_to' => $request->input('date_to'),
            ],
        ]);
    }
}