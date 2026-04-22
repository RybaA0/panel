# GPanel AI - Architecture & Implementation Plan

## 📋 Overview

GPanel AI to inteligentny asystent konsoli serwerów, zintegrowany z panelem Pterodactyl jako funkcja GZTEAM. Wykorzystuje Google Gemini API do analizy logów konsoli i pomocy użytkownikom w rozwiązywaniu problemów.

---

## 🏗️ Architecture Diagram

```
┌─────────────────────────────────────────────────────────────┐
│                    GZTEAM Admin Settings                     │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ Tab: GPanel AI                                        │  │
│  │  • Enable/Disable                                     │  │
│  │  • Gemini API Key                                     │  │
│  │  • Character Limit (default: 10000)                  │  │
│  │  • Response Language (PL/EN/etc.)                    │  │
│  │  • [Test Connection] button                          │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              │ Admin configures
                              ▼
┌─────────────────────────────────────────────────────────────┐
│              Backend: Laravel Configuration                  │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ config/pterodactyl.php                                │  │
│  │  'gpanel_ai' => [                                     │  │
│  │      'enabled' => env('GPANEL_AI_ENABLED', false),    │  │
│  │      'api_key' => env('GEMINI_API_KEY', ''),         │  │
│  │      'limit' => env('GPANEL_AI_LIMIT', 10000),       │  │
│  │      'language' => env('GPANEL_AI_LANGUAGE', 'en'),  │  │
│  │  ]                                                     │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              │ Settings stored in DB
                              ▼
┌─────────────────────────────────────────────────────────────┐
│                 Frontend: User Interface                     │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ Server Console Page                                   │  │
│  │  ┌─────────────────────────────────────────────────┐  │  │
│  │  │ Console Output (Terminal)                       │  │  │
│  │  │  [Server started]                               │  │  │
│  │  │  [Loading plugins...]                           │  │  │
│  │  │  [ERROR] Cannot find file...                    │  │  │
│  │  │                                                  │  │  │
│  │  │            [🤖 GPanel AI] button ─────────┐    │  │  │
│  │  └─────────────────────────────────────────────────┘  │  │
│  └───────────────────────────────────────────────────────┘  │
│                                                              │
│  User clicks [GPanel AI] ─────────────────┐                 │
│                                            │                 │
│  ┌─────────────────────────────────────────▼──────────────┐ │
│  │ GPanelAIDialog Modal                                   │ │
│  │  ┌──────────────────────────────────────────────────┐  │ │
│  │  │ 🤖 GPanel AI Assistant                          │  │ │
│  │  │                                                  │  │ │
│  │  │ Select console logs to analyze (max 10000 chars)│  │ │
│  │  │                                                  │  │ │
│  │  │ ☑ [Server started]                              │  │ │
│  │  │ ☑ [Loading plugins...]                          │  │ │
│  │  │ ☑ [ERROR] Cannot find file...                   │  │ │
│  │  │                                                  │  │ │
│  │  │ [Select Last 10000]  [Close]  [Analyze]         │  │ │
│  │  └──────────────────────────────────────────────────┘  │ │
│  └─────────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────────┘
                              │
                              │ User submits logs
                              ▼
┌─────────────────────────────────────────────────────────────┐
│           API Request: POST /api/client/servers/            │
│                    {server}/gpanel-ai                        │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ Request Body:                                         │  │
│  │  {                                                    │  │
│  │    "data": "selected console logs..."                │  │
│  │  }                                                    │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              │ Validated by GPanelAIRequest
                              ▼
┌─────────────────────────────────────────────────────────────┐
│         Backend: GPanelAIController                         │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ 1. Check if AI is enabled                            │  │
│  │ 2. Validate character limit                          │  │
│  │ 3. Prepare request to Gemini API                     │  │
│  │ 4. Send HTTP request with system instruction         │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              │ API call
                              ▼
┌─────────────────────────────────────────────────────────────┐
│              Google Gemini API                               │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ Model: gemini-1.5-flash                               │  │
│  │ System Instruction:                                   │  │
│  │  "You are GPanel AI, a game server console          │  │
│  │   assistant. Analyze logs and provide help."         │  │
│  │                                                       │  │
│  │ User Input: Console logs                             │  │
│  │                                                       │  │
│  │ Response: AI analysis and suggestions                │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
                              │
                              │ Response with markdown
                              ▼
┌─────────────────────────────────────────────────────────────┐
│         Frontend: Display AI Response                        │
│  ┌───────────────────────────────────────────────────────┐  │
│  │ GPanelAIDialog Modal                                  │  │
│  │  ┌──────────────────────────────────────────────────┐  │  │
│  │  │ 🤖 GPanel AI Response                           │  │  │
│  │  │                                                  │  │  │
│  │  │ # Error Analysis                                │  │  │
│  │  │                                                  │  │  │
│  │  │ The error indicates a missing file. This        │  │  │
│  │  │ typically happens when:                         │  │  │
│  │  │                                                  │  │  │
│  │  │ 1. Plugin file was deleted                      │  │  │
│  │  │ 2. Server files are corrupted                   │  │  │
│  │  │                                                  │  │  │
│  │  │ **Solution:**                                    │  │  │
│  │  │ - Re-upload the missing file                    │  │  │
│  │  │ - Or reinstall the server                       │  │  │
│  │  │                                                  │  │  │
│  │  │ [Ask Again]  [Close]                            │  │  │
│  │  └──────────────────────────────────────────────────┘  │  │
│  └───────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
```

