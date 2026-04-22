# GZ Subdomain - Installation Guide

## Overview

GZ Subdomain is a comprehensive subdomain management system integrated with Cloudflare DNS. It allows users to create custom subdomains for their game servers with automatic DNS record management.

## Features

✅ **Cloudflare Integration** - Automatic DNS record creation via Cloudflare API  
✅ **Multi-domain Support** - Support for multiple domains  
✅ **Per-server Limits** - Configurable subdomain limits per server  
✅ **Discord Notifications** - Real-time notifications for subdomain actions  
✅ **Admin Panel Integration** - Full management interface in GZTEAM Settings  
✅ **Activity Logging** - Complete audit trail with Admin Logs and Activity Logs  
✅ **Auto-cleanup** - Automatic subdomain deletion when servers are deleted  
✅ **Bilingual** - Full Polish and English language support  

## Prerequisites

Before installing GZ Subdomain, ensure you have:

1. **Cloudflare Account** with at least one domain
2. **Cloudflare API Token** with DNS edit permissions
3. **Active Pterodactyl Panel** installation
4. **Database Access** for running migrations

## Installation Steps

### 1. Database Migration

Run the database migration to create the necessary tables:

```bash
php artisan migrate
```

This will create two tables:
- `gz_subdomain_domains` - Stores available domains
- `gz_subdomains` - Stores created subdomains

### 2. Cloudflare API Token Setup

