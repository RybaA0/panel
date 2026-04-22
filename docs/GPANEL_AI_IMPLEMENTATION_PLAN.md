# GPanel AI - Detailed Implementation Plan

## 📋 Quick Summary

Integracja AI Console Assistant jako **GPanel AI** w GZTEAM Settings z pełną kontrolą admin (enable/disable).

---

## ✅ Implementation Checklist

### Backend (Laravel/PHP)

- [ ] **1. config/pterodactyl.php** - Dodać konfigurację gpanel_ai
- [ ] **2. app/Http/Controllers/Api/Client/Servers/GPanelAIController.php** - Nowy controller
- [ ] **3. app/Http/Requests/Api/Client/Servers/GPanelAIRequest.php** - Walidacja requestów
- [ ] **4. app/Http/Controllers/Admin/GzteamController.php** - Dodać metody: index, updateGPanelAI, testGPanelAI
- [ ] **5. resources/views/admin/gzteam/index.blade.php** - Dodać zakładkę GPanel AI
- [ ] **6. routes/api-client.php** - Dodać endpoint /gpanel-ai
- [ ] **7. app/Http/ViewComposers/AssetComposer.php** - Eksport ustawień do frontend

### Frontend (React/TypeScript)

- [ ] **8. resources/scripts/api/server/gpanelAI.ts** - API hook
- [ ] **9. resources/scripts/components/server/console/GPanelAIDialog.tsx** - Modal component
- [ ] **10. resources/scripts/components/server/console/Console.tsx** - Integracja przycisku
- [ ] **11. resources/scripts/state/settings.ts** - TypeScript interface

### Translations (i18n)

- [ ] **12. resources/lang/en/gpanel_ai.php** - Angielskie tłumaczenia
- [ ] **13. resources/lang/pl/gpanel_ai.php** - Polskie tłumaczenia

### Dependencies & Build

- [ ] **14. package.json** - Zainstalować markdown-to-jsx
- [ ] **15. Build frontend** - yarn build:production
- [ ] **16. Clear cache** - php artisan cache:clear, etc.

### Documentation

- [ ] **17. docs/GPANEL_AI_INSTALLATION.md** - Instrukcja instalacji
- [ ] **18. docs/GPANEL_AI_USER_GUIDE.md** - Poradnik użytkownika

---

## 📝 Detailed Implementation Steps

### Step 1: Backend Configuration

#### File: `config/pterodactyl.php`

**Location to add:** After the `guzzle` section

```php
/*
|--------------------------------------------------------------------------
| GPanel AI Assistant
|--------------------------------------------------------------------------
|
| Configuration for the AI-powered console assistant. This feature uses
| Google Gemini API to analyze server console logs and provide helpful
| suggestions to users.
*/

'gpanel_ai' => [
    'enabled' => env('GPANEL_AI_ENABLED', false),
    'api_key' => env('GEMINI_API_KEY', ''),
    'limit' => env('GPANEL_AI_LIMIT', 10000),
    'language' => env('GPANEL_AI_LANGUAGE', 'English'),
],
```

---

### Step 2: Create GPanelAIController

#### File: `app/Http/Controllers/Api/Client/Servers/GPanelAIController.php`