---

## 📁 File Structure

```
pterodactyl/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   └── GzteamController.php (updated)
│   │   │   └── Api/Client/Servers/
│   │   │       └── GPanelAIController.php (NEW)
│   │   └── Requests/
│   │       └── Api/Client/Servers/
│   │           └── GPanelAIRequest.php (NEW)
│   └── Services/
│       └── GPanelAI/
│           └── GPanelAIService.php (NEW - optional)
│
├── config/
│   └── pterodactyl.php (updated)
│
├── resources/
│   ├── views/
│   │   └── admin/
│   │       └── gzteam/
│   │           └── index.blade.php (updated)
│   ├── scripts/
│   │   ├── api/
│   │   │   └── server/
│   │   │       └── useGPanelAI.ts (NEW)
│   │   └── components/
│   │       └── server/
│   │           └── console/
│   │               ├── Console.tsx (updated)
│   │               └── GPanelAIDialog.tsx (NEW)
│   └── lang/
│       ├── en/
│       │   └── gpanel_ai.php (NEW)
│       └── pl/
│           └── gpanel_ai.php (NEW)
│
├── routes/
│   └── api-client.php (updated)
│
└── docs/
    ├── GPANEL_AI_ARCHITECTURE.md (this file)
    ├── GPANEL_AI_INSTALLATION.md (NEW)
    └── GPANEL_AI_USER_GUIDE.md (NEW)
```

---

## 🔧 Implementation Steps

### Phase 1: Backend Configuration (Laravel)

1. **Update config/pterodactyl.php**
   - Add `gpanel_ai` configuration section
   - Include settings for: enabled, api_key, limit, language

2. **Update GzteamController.php**
   - Add new tab "GPanel AI" in GZTEAM settings
   - Add methods: `updateGPanelAI()`, `testGPanelAI()`
   - Store settings in database via SettingsRepository

3. **Create GPanelAIController.php**
   - Handle POST requests to analyze console logs
   - Validate character limit
   - Call Gemini API with proper system instruction
   - Return formatted response

4. **Create GPanelAIRequest.php**
   - Validate incoming data
   - Ensure character limit is respected
   - Check if feature is enabled

5. **Update routes/api-client.php**
   - Add route: `POST /servers/{server}/gpanel-ai`

---

### Phase 2: Admin Interface (Blade)

1. **Update resources/views/admin/gzteam/index.blade.php**
   - Add new tab "GPanel AI"
   - Form fields:
     - Enable/Disable toggle
     - API Key input (password field)
     - Character Limit input (number)
     - Language selector (dropdown)
   - Test Connection button
   - Save button

2. **Add JavaScript handlers**
   - Toggle visibility of AI config
   - Test connection AJAX call
   - Form validation

---

### Phase 3: Frontend Components (React/TypeScript)

1. **Create useGPanelAI.ts API hook**
   - Function: `sendToGPanelAI(uuid, data)`
   - Handle HTTP requests
   - Error handling