1. Go to [Cloudflare API Tokens](https://dash.cloudflare.com/profile/api-tokens)
2. Click **"Create Token"**
3. Use the **"Edit zone DNS"** template
4. Configure permissions:
   - **Zone** → **DNS** → **Edit**
   - Select the zones (domains) you want to manage
5. Copy the generated token - you'll need it in the admin panel

### 3. Configuration

The system is pre-configured in `config/pterodactyl.php` under the `gzteam.gzsubdomain` section:

```php
'gzsubdomain' => [
    'enabled' => env('GZSUBDOMAIN_ENABLED', false),
    'cloudflare' => [
        'api_token' => env('CLOUDFLARE_API_TOKEN', ''),
    ],
    'max_per_server' => env('GZSUBDOMAIN_MAX_PER_SERVER', 3),
    'discord_notifications' => env('GZSUBDOMAIN_DISCORD_ENABLED', false),
],
```

**Optional**: You can set these in your `.env` file:

```env
GZSUBDOMAIN_ENABLED=true
CLOUDFLARE_API_TOKEN=your_token_here
GZSUBDOMAIN_MAX_PER_SERVER=3
GZSUBDOMAIN_DISCORD_ENABLED=true
```

### 4. Admin Panel Configuration

1. Log in to your admin panel
2. Navigate to **GZTEAM Settings** → **GZ Subdomain**
3. Configure the following:

#### Settings Tab
- **Enable GZ Subdomain** - Turn on the system
- **Cloudflare API Token** - Paste your API token
- **Max Subdomains per Server** - Set the limit (0 = unlimited)
- **Discord Notifications** - Enable if you want notifications
- Click **"Test Cloudflare Connection"** to verify

#### Domains Tab
- Click **"Add New Domain"**
- Enter your domain (e.g., `example.com`)
- Enter the Cloudflare Zone ID (or use Auto-detect)
- Set as Active
- Save

### 5. Route Registration

Routes are automatically registered in:
- `routes/admin.php` - Admin panel routes
- `routes/api-client.php` - User API routes

No manual route registration is needed.

### 6. Verify Installation

1. Check that the **GZ Subdomain** menu item appears in GZTEAM Settings
2. Visit the GZ Subdomain page and verify all three tabs load:
   - Settings
   - Domains
   - All Subdomains
3. Add a test domain and verify it appears in the list
4. Test Cloudflare connection

## System Architecture

### Database Tables

#### `gz_subdomain_domains`
Stores available domains for subdomain creation.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| domain | string(255) | Domain name (e.g., example.com) |
| zone_id | string(255) | Cloudflare Zone ID |
| is_active | boolean | Whether domain is available for use |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Last update timestamp |

#### `gz_subdomains`
Stores created subdomains and their DNS records.

| Column | Type | Description |
|--------|------|-------------|
| id | bigint | Primary key |
| server_id | bigint | Server ID (foreign key) |
| domain_id | bigint | Domain ID (foreign key) |
| user_id | bigint | User who created it |
| subdomain | string(255) | Subdomain name |
| record_value | string(255) | IP address |
| dns_record_id | string(255) | Cloudflare DNS record ID |
| created_at | timestamp | Creation timestamp |
| updated_at | timestamp | Last update timestamp |

### Key Components

#### Models
- `App\Models\GZSubdomainDomain` - Domain model
- `App\Models\GZSubdomain` - Subdomain model

#### Services
- `App\Services\GZSubdomainService` - Main business logic
  - `createSubdomain()` - Creates subdomain and DNS record
  - `deleteSubdomain()` - Removes subdomain and DNS record
  - `updateDNSRecord()` - Updates existing DNS record
  - `validateSubdomain()` - Validates subdomain format

#### Controllers
- `App\Http\Controllers\Admin\GZSubdomainController` - Admin management
- `App\Http\Controllers\Api\Client\SubdomainController` - User API

#### Cloudflare Integration
- `App\Classes\Cloudflare\CloudflareAdapter` - Main API adapter
- `App\Classes\Cloudflare\Auth` - Authentication
- `App\Classes\Cloudflare\Endpoints\DNS` - DNS record management
- `App\Classes\Cloudflare\Endpoints\Zones` - Zone management

#### Event Listeners
- `App\Listeners\ServerDeletedListener` - Auto-cleanup on server deletion

#### Request Validators
- `App\Http\Requests\Api\Client\StoreSubdomainRequest` - Subdomain creation validation
- `App\Http\Requests\Admin\StoreDomainRequest` - Domain creation validation
- `App\Http\Requests\Admin\UpdateDomainRequest` - Domain update validation

### API Endpoints

#### Client API (Users)
```
GET    /api/client/servers/{server}/subdomains       - List subdomains
POST   /api/client/servers/{server}/subdomains       - Create subdomain
DELETE /api/client/servers/{server}/subdomains/{id}  - Delete subdomain
```

#### Admin API
```
GET    /admin/gzsubdomain                         - Main page
POST   /admin/gzsubdomain/settings                - Save settings
POST   /admin/gzsubdomain/test-cloudflare         - Test connection
GET    /admin/gzsubdomain/domains/create          - Create domain form
POST   /admin/gzsubdomain/domains                 - Store domain
GET    /admin/gzsubdomain/domains/{id}/edit       - Edit domain form
PATCH  /admin/gzsubdomain/domains/{id}            - Update domain
DELETE /admin/gzsubdomain/domains/{id}            - Delete domain
POST   /admin/gzsubdomain/subdomains/{id}/sync    - Sync DNS record
DELETE /admin/gzsubdomain/subdomains/{id}         - Delete subdomain
```

## Logging & Monitoring

### Admin Logs
All administrative actions are logged in the `admin_logs` table with category `gzsubdomain`:
- Domain creation/updates/deletions
- Settings changes
- Manual subdomain deletions

### Activity Logs
User actions are logged in the standard activity log:
- `server:subdomain.create` - User created a subdomain
- `server:subdomain.delete` - User deleted a subdomain

### Discord Notifications
When enabled, notifications are sent for:
- User creates a subdomain
- User deletes a subdomain
- Admin adds/removes domains

Notifications use the existing Discord notification system configured in GZTEAM Settings.

## Troubleshooting

### Common Issues

#### 1. "Failed to connect to Cloudflare"
**Solution:**
- Verify API token is correct
- Check token has "Zone:DNS:Edit" permission
- Ensure token is not expired
- Verify network connectivity to Cloudflare API

#### 2. "Zone not found"
**Solution:**
- Verify Zone ID is correct
- Check domain exists in your Cloudflare account
- Ensure API token has access to this zone

#### 3. "DNS record creation failed"
**Solution:**
- Check Cloudflare rate limits
- Verify server IP is valid
- Ensure DNS record doesn't already exist
- Check Cloudflare API status

#### 4. Subdomains not appearing
**Solution:**
- Run migration: `php artisan migrate`
- Clear cache: `php artisan config:cache`
- Verify domain is set as "Active"
- Check browser console for errors

#### 5. "Subdomain limit reached"
**Solution:**
- Increase limit in admin settings
- Set to 0 for unlimited
- Delete old subdomains

### Debug Mode

To enable detailed error logging:

1. Set `APP_DEBUG=true` in `.env`
2. Check logs in `storage/logs/laravel.log`
3. Monitor Cloudflare API responses

### Verify Installation Checklist

- [ ] Database tables created (`gz_subdomain_domains`, `gz_subdomains`)
- [ ] GZ Subdomain menu appears in admin panel
- [ ] Cloudflare connection test succeeds
- [ ] At least one active domain configured
- [ ] Test subdomain created successfully
- [ ] DNS record appears in Cloudflare dashboard
- [ ] Activity logs record subdomain actions
- [ ] Discord notifications working (if enabled)

## Security Considerations

1. **API Token Security**
   - Store API token securely (never commit to git)
   - Use environment variables
   - Rotate tokens periodically

2. **Subdomain Validation**
   - System validates subdomain format
   - Reserved names are blocked
   - SQL injection protection via Eloquent

3. **Rate Limiting**
   - Cloudflare API has rate limits
   - Consider implementing application-level rate limiting

4. **Access Control**
   - Admin panel requires admin privileges
   - Users can only manage their own server subdomains
   - Server ownership verified before actions

## Performance Optimization

1. **Caching**
   - Domain list is cached
   - Configuration cached via Laravel config cache

2. **Database Indexes**
   - Indexes on `server_id`, `domain_id`, `user_id`
   - Unique index on `subdomain` + `domain_id`

3. **API Calls**
   - Minimize Cloudflare API calls
   - Batch operations when possible
   - Cache DNS record IDs

## Maintenance

### Regular Tasks

1. **Monitor Cloudflare Usage**
   - Check API rate limits
   - Review DNS record count

2. **Clean Orphaned Records**
   - Run periodic cleanup of deleted servers
   - Verify DNS records match database

3. **Update API Token**
   - Rotate tokens every 90 days
   - Update in admin panel settings

4. **Review Logs**
   - Check admin logs for suspicious activity
   - Monitor subdomain creation patterns

### Backup

Important data to backup:
- `gz_subdomain_domains` table
- `gz_subdomains` table  
- Configuration in `config/pterodactyl.php`
- Cloudflare DNS records (via Cloudflare export)

## Uninstallation

To remove GZ Subdomain:

1. **Delete all subdomains** (removes DNS records)
2. **Drop database tables:**
   ```sql
   DROP TABLE gz_subdomains;
   DROP TABLE gz_subdomain_domains;
   ```
3. **Remove files:**
   - `app/Models/GZSubdomain*.php`
   - `app/Services/GZSubdomainService.php`
   - `app/Controllers/*/GZSubdomain*.php`
   - `app/Classes/Cloudflare/`
   - `resources/views/admin/gzsubdomain/`
   - `database/migrations/*_gzsubdomain*.php`
4. **Remove routes** from `routes/admin.php` and `routes/api-client.php`
5. **Remove configuration** from `config/pterodactyl.php`

## Support

For issues or questions:
- Check this documentation first
- Review logs in `storage/logs/`
- Check Cloudflare API status
- Verify all configuration steps completed

## Updates

When updating the system:
1. Backup database
2. Run migrations: `php artisan migrate`
3. Clear cache: `php artisan config:cache`
4. Test Cloudflare connection
5. Verify existing subdomains still work

---

**Version:** 1.0.0  
**Last Updated:** 2026-04-14  
**Compatible with:** Pterodactyl Panel 1.x