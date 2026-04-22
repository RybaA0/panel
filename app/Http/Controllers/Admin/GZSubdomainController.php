<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\AdminLog;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Models\GZSubdomain;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Illuminate\Contracts\Console\Kernel;
use Pterodactyl\Models\GZSubdomainDomain;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Services\Subdomains\CloudflareService;
use Pterodactyl\Services\Subdomains\GZSubdomainService;
use Pterodactyl\Http\Requests\Admin\Subdomains\StoreDomainRequest;
use Pterodactyl\Http\Requests\Admin\Subdomains\UpdateDomainRequest;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class GZSubdomainController extends Controller
{
    public function __construct(
        private AlertsMessageBag $alert,
        private Kernel $kernel,
        private SettingsRepositoryInterface $settings,
        private GZSubdomainService $subdomainService,
        private CloudflareService $cloudflareService,
    ) {
    }

    /**
     * Display GZ Subdomain settings page.
     */
    public function index(): View
    {
        $enabled = $this->settings->get('gzsubdomain:enabled', false);
        $apiToken = $this->settings->get('gzsubdomain:cloudflare_api_token', '');
        $maxPerServer = $this->settings->get('gzsubdomain:max_per_server', 3);
        $maxPerUser = $this->settings->get('gzsubdomain:max_per_user', 5);
        $discordNotifications = $this->settings->get('gzsubdomain:discord_notifications', true);

        // Decrypt API token if exists
        if (!empty($apiToken)) {
            try {
                $apiToken = decrypt($apiToken);
            } catch (\Exception $e) {
                $apiToken = '';
            }
        }

        // Get statistics
        $stats = [
            'total_domains' => GZSubdomainDomain::count(),
            'active_domains' => GZSubdomainDomain::where('is_active', true)->count(),
            'total_subdomains' => GZSubdomain::count(),
        ];

        // Get domains for the domains tab
        $domains = GZSubdomainDomain::withCount('subdomains')
            ->orderBy('created_at', 'desc')
            ->get();

        // Get all subdomains for the subdomains tab
        $allSubdomains = GZSubdomain::with(['server', 'user', 'domain'])
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        return view('admin.gzsubdomain.index', [
            'enabled' => $enabled === '1' || $enabled === 1 || $enabled === true,
            'api_token' => $apiToken,
            'max_per_server' => $maxPerServer,
            'max_per_user' => $maxPerUser,
            'discord_notifications' => $discordNotifications === '1' || $discordNotifications === 1 || $discordNotifications === true,
            'stats' => $stats,
            'domains' => $domains,
            'all_subdomains' => $allSubdomains,
        ]);
    }

    /**
     * Update GZ Subdomain settings.
     */
    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => 'required|boolean',
            'api_token' => 'nullable|string|min:30',
            'max_per_server' => 'required|integer|min:0|max:50',
            'discord_notifications' => 'boolean',
        ]);
        
        // Convert checkbox to boolean
        $validated['discord_notifications'] = $request->has('discord_notifications');

        // Validate Cloudflare API token if system is enabled
        if ($validated['enabled']) {
            if (empty($validated['api_token'])) {
                $this->alert->danger('Cloudflare API Token is required when GZ Subdomain is enabled.')->flash();
                return redirect()->route('admin.gzsubdomain.index');
            }
        }

        // Save settings
        $this->settings->set('gzsubdomain:enabled', $validated['enabled']);
        
        // Encrypt API token before saving
        if (!empty($validated['api_token'])) {
            $this->settings->set('gzsubdomain:cloudflare_api_token', encrypt($validated['api_token']));
        }
        
        $this->settings->set('gzsubdomain:max_per_server', $validated['max_per_server']);
        $this->settings->set('gzsubdomain:discord_notifications', $validated['discord_notifications']);

        // Log admin action
        AdminLog::create([
            'user_id' => auth()->id(),
            'category' => 'gzsubdomain',
            'action' => 'settings.updated',
            'metadata' => [
                'enabled' => $validated['enabled'],
                'max_per_server' => $validated['max_per_server'],
                'discord_notifications' => $validated['discord_notifications'],
            ],
        ]);

        $this->kernel->call('queue:restart');
        $this->alert->success('GZ Subdomain settings have been updated successfully.')->flash();

        return redirect()->route('admin.gzsubdomain.index');
    }

    /**
     * Test Cloudflare connection.
     */
    public function testCloudflare(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'api_token' => 'required|string',
        ]);

        try {
            // Test connection using the Cloudflare service
            $result = $this->cloudflareService->testConnection($validated['api_token']);

            if ($result) {
                return response()->json([
                    'success' => true,
                    'message' => 'Connection successful! Cloudflare API Token is valid.',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to connect to Cloudflare. Please check your API Token.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Connection failed: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Display domain management page.
     */
    public function domains(): View
    {
        $domains = GZSubdomainDomain::withCount('subdomains')
            ->orderBy('created_at', 'desc')
            ->paginate(25);

        return view('admin.gzsubdomain.domains.index', [
            'domains' => $domains,
        ]);
    }

    /**
     * Show create domain form.
     */
    public function createDomain(): View
    {
        $eggs = Egg::with('nest')->orderBy('name')->get();

        return view('admin.gzsubdomain.domains.create', [
            'eggs' => $eggs,
        ]);
    }

    /**
     * Store a new domain.
     */
    public function storeDomain(StoreDomainRequest $request): RedirectResponse
    {
        try {
            $data = $request->validated();
            $domain = GZSubdomainDomain::create($data);

            // Log admin action
            AdminLog::create([
                'user_id' => auth()->id(),
                'category' => 'gzsubdomain',
                'action' => 'domain.created',
                'metadata' => [
                    'domain_id' => $domain->id,
                    'domain' => $domain->domain,
                    'record_type' => $domain->record_type,
                ],
            ]);

            $this->alert->success("Domain {$domain->domain} has been created successfully.")->flash();
            return redirect()->route('admin.gzsubdomain.domains');
        } catch (\Exception $e) {
            $this->alert->danger('Failed to create domain: ' . $e->getMessage())->flash();
            return redirect()->back()->withInput();
        }
    }

    /**
     * Show edit domain form.
     */
    public function editDomain(int $id): View
    {
        $domain = GZSubdomainDomain::with('subdomains')->findOrFail($id);
        $eggs = Egg::with('nest')->orderBy('name')->get();

        return view('admin.gzsubdomain.domains.edit', [
            'domain' => $domain,
            'eggs' => $eggs,
        ]);
    }

    /**
     * Update a domain.
     */
    public function updateDomain(UpdateDomainRequest $request, int $id): RedirectResponse
    {
        try {
            $domain = GZSubdomainDomain::findOrFail($id);
            $data = $request->validated();
            
            $domain->update($data);

            // Log admin action
            AdminLog::create([
                'user_id' => auth()->id(),
                'category' => 'gzsubdomain',
                'action' => 'domain.updated',
                'metadata' => [
                    'domain_id' => $domain->id,
                    'domain' => $domain->domain,
                ],
            ]);

            $this->alert->success("Domain {$domain->domain} has been updated successfully.")->flash();
            return redirect()->route('admin.gzsubdomain.domains');
        } catch (\Exception $e) {
            $this->alert->danger('Failed to update domain: ' . $e->getMessage())->flash();
            return redirect()->back()->withInput();
        }
    }

    /**
     * Delete a domain.
     */
    public function destroyDomain(int $id): RedirectResponse
    {
        try {
            $domain = GZSubdomainDomain::findOrFail($id);

            // Check if domain has active subdomains
            $activeSubdomains = $domain->subdomains()
                ->where('status', GZSubdomain::STATUS_ACTIVE)
                ->count();

            if ($activeSubdomains > 0) {
                $this->alert->danger("Cannot delete domain. There are {$activeSubdomains} active subdomains using this domain.")->flash();
                return redirect()->route('admin.gzsubdomain.domains');
            }

            $domainName = $domain->domain;
            $domain->delete();

            // Log admin action
            AdminLog::create([
                'user_id' => auth()->id(),
                'category' => 'gzsubdomain',
                'action' => 'domain.deleted',
                'metadata' => [
                    'domain_id' => $id,
                    'domain' => $domainName,
                ],
            ]);

            $this->alert->success("Domain {$domainName} has been deleted successfully.")->flash();
            return redirect()->route('admin.gzsubdomain.domains');
        } catch (\Exception $e) {
            $this->alert->danger('Failed to delete domain: ' . $e->getMessage())->flash();
            return redirect()->route('admin.gzsubdomain.domains');
        }
    }

    /**
     * Display all subdomains.
     */
    public function subdomains(Request $request): View
    {
        $query = GZSubdomain::with(['server', 'user', 'domain']);

        // Apply filters
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->has('domain_id') && $request->domain_id !== '') {
            $query->where('domain_id', $request->domain_id);
        }

        if ($request->has('search') && $request->search !== '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('subdomain', 'like', "%{$search}%")
                  ->orWhere('full_domain', 'like', "%{$search}%");
            });
        }

        $subdomains = $query->orderBy('created_at', 'desc')
            ->paginate(25)
            ->appends($request->query());

        $domains = GZSubdomainDomain::orderBy('domain')->get();

        return view('admin.gzsubdomain.subdomains.index', [
            'subdomains' => $subdomains,
            'domains' => $domains,
            'filters' => $request->only(['status', 'domain_id', 'search']),
        ]);
    }

    /**
     * Sync subdomain with Cloudflare.
     */
    public function syncSubdomain(int $id): RedirectResponse
    {
        try {
            $subdomain = GZSubdomain::findOrFail($id);

            // Try to sync with Cloudflare
            $this->subdomainService->syncSubdomainWithCloudflare($subdomain);

            // Log admin action
            AdminLog::create([
                'user_id' => auth()->id(),
                'category' => 'gzsubdomain',
                'action' => 'subdomain.synced',
                'metadata' => [
                    'subdomain_id' => $subdomain->id,
                    'full_domain' => $subdomain->full_domain,
                ],
            ]);

            $this->alert->success("Subdomain {$subdomain->full_domain} has been synced successfully.")->flash();
        } catch (DisplayException $e) {
            $this->alert->danger($e->getMessage())->flash();
        } catch (\Exception $e) {
            $this->alert->danger('Failed to sync subdomain: ' . $e->getMessage())->flash();
        }

        return redirect()->back();
    }

    /**
     * Delete subdomain (admin override).
     */
    public function destroySubdomain(int $id): RedirectResponse
    {
        try {
            $subdomain = GZSubdomain::findOrFail($id);
            $fullDomain = $subdomain->full_domain;

            $this->subdomainService->deleteSubdomain($subdomain);

            // Log admin action
            AdminLog::create([
                'user_id' => auth()->id(),
                'category' => 'gzsubdomain',
                'action' => 'subdomain.deleted',
                'metadata' => [
                    'subdomain_id' => $id,
                    'full_domain' => $fullDomain,
                ],
            ]);

            $this->alert->success("Subdomain {$fullDomain} has been deleted successfully.")->flash();
        } catch (\Exception $e) {
            $this->alert->danger('Failed to delete subdomain: ' . $e->getMessage())->flash();
        }

        return redirect()->back();
    }
}