2. **Create GPanelAIDialog.tsx**
   - Modal component
   - Console log selection (checkboxes)
   - Character counter
   - Submit button
   - Display AI response with markdown

3. **Update Console.tsx**
   - Track console history in useRef
   - Add "GPanel AI" button
   - Pass history to GPanelAIDialog

4. **Update app/Http/ViewComposers/AssetComposer.php**
   - Add gpanel_ai config to frontend settings
   - Include: enabled, limit

5. **Update resources/scripts/state/settings.ts**
   - Add TypeScript interface for gpanel_ai settings

---

### Phase 4: Translations (i18n)

1. **Create resources/lang/en/gpanel_ai.php**
   - English translations for all UI strings

2. **Create resources/lang/pl/gpanel_ai.php**
   - Polish translations for all UI strings

---

### Phase 5: Dependencies & Build

1. **Install markdown-to-jsx**
   ```bash
   yarn add markdown-to-jsx
   ```

2. **Build frontend**
   ```bash
   yarn run build:production
   ```

3. **Clear Laravel cache**
   ```bash
   php artisan config:clear
   php artisan cache:clear
   php artisan route:clear
   php artisan view:clear
   ```

---

## 🔐 Security Considerations

### 1. API Key Storage
- Store Gemini API key encrypted in database
- Never expose in frontend JavaScript
- Use Laravel's `encrypt()` / `decrypt()` helpers

### 2. Rate Limiting
- Implement rate limiting on GPanelAI endpoint
- Prevent abuse by limiting requests per user/IP
- Consider implementing cooldown between requests

### 3. Input Validation
- Strict character limit enforcement
- Sanitize console log input
- Validate that feature is enabled before processing

### 4. Permission Checks
- Verify user has access to the server
- Check server ownership/subuser permissions
- Ensure feature is enabled globally

---

## 💡 Features

### For Administrators:
- ✅ Enable/Disable GPanel AI globally
- ✅ Configure Gemini API key
- ✅ Set character limit for requests
- ✅ Choose response language
- ✅ Test connection to verify API key
- ✅ View usage statistics (future)

### For Users:
- ✅ Analyze console logs with AI
- ✅ Select specific log lines to analyze
- ✅ Get AI-powered suggestions and solutions
- ✅ Markdown-formatted responses
- ✅ Multi-language support

---

## 🎨 UI/UX Design

### Button Placement
```
┌─────────────────────────────────────────────┐
│ Console                                     │
│ ┌─────────────────────────────────────────┐ │
│ │ $ Server started                        │ │
│ │ $ Loading world...                      │ │
│ │                                         │ │
│ │                          [🤖 GPanel AI] │ │
│ └─────────────────────────────────────────┘ │
│ > _                                         │
└─────────────────────────────────────────────┘
```

### Modal Design
```
┌───────────────────────────────────────────────┐
│ 🤖 GPanel AI Assistant                  [✕]  │
├───────────────────────────────────────────────┤
│                                               │
│ Our AI can help you understand and resolve   │
│ server issues. Select logs to analyze.       │
│                                               │
│ ┌───────────────────────────────────────────┐ │
│ │ ☑ [Server started]                        │ │
│ │ ☐ [Loading world...]                      │ │
│ │ ☑ [ERROR] Cannot find plugin.jar          │ │
│ │ ☑ [WARN] Low memory detected              │ │
│ └───────────────────────────────────────────┘ │
│                                               │
│ Selected: 1,234 / 10,000 characters           │
│                                               │
│ [Select Last 10000]    [Close]    [Analyze]   │
└───────────────────────────────────────────────┘
```

### Response Display
```
┌───────────────────────────────────────────────┐
│ 🤖 GPanel AI Response                   [✕]  │
├───────────────────────────────────────────────┤
│                                               │
│ # Issue Identified                            │
│                                               │
│ Your server is experiencing a missing plugin  │
│ file error. This commonly occurs when:        │
│                                               │
│ 1. The plugin was removed or deleted          │
│ 2. Server files are corrupted                 │
│ 3. Incorrect file permissions                 │
│                                               │
│ ## Recommended Solutions:                     │
│                                               │
│ - Re-upload the missing plugin.jar file       │
│ - Verify file permissions (chmod 755)         │
│ - Consider reinstalling the server            │
│                                               │
│ [Ask Again]                      [Close]      │
└───────────────────────────────────────────────┘
```