```php
<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;
use Pterodactyl\Http\Requests\Api\Client\Servers\GPanelAIRequest;
use Pterodactyl\Contracts\Repository\SettingsRepositoryInterface;

class GPanelAIController extends ClientApiController
{
    public function __construct(
        private SettingsRepositoryInterface $settings
    ) {
    }

    /**
     * Analyze console logs using GPanel AI (Gemini API).
     */
    public function analyze(GPanelAIRequest $request): array
    {
        // Check if feature is enabled
        $enabled = $this->settings->get('settings::gzteam:gpanel_ai:enabled', false);
        if (!$enabled) {
            throw new DisplayException('GPanel AI is currently disabled.');
        }

        // Get configuration
        $apiKey = $this->settings->get('settings::gzteam:gpanel_ai:api_key', '');
        $limit = (int) $this->settings->get('settings::gzteam:gpanel_ai:limit', 10000);
        $language = $this->settings->get('settings::gzteam:gpanel_ai:language', 'English');

        // Decrypt API key
        if (empty($apiKey)) {
            throw new DisplayException('GPanel AI is not configured. Please contact an administrator.');
        }

        try {
            $apiKey = decrypt($apiKey);
        } catch (\Exception $e) {
            throw new DisplayException('GPanel AI configuration error. Please contact an administrator.');
        }

        // Validate character limit
        if (strlen($request->input('data')) > $limit) {
            throw new DisplayException('You exceeded the character limit of ' . $limit . ' characters.');
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->timeout(30)->post(
                'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $apiKey,
                [
                    'contents' => [
                        [
                            'parts' => [
                                [
                                    'text' => $request->input('data'),
                                ],
                            ],
                        ],
                    ],
                    'system_instruction' => [
                        'parts' => [
                            [
                                'text' => "You are GPanel AI, an intelligent game server console assistant. Analyze the provided console logs and help users understand and resolve issues. Respond in {$language} language. Be concise, helpful, and provide actionable solutions.",
                            ],
                        ],
                    ],
                ]
            );

            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                    $output = $data['candidates'][0]['content']['parts'][0]['text'];
                    return ['response' => $output];
                } else {
                    Log::warning('GPanel AI: unexpected API response structure', ['response' => $data]);
                    throw new DisplayException('Unexpected response from AI. Please try again later.');
                }
            } elseif ($response->clientError()) {
                $errorBody = $response->json();

                if ($response->status() === 429) {
                    Log::warning('GPanel AI: API quota exceeded', ['status' => 429, 'body' => $errorBody]);
                    throw new DisplayException('AI usage limit reached. Please wait a moment and try again.');
                }

                Log::error('GPanel AI: client error', ['status' => $response->status(), 'body' => $response->body()]);
                throw new DisplayException('Error communicating with AI. Please contact an administrator.');
            } elseif ($response->serverError()) {
                Log::error('GPanel AI: server error', ['status' => $response->status(), 'body' => $response->body()]);
                throw new DisplayException('AI service is temporarily unavailable. Please try again later.');
            } else {
                Log::error('GPanel AI: unknown error', ['status' => $response->status(), 'body' => $response->body()]);
                throw new DisplayException('An unexpected error occurred. Please contact an administrator.');
            }
        } catch (DisplayException $e) {
            throw $e;
        } catch (\Exception $e) {
            Log::critical('GPanel AI: exception', ['message' => $e->getMessage()]);
            throw new DisplayException('AI service is currently unavailable. Please try again later.');
        }
    }
}
```

---

### Step 3: Create GPanelAIRequest

#### File: `app/Http/Requests/Api/Client/Servers/GPanelAIRequest.php`

```php
<?php

namespace Pterodactyl\Http\Requests\Api\Client\Servers;

use Pterodactyl\Http\Requests\Api\Client\ClientApiRequest;

class GPanelAIRequest extends ClientApiRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data' => 'required|string|min:1',
        ];
    }
}
```

---

### Step 4: Update GzteamController

#### File: `app/Http/Controllers/Admin/GzteamController.php`

**Add to index() method - update return view:**

```php
$gpanelAIEnabled = $this->settings->get('settings::gzteam:gpanel_ai:enabled', false);
$gpanelAIApiKey = $this->settings->get('settings::gzteam:gpanel_ai:api_key', '');
$gpanelAILimit = $this->settings->get('settings::gzteam:gpanel_ai:limit', 10000);
$gpanelAILanguage = $this->settings->get('settings::gzteam:gpanel_ai:language', 'English');

// Decrypt API key if exists
if (!empty($gpanelAIApiKey)) {
    try {
        $gpanelAIApiKey = decrypt($gpanelAIApiKey);
    } catch (\Exception $e) {
        $gpanelAIApiKey = '';
    }
}

return view('admin.gzteam.index', [
    // ... existing variables ...
    'gpanel_ai_enabled' => $gpanelAIEnabled === '1' || $gpanelAIEnabled === 1 || $gpanelAIEnabled === true,
    'gpanel_ai_api_key' => $gpanelAIApiKey,
    'gpanel_ai_limit' => $gpanelAILimit,
    'gpanel_ai_language' => $gpanelAILanguage,
]);
```

**Add new method:**

