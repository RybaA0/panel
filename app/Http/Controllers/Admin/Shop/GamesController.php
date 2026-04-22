<?php

namespace Pterodactyl\Http\Controllers\Admin\Shop;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class GamesController extends Controller
{
    /**
     * @var \Prologue\Alerts\AlertsMessageBag
     */
    protected $alert;

    /**
     * @var \Pterodactyl\Contracts\Repository\SettingsRepositoryInterface
     */
    protected $settingsRepository;

    /**
     * CategoriesController constructor.
     * @param AlertsMessageBag $alert
     * @param SettingsRepositoryInterface $settingsRepository
     */
    public function __construct(AlertsMessageBag $alert, SettingsRepositoryInterface $settingsRepository)
    {
        $this->alert = $alert;
        $this->settingsRepository = $settingsRepository;
    }

    /**
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function index()
    {
        $categories = DB::table('game_category')->orderBy('sort', 'ASC')->get();

        return view('admin.shop.games.index', [
            'categories' => $categories,
        ]);
    }

    /**
     * @param Request $request
     * @param $id
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function games(Request $request, $id)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $id)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $games = DB::table('games')->where('category_id', '=', $category[0]->id)->orderBy('sort', 'ASC')->get();

        return view('admin.shop.games.games', [
            'category' => $category[0],
            'currency' => $this->settingsRepository->get('settings::shop::currency', 'USD'),
            'games' => $games,
        ]);
    }

    /**
     * @param Request $request
     * @param $id
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function create(Request $request, $id)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $id)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        return view('admin.shop.games.create', [
            'category' => $category[0],
            'nodes' => DB::table('nodes')->get(),
            'eggs' => DB::table('eggs')->get(),
			'currency' => $this->settingsRepository->get('settings::shop::currency', 'USD'),
        ]);
    }

    /**
     * @param Request $request
     * @param $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws DisplayException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request, $id)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $id)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $this->validate($request, [
            'name' => 'required|min:1|max:40',
            'image_url' => 'required|min:1',
            'short_url' => 'required|max:20',
            'price' => 'required|numeric',
            'database_limit' => 'required|integer|min:0',
            'allocation_limit' => 'required|integer|min:0',
            'backup_limit' => 'required|integer|min:0',
            'memory' => 'required|integer|min:0',
            'disk' => 'required|integer|min:0',
            'cpu' => 'required|integer|min:0',
            'swap' => 'required|integer|min:0',
            'egg_id' => 'required|integer|min:1',
            'node_ids' => 'required|array',
            'hide' => 'sometimes|min:0|max:1',
            'duration_days' => 'sometimes|array',
            'duration_days.*' => 'nullable|integer|min:1',
            'duration_prices' => 'sometimes|array',
            'duration_prices.*' => 'nullable|numeric|min:0',
        ]);

        $shortUrlExists = DB::table('games')->where('category_id', '=', $category[0]->id)->where('short_url', '=', trim($request->input('short_url')))->get();
        if (count($shortUrlExists) > 0) {
            throw new DisplayException('Short url exists.');
        }

        $egg = DB::table('eggs')->where('id', '=', (int) $request->input('egg_id'))->get();
        if (count($egg) < 1) {
            throw new DisplayException('Egg not found.');
        }

        foreach ($request->input('node_ids', []) as $node_id) {
            $node = DB::table('nodes')->where('id', '=', $node_id)->get();
            if (count($node) < 1) {
                throw new DisplayException('Node not found.');
            }
        }

        $lastSort = DB::table('games')->where('category_id', '=', $category[0]->id)->orderBy('sort', 'DESC')->get();

        // Przetwarzanie opcji długości pakietu
        $durationDays = $request->input('duration_days', []);
        $durationPrices = $request->input('duration_prices', []);
        
        // Filtrowanie pustych wartości i tworzenie par dni-cena
        $filteredDays = [];
        $filteredPrices = [];
        foreach ($durationDays as $index => $days) {
            if (!empty($days) && isset($durationPrices[$index]) && !empty($durationPrices[$index])) {
                $filteredDays[] = (int) $days;
                $filteredPrices[] = (float) $durationPrices[$index];
            }
        }

        DB::table('games')->insert([
            'name' => trim(strip_tags($request->input('name'))),
            'image_url' => trim($request->input('image_url')),
            'short_url' => trim($request->input('short_url')),
            'price' => $request->input('price'),
            'database_limit' => (int) $request->input('database_limit'),
            'backup_limit' => (int) $request->input('backup_limit'),
            'allocation_limit' => (int) $request->input('allocation_limit'),
            'memory' => (int) $request->input('memory'),
            'disk' => (int) $request->input('disk'),
            'cpu' => (int) $request->input('cpu'),
            'swap' => (int) $request->input('swap'),
            'egg_id' => (int) $request->input('egg_id'),
            'node_ids' => implode(',', $request->input('node_ids')),
            'category_id' => $category[0]->id,
            'hide' => (int) $request->input('hide', 0),
            'sort' => count($lastSort) < 1 ? 1 : $lastSort[0]->sort + 1,
            'duration_days' => !empty($filteredDays) ? json_encode($filteredDays) : null,
            'duration_prices' => !empty($filteredPrices) ? json_encode($filteredPrices) : null,
        ]);

        $this->alert->success('You\'ve successfully edited this game.')->flash();

        return redirect()->route('admin.shop.categories.games', $category[0]->id);
    }

    /**
     * @param Request $request
     * @param $categoryId
     * @param $gameId
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function edit(Request $request, $categoryId, $gameId)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $categoryId)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $game = DB::table('games')->where('category_id', '=', $category[0]->id)->where('id', '=', (int) $gameId)->get();
        if (count($game) < 1) {
            throw new NotFoundHttpException('Game not found.');
        }

        return view('admin.shop.games.edit', [
            'category' => $category[0],
            'game' => $game[0],
            'nodes' => DB::table('nodes')->get(),
            'eggs' => DB::table('eggs')->get(),
            'currency' => $this->settingsRepository->get('settings::shop::currency', 'USD'),
            'categories' => DB::table('game_category')->where('id', '!=', $category[0]->id)->orderBy('sort', 'ASC')->get(),
        ]);
    }

    public function update(Request $request, $categoryId, $gameId)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $categoryId)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $game = DB::table('games')->where('category_id', '=', $category[0]->id)->where('id', '=', (int) $gameId)->get();
        if (count($game) < 1) {
            throw new NotFoundHttpException('Game not found.');
        }

        $this->validate($request, [
            'name' => 'required|min:1|max:40',
            'image_url' => 'required|min:1',
            'short_url' => 'required|max:20',
            'price' => 'required|numeric',
            'database_limit' => 'required|integer|min:0',
            'allocation_limit' => 'required|integer|min:0',
            'backup_limit' => 'required|integer|min:0',
            'memory' => 'required|integer|min:0',
            'disk' => 'required|integer|min:0',
            'cpu' => 'required|integer|min:0',
            'swap' => 'required|integer|min:0',
            'egg_id' => 'required|integer|min:1',
            'node_ids' => 'required|array',
            'hide' => 'sometimes|min:0|max:1',
            'duration_days' => 'sometimes|array',
            'duration_days.*' => 'nullable|integer|min:1',
            'duration_prices' => 'sometimes|array',
            'duration_prices.*' => 'nullable|numeric|min:0',
        ]);

        $shortUrlExists = DB::table('games')->where('category_id', '=', $category[0]->id)->where('short_url', '=', trim($request->input('short_url')))->where('id', '!=', $game[0]->id)->get();
        if (count($shortUrlExists) > 0) {
            throw new DisplayException('Short url exists.');
        }

        $egg = DB::table('eggs')->where('id', '=', (int) $request->input('egg_id'))->get();
        if (count($egg) < 1) {
            throw new DisplayException('Egg not found.');
        }

        foreach ($request->input('node_ids', []) as $node_id) {
            $node = DB::table('nodes')->where('id', '=', $node_id)->get();
            if (count($node) < 1) {
                throw new DisplayException('Node not found.');
            }
        }

        // Przetwarzanie opcji długości pakietu
        $durationDays = $request->input('duration_days', []);
        $durationPrices = $request->input('duration_prices', []);
        
        // Filtrowanie pustych wartości i tworzenie par dni-cena
        $filteredDays = [];
        $filteredPrices = [];
        foreach ($durationDays as $index => $days) {
            if (!empty($days) && isset($durationPrices[$index]) && !empty($durationPrices[$index])) {
                $filteredDays[] = (int) $days;
                $filteredPrices[] = (float) $durationPrices[$index];
            }
        }

        DB::table('games')->where('id', '=', $game[0]->id)->update([
            'name' => trim(strip_tags($request->input('name'))),
            'image_url' => trim($request->input('image_url')),
            'short_url' => trim($request->input('short_url')),
            'price' => $request->input('price'),
            'database_limit' => (int) $request->input('database_limit'),
            'backup_limit' => (int) $request->input('backup_limit'),
            'allocation_limit' => (int) $request->input('allocation_limit'),
            'memory' => (int) $request->input('memory'),
            'disk' => (int) $request->input('disk'),
            'cpu' => (int) $request->input('cpu'),
            'swap' => (int) $request->input('swap'),
            'egg_id' => (int) $request->input('egg_id'),
            'hide' => (int) $request->input('hide', 0),
            'node_ids' => implode(',', $request->input('node_ids')),
            'duration_days' => !empty($filteredDays) ? json_encode($filteredDays) : null,
            'duration_prices' => !empty($filteredPrices) ? json_encode($filteredPrices) : null,
        ]);

        $this->alert->success('You\'ve successfully created the new game.')->flash();

        return redirect()->route('admin.shop.categories.games', $category[0]->id);
    }

    /**
     * @param Request $request
     * @param $categoryId
     * @param $gameId
     * @return \Illuminate\Http\RedirectResponse
     * @throws DisplayException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function move(Request $request, $categoryId, $gameId)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $categoryId)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $game = DB::table('games')->where('category_id', '=', $category[0]->id)->where('id', '=', (int) $gameId)->get();
        if (count($game) < 1) {
            throw new NotFoundHttpException('Game not found.');
        }

        $this->validate($request, [
            'category_id' => 'required|integer',
        ]);

        $newCategory = DB::table('game_category')->where('id', '=', (int) $request->input('category_id'))->get();
        if (count($newCategory) < 1) {
            throw new DisplayException('New category not found.');
        }

        $lastSort = DB::table('games')->where('category_id', '=', $newCategory[0]->id)->orderBy('sort', 'DESC')->get();

        DB::table('games')->where('id', '=', $game[0]->id)->update([
            'category_id' => $newCategory[0]->id,
            'sort' => count($lastSort) < 1 ? 1 : $lastSort[0]->sort + 1,
        ]);

        $this->alert->success('You\'ve successfully moved the game.')->flash();

        return redirect()->route('admin.shop.categories.games.edit', [$newCategory[0]->id, $game[0]->id]);
    }

    /**
     * @param Request $request
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     * @throws DisplayException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function delete(Request $request, $id)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $id)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $this->validate($request, [
            'id' => 'required|integer',
        ]);

        $game = DB::table('games')->where('id', '=', (int) $request->input('id'))->where('category_id', '=', $category[0]->id)->get();
        if (count($game) < 1) {
            throw new DisplayException('Game not found.');
        }

        $servers = DB::table('servers')->where('product_id', '=', $game[0]->id)->get();
        if (count($servers) > 0) {
            throw new DisplayException('You can\'t delete this game because there it has at least 1 server.');
        }

        DB::table('games')->where('id', '=', $game[0]->id)->where('category_id', '=', $category[0]->id)->delete();

        return response()->json(['success' => true]);
    }

    /**
     * @param Request $request
     * @param $id
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function createPlan(Request $request, $id)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $id)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        return view('admin.shop.games.createPlan', [
            'category' => $category[0],
            'nodes' => DB::table('nodes')->get(),
            'eggs' => DB::table('eggs')->get(),
            'currency' => $this->settingsRepository->get('settings::shop::currency', 'USD'),
        ]);
    }

    /**
     * @param Request $request
     * @param $id
     * @return \Illuminate\Http\RedirectResponse
     * @throws DisplayException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function storePlan(Request $request, $id)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $id)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $this->validate($request, [
            'name' => 'required|min:1|max:40',
            'image_url' => 'required|min:1',
            'short_url' => 'required|max:20',
            'price_per_memory' => 'required|numeric|min:0',
            'price_per_disk' => 'required|numeric|min:0',
            'price_per_cpu' => 'required|numeric|min:0',
            'price_per_database' => 'required|numeric|min:0',
            'price_per_backup' => 'required|numeric|min:0',
            'price_per_allocation' => 'required|numeric|min:0',
            'min_memory' => 'required|integer|min:0',
            'max_memory' => 'required|integer|min:0',
            'min_disk' => 'required|integer|min:0',
            'max_disk' => 'required|integer|min:0',
            'min_cpu' => 'required|integer|min:0',
            'max_cpu' => 'required|integer|min:0',
            'max_databases' => 'required|integer|min:0',
            'max_backups' => 'required|integer|min:0',
            'max_allocations' => 'required|integer|min:0',
            'base_days' => 'required|integer|min:1',
            'price_per_day' => 'required|numeric|min:0',
            'egg_id' => 'required|integer|min:1',
            'node_ids' => 'required|array',
            'hide' => 'sometimes|min:0|max:1',
        ]);

        $shortUrlExists = DB::table('custom_plans')->where('category_id', '=', $category[0]->id)->where('short_url', '=', trim($request->input('short_url')))->get();
        if (count($shortUrlExists) > 0) {
            throw new DisplayException('Short url exists.');
        }

        $egg = DB::table('eggs')->where('id', '=', (int) $request->input('egg_id'))->get();
        if (count($egg) < 1) {
            throw new DisplayException('Egg not found.');
        }

        foreach ($request->input('node_ids', []) as $node_id) {
            $node = DB::table('nodes')->where('id', '=', $node_id)->get();
            if (count($node) < 1) {
                throw new DisplayException('Node not found.');
            }
        }

        $lastSort = DB::table('custom_plans')->where('category_id', '=', $category[0]->id)->orderBy('sort', 'DESC')->get();

        DB::table('custom_plans')->insert([
            'name' => trim(strip_tags($request->input('name'))),
            'image_url' => trim($request->input('image_url')),
            'short_url' => trim($request->input('short_url')),
            'price_per_memory' => $request->input('price_per_memory'),
            'price_per_disk' => $request->input('price_per_disk'),
            'price_per_cpu' => $request->input('price_per_cpu'),
            'price_per_database' => $request->input('price_per_database'),
            'price_per_backup' => $request->input('price_per_backup'),
            'price_per_allocation' => $request->input('price_per_allocation'),
            'min_memory' => (int) $request->input('min_memory'),
            'max_memory' => (int) $request->input('max_memory'),
            'min_disk' => (int) $request->input('min_disk'),
            'max_disk' => (int) $request->input('max_disk'),
            'min_cpu' => (int) $request->input('min_cpu'),
            'max_cpu' => (int) $request->input('max_cpu'),
            'max_databases' => (int) $request->input('max_databases'),
            'max_backups' => (int) $request->input('max_backups'),
            'max_allocations' => (int) $request->input('max_allocations'),
            'base_days' => (int) $request->input('base_days'),
            'price_per_day' => $request->input('price_per_day'),
            'egg_id' => (int) $request->input('egg_id'),
            'node_ids' => implode(',', $request->input('node_ids')),
            'category_id' => $category[0]->id,
            'hide' => (int) $request->input('hide', 0),
            'sort' => count($lastSort) < 1 ? 1 : $lastSort[0]->sort + 1,
        ]);

        $this->alert->success('You\'ve successfully created the new custom plan.')->flash();

        return redirect()->route('admin.shop.categories.games', $category[0]->id);
    }

    /**
     * @param Request $request
     * @param $categoryId
     * @param $planId
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function editPlan(Request $request, $categoryId, $planId)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $categoryId)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $plan = DB::table('custom_plans')->where('category_id', '=', $category[0]->id)->where('id', '=', (int) $planId)->get();
        if (count($plan) < 1) {
            throw new NotFoundHttpException('Plan not found.');
        }

        return view('admin.shop.games.editPlan', [
            'category' => $category[0],
            'plan' => $plan[0],
            'nodes' => DB::table('nodes')->get(),
            'eggs' => DB::table('eggs')->get(),
            'currency' => $this->settingsRepository->get('settings::shop::currency', 'USD'),
            'categories' => DB::table('game_category')->where('id', '!=', $category[0]->id)->orderBy('sort', 'ASC')->get(),
        ]);
    }

    public function updatePlan(Request $request, $categoryId, $planId)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $categoryId)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $plan = DB::table('custom_plans')->where('category_id', '=', $category[0]->id)->where('id', '=', (int) $planId)->get();
        if (count($plan) < 1) {
            throw new NotFoundHttpException('Plan not found.');
        }

        $this->validate($request, [
            'name' => 'required|min:1|max:40',
            'image_url' => 'required|min:1',
            'short_url' => 'required|max:20',
            'price_per_memory' => 'required|numeric|min:0',
            'price_per_disk' => 'required|numeric|min:0',
            'price_per_cpu' => 'required|numeric|min:0',
            'price_per_database' => 'required|numeric|min:0',
            'price_per_backup' => 'required|numeric|min:0',
            'price_per_allocation' => 'required|numeric|min:0',
            'min_memory' => 'required|integer|min:0',
            'max_memory' => 'required|integer|min:0',
            'min_disk' => 'required|integer|min:0',
            'max_disk' => 'required|integer|min:0',
            'min_cpu' => 'required|integer|min:0',
            'max_cpu' => 'required|integer|min:0',
            'max_databases' => 'required|integer|min:0',
            'max_backups' => 'required|integer|min:0',
            'max_allocations' => 'required|integer|min:0',
            'base_days' => 'required|integer|min:1',
            'price_per_day' => 'required|numeric|min:0',
            'egg_id' => 'required|integer|min:1',
            'node_ids' => 'required|array',
            'hide' => 'sometimes|min:0|max:1',
        ]);

        $shortUrlExists = DB::table('custom_plans')->where('category_id', '=', $category[0]->id)->where('short_url', '=', trim($request->input('short_url')))->where('id', '!=', $plan[0]->id)->get();
        if (count($shortUrlExists) > 0) {
            throw new DisplayException('Short url exists.');
        }

        $egg = DB::table('eggs')->where('id', '=', (int) $request->input('egg_id'))->get();
        if (count($egg) < 1) {
            throw new DisplayException('Egg not found.');
        }

        foreach ($request->input('node_ids', []) as $node_id) {
            $node = DB::table('nodes')->where('id', '=', $node_id)->get();
            if (count($node) < 1) {
                throw new DisplayException('Node not found.');
            }
        }

        DB::table('custom_plans')->where('id', '=', $plan[0]->id)->update([
            'name' => trim(strip_tags($request->input('name'))),
            'image_url' => trim($request->input('image_url')),
            'short_url' => trim($request->input('short_url')),
            'price_per_memory' => $request->input('price_per_memory'),
            'price_per_disk' => $request->input('price_per_disk'),
            'price_per_cpu' => $request->input('price_per_cpu'),
            'price_per_database' => $request->input('price_per_database'),
            'price_per_backup' => $request->input('price_per_backup'),
            'price_per_allocation' => $request->input('price_per_allocation'),
            'min_memory' => (int) $request->input('min_memory'),
            'max_memory' => (int) $request->input('max_memory'),
            'min_disk' => (int) $request->input('min_disk'),
            'max_disk' => (int) $request->input('max_disk'),
            'min_cpu' => (int) $request->input('min_cpu'),
            'max_cpu' => (int) $request->input('max_cpu'),
            'max_databases' => (int) $request->input('max_databases'),
            'max_backups' => (int) $request->input('max_backups'),
            'max_allocations' => (int) $request->input('max_allocations'),
            'base_days' => (int) $request->input('base_days'),
            'price_per_day' => $request->input('price_per_day'),
            'egg_id' => (int) $request->input('egg_id'),
            'hide' => (int) $request->input('hide', 0),
            'node_ids' => implode(',', $request->input('node_ids')),
        ]);

        $this->alert->success('You\'ve successfully updated the custom plan.')->flash();

        return redirect()->route('admin.shop.categories.games', $category[0]->id);
    }

    /**
     * @param Request $request
     * @param $categoryId
     * @param $planId
     * @return \Illuminate\Http\RedirectResponse
     * @throws DisplayException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function movePlan(Request $request, $categoryId, $planId)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $categoryId)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $plan = DB::table('custom_plans')->where('category_id', '=', $category[0]->id)->where('id', '=', (int) $planId)->get();
        if (count($plan) < 1) {
            throw new NotFoundHttpException('Plan not found.');
        }

        $this->validate($request, [
            'category_id' => 'required|integer',
        ]);

        $newCategory = DB::table('game_category')->where('id', '=', (int) $request->input('category_id'))->get();
        if (count($newCategory) < 1) {
            throw new DisplayException('New category not found.');
        }

        $lastSort = DB::table('custom_plans')->where('category_id', '=', $newCategory[0]->id)->orderBy('sort', 'DESC')->get();

        DB::table('custom_plans')->where('id', '=', $plan[0]->id)->update([
            'category_id' => $newCategory[0]->id,
            'sort' => count($lastSort) < 1 ? 1 : $lastSort[0]->sort + 1,
        ]);

        $this->alert->success('You\'ve successfully moved the plan.')->flash();

        return redirect()->route('admin.shop.categories.plans.edit', [$newCategory[0]->id, $plan[0]->id]);
    }

    /**
     * @param Request $request
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     * @throws DisplayException
     * @throws \Illuminate\Validation\ValidationException
     */
    public function deletePlan(Request $request, $id)
    {
        $category = DB::table('game_category')->where('id', '=', (int) $id)->get();
        if (count($category) < 1) {
            throw new NotFoundHttpException('Category not found.');
        }

        $this->validate($request, [
            'id' => 'required|integer',
        ]);

        $plan = DB::table('custom_plans')->where('id', '=', (int) $request->input('id'))->where('category_id', '=', $category[0]->id)->get();
        if (count($plan) < 1) {
            throw new DisplayException('Plan not found.');
        }

        $servers = DB::table('servers')->where('product_id', '=', $plan[0]->id)->where('product_type', '=', 'plan')->get();
        if (count($servers) > 0) {
            throw new DisplayException('You can\'t delete this plan because there it has at least 1 server.');
        }

        DB::table('custom_plans')->where('id', '=', $plan[0]->id)->where('category_id', '=', $category[0]->id)->delete();

        return response()->json(['success' => true]);
    }
}
