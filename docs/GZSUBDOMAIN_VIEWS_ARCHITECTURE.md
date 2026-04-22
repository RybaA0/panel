# GZ Subdomain - Architektura Widoków Blade

## Przegląd

System GZ Subdomain będzie posiadał interfejs administracyjny oparty na zakładkach (tabs), podobnie jak w `admin/gzteam/index.blade.php`. Główny widok będzie zawierał 3 zakładki:
1. **Settings** - Globalne ustawienia systemu subdomen
2. **Domains** - Zarządzanie dostępnymi domenami
3. **Subdomains** - Podgląd wszystkich utworzonych subdomen

## Struktura Plików

```
resources/views/admin/gzsubdomain/
├── index.blade.php              # Główny widok z zakładkami (Settings, Domains, Subdomains)
├── domains.blade.php            # Lista domen (może być osobny widok lub część index)
├── create-domain.blade.php      # Formularz dodawania nowej domeny
└── edit-domain.blade.php        # Formularz edycji domeny
```

## Szczegółowy Plan Widoków

### 1. index.blade.php - Główny Widok z Zakładkami

**Lokalizacja:** `resources/views/admin/gzsubdomain/index.blade.php`

**Struktura:**
```blade
@extends('layouts.admin')

@section('title')
    GZ Subdomain
@endsection

@section('content-header')
    <h1>GZ Subdomain<small>Manage subdomains and Cloudflare integration</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.gzteam.index') }}">GZTEAM Settings</a></li>
        <li class="active">GZ Subdomain</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <div class="col-xs-12">
            <div class="nav-tabs-custom nav-tabs-floating">
                <ul class="nav nav-tabs">
                    <li class="active"><a href="#tab_settings" data-toggle="tab">Settings</a></li>
                    <li><a href="#tab_domains" data-toggle="tab">Domains</a></li>
                    <li><a href="#tab_subdomains" data-toggle="tab">All Subdomains</a></li>
                </ul>
                <div class="tab-content">
                    <!-- TAB 1: Settings -->
                    <!-- TAB 2: Domains -->
                    <!-- TAB 3: Subdomains -->
                </div>
            </div>
        </div>
    </div>
@endsection
```

#### Tab 1: Settings

**Elementy:**
- **GZ Subdomain Status** (Enable/Disable)
  - Radio buttons: Disabled / Enabled
  - Pokazuje/ukrywa pozostałe opcje
  
- **Cloudflare Configuration** (gdy włączone)
  - Cloudflare API Token (password input)
  - Instructions: Link do Cloudflare API tokens
  - Test Connection button (AJAX)
  
- **Subdomain Limits**
  - Max subdomains per server (number input, 0 = unlimited)
  - Help text: "Maximum number of subdomains each server can have"

- **Discord Notifications**
  - Enable subdomain notifications (checkbox)
  - Help text: "Send Discord notifications when users create/delete subdomains"

- **Informational Callout**
  - About GZ Subdomain
  - Features list
  - Cloudflare setup instructions

- **Save Button**
  - "Save Settings" (btn-primary)

**Funkcjonalność JavaScript:**
- Toggle visibility of Cloudflare config based on enabled status
- AJAX test Cloudflare connection
- Form validation before submit

#### Tab 2: Domains

**Elementy:**
- **Header with Actions**
  - Title: "Available Domains"
  - Button: "Add New Domain" (route to create-domain)

- **Table: Domains List**
  - Columns:
    - ID
    - Domain (e.g., example.com)
    - Zone ID (Cloudflare)
    - Active (badge)
    - Subdomains Count
    - Created At
    - Actions (Edit, Delete)
  
- **Empty State**
  - Message: "No domains configured. Add a domain to get started!"

**Funkcjonalność JavaScript:**
- AJAX delete with SweetAlert confirmation
- Row fade out animation on delete
- Success/error notifications

#### Tab 3: All Subdomains

**Elementy:**
- **Header**
  - Title: "All Created Subdomains"
  - Stats: Total count

- **Table: Subdomains List**
  - Columns:
    - ID
    - Subdomain (clickable link)
    - Domain
    - Server (link to server)
    - Server IP
    - DNS Record ID
    - Created By (user)
    - Created At
    - Actions (Sync, Delete)

- **Empty State**
  - Message: "No subdomains have been created yet."

**Funkcjonalność JavaScript:**
- AJAX sync DNS record (updates IP if changed)
- AJAX delete with confirmation
- Tooltip on hover for full subdomain URL
- Success/error notifications

### 2. create-domain.blade.php

**Lokalizacja:** `resources/views/admin/gzsubdomain/create-domain.blade.php`

**Struktura:**
```blade
@extends('layouts.admin')

@section('title')
    Add Domain
@endsection

@section('content-header')
    <h1>Add Domain<small>Add a new domain for subdomain management</small></h1>
    <ol class="breadcrumb">
        <li><a href="{{ route('admin.index') }}">Admin</a></li>
        <li><a href="{{ route('admin.gzsubdomain.index') }}">GZ Subdomain</a></li>
        <li class="active">Add Domain</li>
    </ol>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-8 col-md-offset-2">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Domain Details</h3>
                </div>
                <form method="POST" action="{{ route('admin.gzsubdomain.domains.store') }}">
                    <div class="box-body">
                        <!-- Form fields -->
                    </div>
                    <div class="box-footer">
                        <a href="{{ route('admin.gzsubdomain.index') }}?tab=tab_domains" class="btn btn-default">Cancel</a>
                        <button type="submit" class="btn btn-primary pull-right">Add Domain</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
```