```php
/**
 * Update GPanel AI settings.
 */
public function updateGPanelAI(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'gpanel_ai_enabled' => 'required|boolean',
        'api_key' => 'nullable|string|min:30',
        'limit' => 'required|integer|min:1000|max:100000',
        'language' => 'required|string',
    ]);

    // Validate API key if enabled
    if ($validated['gpanel_ai_enabled'] && empty($validated['api_key'])) {
        $this->alert->danger('API key is required when GPanel AI is enabled.')->flash();
        return redirect()->route('admin.gzteam.index');
    }

    // Save settings
    $this->settings->set('settings::gzteam:gpanel_ai:enabled', $validated['gpanel_ai_enabled']);
    $this->settings->set('settings::gzteam:gpanel_ai:limit', $validated['limit']);
    $this->settings->set('settings::gzteam:gpanel_ai:language', $validated['language']);

    // Encrypt and save API key if provided
    if (!empty($validated['api_key'])) {
        $this->settings->set('settings::gzteam:gpanel_ai:api_key', encrypt($validated['api_key']));
    }

    $this->kernel->call('queue:restart');
    $this->alert->success('GPanel AI settings saved successfully.')->flash();

    return redirect()->route('admin.gzteam.index');
}

/**
 * Test GPanel AI connection.
 */
public function testGPanelAI(Request $request): JsonResponse
{
    $validated = $request->validate([
        'api_key' => 'required|string',
    ]);

    try {
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->timeout(10)->post(
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $validated['api_key'],
            [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => 'Say "Hello from GPanel AI!" if you can read this.'],
                        ],
                    ],
                ],
            ]
        );

        if ($response->successful()) {
            return response()->json([
                'success' => true,
                'message' => 'Connection successful! GPanel AI is working.',
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'API key is invalid or quota exceeded.',
            ]);
        }
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Connection failed: ' . $e->getMessage(),
        ]);
    }
}
```

---

### Step 5: Update Blade View

#### File: `resources/views/admin/gzteam/index.blade.php`

**Add new tab in navigation (line 22):**

```blade
<li><a href="#tab_gpanel_ai" data-toggle="tab">GPanel AI</a></li>
```

**Add new tab content (after Language tab, before closing </div> of tab-content):**

```blade
<!-- GPanel AI Tab -->
<div class="tab-pane" id="tab_gpanel_ai">
    <div class="box box-default">
        <div class="box-header with-border">
            <h3 class="box-title">GPanel AI Settings</h3>
        </div>
        <form action="{{ route('admin.gzteam.update.gpanel-ai') }}" method="POST">
            <div class="box-body">
                <div class="row">
                    <div class="col-md-12">
                        <div class="form-group">
                            <label class="control-label">GPanel AI Status</label>
                            <div>
                                <div class="btn-group" data-toggle="buttons">
                                    @php
                                        $aiEnabled = old('gpanel_ai_enabled', $gpanel_ai_enabled ?? false);
                                    @endphp
                                    <label class="btn btn-primary @if(!$aiEnabled) active @endif">
                                        <input type="radio" name="gpanel_ai_enabled" autocomplete="off" value="0" @if(!$aiEnabled) checked @endif> Disabled
                                    </label>
                                    <label class="btn btn-primary @if($aiEnabled) active @endif">
                                        <input type="radio" name="gpanel_ai_enabled" autocomplete="off" value="1" @if($aiEnabled) checked @endif> Enabled
                                    </label>
                                </div>
                                <p class="text-muted"><small>Enable or disable GPanel AI assistant for all users.</small></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row" id="gpanel-ai-config" style="@if(!$aiEnabled) display: none; @endif">
                    <div class="col-md-12">
                        <hr>
                        <h4>AI Configuration</h4>
                        
                        <div class="form-group">
                            <label class="control-label">Gemini API Key</label>
                            <input type="password" class="form-control" name="api_key" value="{{ old('api_key', $gpanel_ai_api_key ?? '') }}" placeholder="Enter your Gemini API key">
                            <p class="text-muted">
                                <small>
                                    Get your free API key at: <a href="https://aistudio.google.com/app/apikey" target="_blank">https://aistudio.google.com/app/apikey</a><br>
                                    Gemini offers a free tier with limited requests per minute/day.
                                </small>
                            </p>
                        </div>

                        <div class="form-group">
                            <label class="control-label">Character Limit</label>
                            <input type="number" class="form-control" name="limit" value="{{ old('limit', $gpanel_ai_limit ?? 10000) }}" min="1000" max="100000">
                            <p class="text-muted"><small>Maximum number of console log characters users can send to AI (1,000 - 100,000).</small></p>
                        </div>

                        <div class="form-group">
                            <label class="control-label">Response Language</label>
                            <select class="form-control" name="language">
                                @php
                                    $selectedLang = old('language', $gpanel_ai_language ?? 'English');
                                    $languages = [
                                        'English', 'Polish', 'German', 'French', 'Spanish', 'Italian',
                                        'Portuguese', 'Russian', 'Chinese', 'Japanese', 'Korean'
                                    ];
                                @endphp
                                @foreach($languages as $lang)
                                    <option value="{{ $lang }}" {{ $selectedLang === $lang ? 'selected' : '' }}>{{ $lang }}</option>
                                @endforeach
                            </select>
                            <p class="text-muted"><small>Language for AI responses.</small></p>
                        </div>

                        <div class="form-group">
                            <button type="button" class="btn btn-info" id="test-gpanel-ai">
                                <i class="fa fa-flask"></i> Test Connection
                            </button>
                            <span id="gpanel-ai-test-result" style="margin-left: 15px;"></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="box-footer">
                {!! csrf_field() !!}
                <button type="submit" class="btn btn-sm btn-primary pull-right">Save GPanel AI Settings</button>
            </div>
        </form>
    </div>
</div>
```

