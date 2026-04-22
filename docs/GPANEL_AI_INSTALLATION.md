# GPanel AI Installation Guide

## Overview

This guide provides step-by-step instructions for installing and configuring the **GPanel AI** feature in your Pterodactyl panel. GPanel AI uses Google's Gemini AI to analyze server console logs and provide intelligent troubleshooting suggestions.

## Table of Contents

1. [Prerequisites](#prerequisites)
2. [Installation Steps](#installation-steps)
3. [Configuration](#configuration)
4. [Testing the Installation](#testing-the-installation)
5. [Troubleshooting](#troubleshooting)
6. [Security Considerations](#security-considerations)

---

## Prerequisites

Before installing GPanel AI, ensure you have:

1. **Pterodactyl Panel** installed and running
2. **Composer** installed on your server
3. **Node.js and npm** installed (for frontend building)
4. **Google Gemini API Key** (obtain from [Google AI Studio](https://makersuite.google.com/app/apikey))
5. **Admin access** to your Pterodactyl panel
6. **SSH access** to your server

### System Requirements

- PHP 8.1 or higher
- Laravel 9.0 or higher
- Node.js 16.x or higher
- npm 8.x or higher

---

## Installation Steps

### Step 1: Verify Backend Components

All backend components for GPanel AI should already be included in your panel. Verify the following files exist:

```bash
# Controllers
app/Http/Controllers/Api/Client/Servers/GPanelAIController.php
app/Http/Controllers/Admin/GzteamController.php

# Requests
app/Http/Requests/Api/Client/GPanelAIRequest.php

# View Composers
app/Http/ViewComposers/AssetComposer.php

# Configuration
config/pterodactyl.php (check for 'gpanel_ai' section)

# Language files
resources/lang/en/strings.php (check for 'gpanel_ai' section)
resources/lang/pl/strings.php (check for 'gpanel_ai' section)
```

### Step 2: Verify Frontend Components

Check that frontend components are present:

```bash
# API Hooks
resources/scripts/api/server/gpanelAI.ts

# Components
resources/scripts/components/server/console/GPanelAIDialog.tsx
resources/scripts/components/server/console/Console.tsx (updated)

# Admin Views
resources/views/admin/gzteam/index.blade.php (updated)
```

### Step 3: Install NPM Dependencies

The required npm package `markdown-to-jsx` should already be installed. Verify:

```bash
cd /var/www/pterodactyl
npm list markdown-to-jsx
```

If not installed, run:

```bash
npm install markdown-to-jsx
```

### Step 4: Build Frontend Assets

Build the frontend to include GPanel AI components:

```bash
cd /var/www/pterodactyl
npm run build
```

This process may take 1-2 minutes. Wait for successful compilation.

### Step 5: Clear Laravel Cache

Clear all Laravel caches to ensure configuration is loaded:

```bash
cd /var/www/pterodactyl
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
```

### Step 6: Set Directory Permissions

Ensure proper permissions:

```bash
chown -R www-data:www-data /var/www/pterodactyl/public
chmod -R 755 /var/www/pterodactyl/public
```

---

## Configuration

### Step 1: Obtain Google Gemini API Key

1. Visit [Google AI Studio](https://makersuite.google.com/app/apikey)
2. Sign in with your Google account
3. Click **"Create API Key"**
4. Select a project or create a new one
5. Copy the generated API key (starts with `AIza...`)
6. **Store it securely** - you'll need it in the next step

### Step 2: Configure GPanel AI in Admin Panel

1. Log in to your Pterodactyl panel as an **administrator**
2. Navigate to **Admin → GZTEAM Settings**
3. Scroll to the **"GPanel AI Configuration"** section
4. Configure the following settings:

#### Configuration Fields

| Field | Description | Example Value |
|-------|-------------|---------------|
| **Enable GPanel AI** | Turn the AI assistant on/off | ✅ Enabled |
| **Google Gemini API Key** | Your API key from Google AI Studio | `AIzaSyAbc123...` |
| **Model** | Gemini model to use | `gemini-1.5-flash` |
| **Max Tokens** | Maximum response length | `2000` |
| **Temperature** | Response creativity (0.0-2.0) | `0.7` |

#### Recommended Settings

For optimal performance, use these settings:

```
Enable GPanel AI: ✅ Yes
API Key: [Your Gemini API Key]
Model: gemini-1.5-flash
Max Tokens: 2000
Temperature: 0.7
```

### Step 3: Save Configuration

1. Click **"Save Settings"** at the bottom of the page
2. Wait for the success message: **"GZTEAM settings updated successfully"**
3. The configuration is now active

### Step 4: Test API Connection

Use the built-in test feature:

1. In the GPanel AI configuration section, click **"Test API Connection"**
2. Wait 2-5 seconds for the response
3. You should see: ✅ **"API connection successful"**

If you see an error:
- ❌ **Invalid API Key**: Check your API key is correct
- ❌ **Network Error**: Check your server's internet connection
- ❌ **Rate Limit**: Wait a few minutes and try again

---

## Testing the Installation

### Test 1: Verify Button Visibility

1. Navigate to any server in your panel
2. Go to the **Console** tab
3. Look for the **"Ask AI"** button in the bottom-right corner of the console
4. The button should have a lightbulb icon and cyan color

### Test 2: Test AI Analysis

1. Click the **"Ask AI"** button
2. The GPanel AI dialog should open
3. You should see: **"Analyzing console logs with AI..."**
4. After 2-5 seconds, you should receive:
   - **Analysis** section with console interpretation
   - **Suggestions** section with actionable recommendations

### Test 3: Test Multiple Languages

1. Change your panel language (if you have multiple languages)
2. Click **"Ask AI"** again
3. Verify that:
   - Button text changes to the selected language
   - Dialog content is in the selected language
   - AI responses are appropriate

---

## Troubleshooting

### Issue 1: "Ask AI" Button Not Visible

**Symptoms:**
- Button doesn't appear in the console

**Solutions:**
1. Verify GPanel AI is enabled in admin settings
2. Clear browser cache (Ctrl+Shift+R or Cmd+Shift+R)
3. Check browser console for JavaScript errors (F12)
4. Rebuild frontend: `npm run build`
5. Clear Laravel caches: `php artisan config:clear && php artisan cache:clear`

### Issue 2: "API Key Not Configured" Error

**Symptoms:**
- Error message when clicking "Ask AI"

**Solutions:**
1. Go to Admin → GZTEAM Settings
2. Verify the API key field is not empty
3. Ensure the API key is valid (starts with `AIza`)
4. Save settings again
5. Test API connection

### Issue 3: "Analysis Failed" Message

**Symptoms:**
- AI analysis fails after clicking "Ask AI"

**Possible Causes:**
1. **Invalid API Key**: Verify your key in Google AI Studio
2. **Rate Limit Exceeded**: Wait 1-2 minutes and try again
3. **Network Issues**: Check server internet connection
4. **API Service Down**: Check Google AI Studio status

**Solutions:**
```bash
# Check Laravel logs
tail -f /var/www/pterodactyl/storage/logs/laravel.log

# Test API from command line
cd /var/www/pterodactyl
php artisan tinker
>>> $key = config('pterodactyl.gpanel_ai.api_key');
>>> echo $key;
```

### Issue 4: Slow AI Response

**Symptoms:**
- Analysis takes more than 10 seconds

**Possible Causes:**
1. Large console log (100+ lines)
2. Slow internet connection
3. API rate limiting
4. High server load

**Solutions:**
1. Use `gemini-1.5-flash` model (faster than `gemini-1.5-pro`)
2. Reduce Max Tokens to 1500
3. Check server load: `htop`
4. Verify internet speed: `speedtest-cli`

### Issue 5: CORS Errors in Browser

**Symptoms:**
- CORS errors in browser console (F12)

**Solutions:**
1. Check `config/cors.php` settings
2. Verify `APP_URL` in `.env` is correct
3. Clear Laravel config: `php artisan config:clear`
4. Restart web server:
   ```bash
   # For Nginx
   sudo systemctl restart nginx
   
   # For Apache
   sudo systemctl restart apache2
   ```

### Issue 6: Frontend Not Updated After Build

**Symptoms:**
- Changes not visible after `npm run build`

**Solutions:**
1. Hard refresh browser: Ctrl+Shift+R (Windows/Linux) or Cmd+Shift+R (Mac)
2. Clear browser cache completely
3. Check `public/build/manifest.json` was updated
4. Verify file timestamps:
   ```bash
   ls -la /var/www/pterodactyl/public/build/*.js
   ```
5. Try incognito/private browsing mode

---

## Security Considerations

### API Key Security

1. **Never commit API keys to Git**
   - Keys are stored in database, not in code
   - Use environment variables for sensitive data

2. **Restrict API Key Usage**
   - In Google AI Studio, restrict your API key by:
     - IP address (your server's IP)
     - HTTP referrer (your panel domain)
     - Application restrictions

3. **Monitor API Usage**
   - Check [Google Cloud Console](https://console.cloud.google.com/) regularly
   - Set up billing alerts
   - Monitor for unexpected usage spikes

### Data Privacy

1. **Console Log Data**
   - Console logs are sent to Google Gemini API for analysis
   - Data is **not stored** by Google (per Gemini API terms)
   - Only the last 100 lines of console are sent
   - **No user data or passwords** should be in console logs

2. **User Permissions**
   - Only users with console access can use AI features
   - API key is hidden from users (not exposed in frontend)
   - Admin-only configuration

3. **Compliance**
   - Ensure compliance with GDPR if in EU
   - Review Google's [Gemini API Terms of Service](https://ai.google.dev/terms)
   - Consider data processing agreements if needed

### Rate Limiting

Google Gemini API has rate limits:

- **Free Tier**: 60 requests per minute
- **Paid Tier**: Higher limits based on plan

**Recommendations:**
1. Monitor usage in Google Cloud Console
2. Implement user-level rate limiting if needed
3. Consider upgrading to paid tier for high-traffic panels

---

## Configuration Reference

### Environment Variables

While GPanel AI uses database configuration, you can override with environment variables:

```env
# .env file (optional)
GPANEL_AI_ENABLED=true
GPANEL_AI_API_KEY="your-api-key-here"
GPANEL_AI_MODEL="gemini-1.5-flash"
GPANEL_AI_MAX_TOKENS=2000
GPANEL_AI_TEMPERATURE=0.7
```

### Model Comparison

| Model | Speed | Quality | Cost | Recommended For |
|-------|-------|---------|------|-----------------|
| `gemini-1.5-flash` | ⚡ Fast (1-2s) | ⭐⭐⭐ Good | 💰 Low | General use, high traffic |
| `gemini-1.5-pro` | 🐢 Slow (3-5s) | ⭐⭐⭐⭐⭐ Excellent | 💰💰 Higher | Complex issues, detailed analysis |
| `gemini-pro` | 🚀 Medium (2-3s) | ⭐⭐⭐⭐ Very Good | 💰💰 Medium | Balanced performance |

### Temperature Settings

- **0.0-0.3**: Very focused, deterministic responses (technical issues)
- **0.4-0.7**: Balanced (recommended for troubleshooting)
- **0.8-1.0**: More creative, varied responses
- **1.1-2.0**: Very creative (not recommended for technical support)

---

## Additional Resources

### Documentation
- [GPanel AI Architecture](./GPANEL_AI_ARCHITECTURE.md)
- [Server Log System](./SERVER_LOG_README.md)
- [Wings Monitor Installation](./WINGS_MONITOR_INSTALLATION.md)

### External Links
- [Google AI Studio](https://makersuite.google.com/)
- [Gemini API Documentation](https://ai.google.dev/docs)
- [Gemini API Pricing](https://ai.google.dev/pricing)
- [Google Cloud Console](https://console.cloud.google.com/)

### Support
- Check Laravel logs: `/var/www/pterodactyl/storage/logs/laravel.log`
- Enable debug mode: Set `APP_DEBUG=true` in `.env` (temporary)
- Join Pterodactyl Discord for community support

---

## Maintenance

### Regular Tasks

1. **Monitor API Usage** (Monthly)
   - Check Google Cloud Console for usage statistics
   - Review API costs
   - Verify no unusual activity

2. **Update API Key** (When Needed)
   - Generate new key in Google AI Studio
   - Update in Admin → GZTEAM Settings
   - Test connection
   - Revoke old key

3. **Review Logs** (Weekly)
   - Check for failed AI requests
   - Monitor response times
   - Identify patterns in errors

### Upgrading

When updating your Pterodactyl panel:

1. Backup your database
2. Note your GPanel AI settings
3. Perform panel upgrade
4. Verify GPanel AI configuration
5. Rebuild frontend: `npm run build`
6. Test AI functionality

---

## Conclusion

GPanel AI is now installed and configured! Users can now click the **"Ask AI"** button in the server console to get intelligent analysis and troubleshooting suggestions powered by Google's Gemini AI.

### Quick Checklist

- ✅ Backend components verified
- ✅ Frontend components verified  
- ✅ npm dependencies installed
- ✅ Frontend built successfully
- ✅ Laravel caches cleared
- ✅ API key configured
- ✅ GPanel AI enabled
- ✅ API connection tested
- ✅ "Ask AI" button visible
- ✅ AI analysis working

**Enjoy your AI-powered server management!** 🤖✨