---

## 🔄 Data Flow

1. **Admin Configuration**
   ```
   Admin Panel → GZTEAM Settings → GPanel AI Tab
   → Enter API Key → Test Connection → Save
   → Settings stored in database (encrypted)
   ```

2. **User Request Flow**
   ```
   User opens Console → Sees errors in logs
   → Clicks [GPanel AI] → Modal opens
   → Selects relevant log lines → Clicks Analyze
   → Frontend sends POST to /api/client/servers/{uuid}/gpanel-ai
   → Backend validates request & checks settings
   → Backend calls Gemini API with logs
   → Gemini responds with analysis
   → Backend returns response to frontend
   → Frontend displays markdown-formatted response
   → User reads suggestions and applies fixes
   ```

3. **Test Connection Flow**
   ```
   Admin clicks Test → JavaScript sends AJAX POST
   → Backend temporarily stores test config
   → Backend sends test message to Gemini
   → Gemini responds → Backend validates response
   → Backend restores original config
   → Success/Error message displayed to admin
   ```

---

## 📊 Database Schema

### Settings Storage (via SettingsRepository)

```
settings table:
┌──────────────────────────────────────────┬─────────────────┐
│ key                                      │ value           │
├──────────────────────────────────────────┼─────────────────┤
│ settings::gzteam:gpanel_ai:enabled       │ 1               │
│ settings::gzteam:gpanel_ai:api_key       │ encrypted_key   │
│ settings::gzteam:gpanel_ai:limit         │ 10000           │
│ settings::gzteam:gpanel_ai:language      │ English         │
└──────────────────────────────────────────┴─────────────────┘
```

---

## 🧪 Testing Strategy

### Unit Tests
- GPanelAIController request validation
- Character limit enforcement
- API key encryption/decryption
- Error handling

### Integration Tests
- End-to-end API flow
- Gemini API mock responses
- Permission checks
- Rate limiting

### Manual Testing
1. Enable feature in GZTEAM settings
2. Test connection with valid/invalid API key
3. Analyze various console log scenarios
4. Test character limit enforcement
5. Verify markdown rendering
6. Test different languages
7. Test with disabled feature

---

## 🚀 Deployment Checklist

- [ ] Backend files created and tested
- [ ] Frontend components implemented
- [ ] Translations added (EN/PL)
- [ ] Dependencies installed (markdown-to-jsx)
- [ ] Database migrations run (if any)
- [ ] Config files updated
- [ ] Routes registered
- [ ] Frontend built (yarn build)
- [ ] Cache cleared (artisan commands)
- [ ] Admin settings tested
- [ ] User flow tested
- [ ] Documentation written
- [ ] Security review completed

---

## 📖 API Reference

### Endpoint: POST /api/client/servers/{server}/gpanel-ai

**Request:**
```json
{
  "data": "Console log text to analyze..."
}
```

**Response (Success):**
```json
{
  "response": "# Analysis\n\nYour issue is..."
}
```

**Response (Error):**
```json
{
  "error": "Character limit exceeded",
  "max_characters": 10000
}
```

---

## 🎯 Success Criteria

### Must Have:
- ✅ Feature can be enabled/disabled by admin
- ✅ API key stored securely (encrypted)
- ✅ Character limit enforced
- ✅ Markdown responses displayed correctly
- ✅ Multi-language support (PL/EN minimum)
- ✅ Test connection functionality
- ✅ Error handling for API failures

### Nice to Have:
- ⭐ Usage statistics dashboard
- ⭐ Rate limiting per user
- ⭐ Custom system instructions
- ⭐ AI response caching
- ⭐ Conversation history
- ⭐ Export AI responses

---

## 📚 Related Documentation

- [Gemini API Documentation](https://ai.google.dev/docs)
- [GZTEAM Settings Guide](./GZTEAM_DISCORD_SUMMARY.md)
- [Language System](./LANGUAGE_SYSTEM.md)
- [Server Log System](./SERVER_LOG_README.md)

---

## 🤝 Credits

Based on "AI Console Assistant" by UndercoverNL  
Rebranded and integrated as **GPanel AI** for GZTEAM  
Implementation by: Roo AI Assistant  
Date: 2026-04-05