**Add JavaScript (in footer-scripts section):**

```javascript
// Toggle GPanel AI configuration visibility
$('input[name="gpanel_ai_enabled"]').change(function() {
    if ($(this).val() === '1') {
        $('#gpanel-ai-config').slideDown();
    } else {
        $('#gpanel-ai-config').slideUp();
    }
});

// Test GPanel AI connection
$('#test-gpanel-ai').click(function() {
    const btn = $(this);
    const resultSpan = $('#gpanel-ai-test-result');
    const apiKey = $('input[name="api_key"]').val();
    
    if (!apiKey) {
        resultSpan.html('<span class="text-danger"><i class="fa fa-times"></i> Please enter an API key first.</span>');
        return;
    }
    
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Testing...');
    resultSpan.html('');

    $.ajax({
        url: '{{ route('admin.gzteam.test.gpanel-ai') }}',
        type: 'POST',
        data: {
            api_key: apiKey,
            _token: '{{ csrf_token() }}'
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                resultSpan.html('<span class="text-success"><i class="fa fa-check"></i> ' + response.message + '</span>');
            } else {
                resultSpan.html('<span class="text-danger"><i class="fa fa-times"></i> ' + response.message + '</span>');
            }
        },
        error: function(xhr) {
            let errorMsg = 'Connection test failed.';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errorMsg = xhr.responseJSON.message;
            }
            resultSpan.html('<span class="text-danger"><i class="fa fa-times"></i> ' + errorMsg + '</span>');
        },
        complete: function() {
            btn.prop('disabled', false).html('<i class="fa fa-flask"></i> Test Connection');
        }
    });
});
```

---

### Step 6: Update Routes

#### File: `routes/admin.php`

**Add after other gzteam routes:**

```php
Route::post('/gzteam/gpanel-ai', [Admin\GzteamController::class, 'updateGPanelAI'])->name('admin.gzteam.update.gpanel-ai');
Route::post('/gzteam/test-gpanel-ai', [Admin\GzteamController::class, 'testGPanelAI'])->name('admin.gzteam.test.gpanel-ai');
```

#### File: `routes/api-client.php`

**Add in server routes group:**

```php
Route::post('/gpanel-ai', [Client\Servers\GPanelAIController::class, 'analyze']);
```

---

### Step 7: Frontend Files

All frontend implementation details are in the architecture document.

---

## 🚀 Quick Start Commands

```bash
# 1. Install dependencies
cd /var/www/pterodactyl
yarn add markdown-to-jsx

# 2. Build frontend
yarn run build:production

# 3. Clear Laravel cache
php artisan config:clear
php artisan cache:clear
php artisan route:clear
php artisan view:clear

# 4. Set permissions
chown -R www-data:www-data *
```

---

## ✅ Testing Checklist

- [ ] Admin can enable/disable GPanel AI
- [ ] Admin can set API key
- [ ] Test connection button works
- [ ] Users see GPanel AI button when enabled
- [ ] Users can select console logs
- [ ] AI responses display correctly (markdown)
- [ ] Feature disabled when admin turns it off
- [ ] Character limit enforced
- [ ] Error handling works properly

---

**Ready for Code mode implementation!** 🚀