**Pola Formularza:**
1. **Domain**
   - Input: text
   - Placeholder: "example.com"
   - Required, validation: valid domain format
   - Help text: "Root domain without subdomain or protocol"

2. **Cloudflare Zone ID**
   - Input: text
   - Placeholder: "abc123..."
   - Required
   - Help text: "Found in Cloudflare dashboard → Overview → Zone ID"
   - Button: "Auto-detect" (AJAX - fetch zones from API)

3. **Is Active**
   - Checkbox (default: checked)
   - Help text: "Only active domains are available for subdomain creation"

**Funkcjonalność JavaScript:**
- Auto-detect Zone ID button (AJAX call to Cloudflare API)
- Domain validation (format check)
- Form validation before submit
- Success redirect to domains tab

### 3. edit-domain.blade.php

**Lokalizacja:** `resources/views/admin/gzsubdomain/edit-domain.blade.php`

**Struktura:**
Podobna do `create-domain.blade.php`, ale:
- Title: "Edit Domain: {{ $domain->domain }}"
- Form action: `route('admin.gzsubdomain.domains.update', $domain->id)`
- Pre-filled values: `value="{{ old('domain', $domain->domain) }}"`
- Additional info box showing:
  - Current subdomains count
  - Warning if deactivating domain with active subdomains

**Dodatkowe Elementy:**
- **Statistics Box**
  - Total subdomains: X
  - Active servers using this domain: Y
  
- **Danger Zone**
  - Delete domain button (red)
  - Warning: "This will delete all subdomains using this domain!"
  - Confirmation required

**Funkcjonalność JavaScript:**
- Same as create + delete with strong confirmation
- Check if domain has subdomains before allowing delete
- SweetAlert with subdomain count warning

## Wspólne Elementy Wszystkich Widoków

### CSS Styling
```css
.nav-tabs-custom > .tab-content {
    background: transparent !important;
}
.tab-pane .box-footer {
    margin: 0 !important;
}
```

### JavaScript Utilities

**AJAX Error Handling:**
```javascript
error: function(xhr) {
    let errorMsg = 'An error occurred.';
    if (xhr.responseJSON && xhr.responseJSON.message) {
        errorMsg = xhr.responseJSON.message;
    }
    swal('Error!', errorMsg, 'error');
}
```

**Success Notifications:**
```javascript
swal('Success!', 'Operation completed successfully.', 'success');
```

**Confirmation Dialogs:**
```javascript
swal({
    title: 'Are you sure?',
    text: 'This action cannot be undone!',
    type: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d9534f',
    cancelButtonColor: '#6c757d',
    confirmButtonText: 'Yes, delete it!'
}, function() {
    // Perform action
});
```

## Integracja z Kontrolerem

### Dane Przekazywane do Widoków

**index.blade.php:**
```php
return view('admin.gzsubdomain.index', [
    // Settings tab
    'enabled' => config('pterodactyl.gzteam.gzsubdomain.enabled'),
    'api_token' => config('pterodactyl.gzteam.gzsubdomain.cloudflare.api_token'),
    'max_per_server' => config('pterodactyl.gzteam.gzsubdomain.max_per_server'),
    'discord_enabled' => config('pterodactyl.gzteam.gzsubdomain.discord_notifications'),
    
    // Domains tab
    'domains' => GZSubdomainDomain::withCount('subdomains')->get(),
    
    // Subdomains tab
    'subdomains' => GZSubdomain::with(['server', 'domain', 'user'])->paginate(50),
]);
```

**create-domain.blade.php:**
```php
return view('admin.gzsubdomain.create-domain');
```

**edit-domain.blade.php:**
```php
$domain = GZSubdomainDomain::with('subdomains')->findOrFail($id);
return view('admin.gzsubdomain.edit-domain', [
    'domain' => $domain,
]);
```

## Responsywność

- Wszystkie widoki używają Bootstrap grid system
- Tabele z klasą `table-responsive`
- Formularze z `col-md-8 col-md-offset-2` dla lepszego UX na desktopie
- Mobile-friendly buttons i inputs

## Dostępność (Accessibility)

- Wszystkie inputy z odpowiednimi `label` elementami
- Help text z klasą `text-muted` i `<small>`
- Aria labels dla buttonów tylko z ikonami
- Proper form validation messages
- Color-blind friendly status badges

## Security

- Wszystkie formularze z `@csrf` token
- Password inputs dla API tokens
- XSS prevention przez Blade `{{ }}` syntax
- Input validation na poziomie Request Validators
- Admin-only access przez middleware

## Następne Kroki

1. ✅ Zaplanować strukturę widoków
2. ⏳ Utworzyć widok index.blade.php z zakładkami
3. ⏳ Utworzyć widoki create-domain i edit-domain
4. ⏳ Dodać JavaScript dla AJAX operations
5. ⏳ Przetestować wszystkie widoki z kontrolerem
6. ⏳ Dodać tłumaczenia Polish
7. ⏳ Utworzyć widoki klienckie (React/Blade)

## Uwagi Implementacyjne

- Używać istniejących komponentów AdminLTE
- Zachować spójność ze stylami GZTEAM
- Wszystkie AJAX requesty z CSRF token
- Error handling dla wszystkich API calls
- Loading states dla async operations
- Proper validation feedback