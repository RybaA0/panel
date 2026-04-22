<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\FreePackage;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Exceptions\DisplayException;

class GzFreeServersController extends Controller
{
    /**
     * GzFreeServersController constructor.
     */
    public function __construct(private AlertsMessageBag $alert)
    {
    }

    /**
     * Display the free packages management page.
     */
    public function index(): View
    {
        $packages = FreePackage::orderBy('created_at', 'desc')->get();

        return view('admin.gzfreeservers.index', [
            'packages' => $packages,
        ]);
    }

    /**
     * Display the create package form.
     */
    public function create(): View
    {
        $nodes = Node::all();
        $eggs = Egg::with('nest')->get();

        return view('admin.gzfreeservers.create', [
            'nodes' => $nodes,
            'eggs' => $eggs,
        ]);
    }

    /**
     * Store a new free package.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => 'required|string',
            'memory' => 'required|integer|min:128',
            'disk' => 'required|integer|min:512',
            'cpu' => 'required|integer|min:10|max:1000',
            'swap' => 'required|integer|min:0',
            'io' => 'required|integer|min:10|max:1000',
            'database_limit' => 'required|integer|min:0',
            'allocation_limit' => 'required|integer|min:0',
            'backup_limit' => 'required|integer|min:0',
            'node_ids' => 'required|array|min:1',
            'node_ids.*' => 'integer|exists:nodes,id',
            'egg_ids' => 'required|array|min:1',
            'egg_ids.*' => 'integer|exists:eggs,id',
            'is_active' => 'boolean',
        ]);

        $validated['node_ids'] = implode(',', $validated['node_ids']);
        $validated['egg_ids'] = implode(',', $validated['egg_ids']);
        $validated['is_active'] = $request->has('is_active');

        FreePackage::create($validated);

        $this->alert->success('Free package created successfully.')->flash();

        return redirect()->route('admin.gzfreeservers.index');
    }

    /**
     * Display the edit package form.
     */
    public function edit(int $id): View
    {
        $package = FreePackage::findOrFail($id);
        $nodes = Node::all();
        $eggs = Egg::with('nest')->get();

        return view('admin.gzfreeservers.edit', [
            'package' => $package,
            'nodes' => $nodes,
            'eggs' => $eggs,
        ]);
    }

    /**
     * Update an existing free package.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $package = FreePackage::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => 'required|string',
            'memory' => 'required|integer|min:128',
            'disk' => 'required|integer|min:512',
            'cpu' => 'required|integer|min:10|max:1000',
            'swap' => 'required|integer|min:0',
            'io' => 'required|integer|min:10|max:1000',
            'database_limit' => 'required|integer|min:0',
            'allocation_limit' => 'required|integer|min:0',
            'backup_limit' => 'required|integer|min:0',
            'node_ids' => 'required|array|min:1',
            'node_ids.*' => 'integer|exists:nodes,id',
            'egg_ids' => 'required|array|min:1',
            'egg_ids.*' => 'integer|exists:eggs,id',
            'is_active' => 'boolean',
        ]);

        $validated['node_ids'] = implode(',', $validated['node_ids']);
        $validated['egg_ids'] = implode(',', $validated['egg_ids']);
        $validated['is_active'] = $request->has('is_active');

        $package->update($validated);

        $this->alert->success('Free package updated successfully.')->flash();

        return redirect()->route('admin.gzfreeservers.index');
    }

    /**
     * Delete a free package.
     */
    public function destroy(int $id): RedirectResponse
    {
        $package = FreePackage::findOrFail($id);

        // Check if package has active servers
        $activeServers = $package->servers()
            ->where('is_free_server', true)
            ->whereNull('deleted_at')
            ->count();

        if ($activeServers > 0) {
            $this->alert->danger("Cannot delete package. There are {$activeServers} active servers using this package.")->flash();
            return redirect()->route('admin.gzfreeservers.index');
        }

        $package->delete();

        $this->alert->success('Free package deleted successfully.')->flash();

        return redirect()->route('admin.gzfreeservers.index');
    }
}