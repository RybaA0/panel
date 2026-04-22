# GZ Subdomain - User Guide

## Introduction

GZ Subdomain allows you to create custom subdomains for your game servers, making them easier to access and remember. Instead of using IP addresses, you can use friendly URLs like `myserver.example.com`.

## What is a Subdomain?

A subdomain is a prefix added to a domain name. For example:
- Domain: `example.com`
- Subdomain: `myserver.example.com`
- Full URL: `http://myserver.example.com:25565`

## How to Create a Subdomain

### Step 1: Access Your Server

1. Log in to the panel
2. Navigate to your server
3. Look for the **"Subdomains"** section in your server menu

### Step 2: Create Subdomain

1. Click **"Create Subdomain"**
2. Fill in the form:
   - **Subdomain Name**: Choose a name (e.g., `myserver`, `mc`, `game`)
   - **Domain**: Select from available domains
3. Click **"Create"**

### Subdomain Rules

Your subdomain name must follow these rules:
- ✅ Only letters (a-z), numbers (0-9), and hyphens (-)
- ✅ Must be between 3 and 63 characters
- ✅ Cannot start or end with a hyphen
- ✅ Must be unique (not already taken)
- ❌ No special characters or spaces

### Examples

**Valid subdomains:**
- `myserver`
- `mc-survival`
- `game123`
- `creative-world`

**Invalid subdomains:**
- `my_server` (underscore not allowed)
- `my server` (spaces not allowed)
- `-myserver` (starts with hyphen)
- `a` (too short)

## Managing Your Subdomains

### View Subdomains

All your server's subdomains are displayed in the Subdomains section:
- Subdomain name
- Full URL
- Domain
- Server IP
- Creation date
- Status

### Delete a Subdomain

To remove a subdomain:
1. Find the subdomain in your list
2. Click the **trash icon** or **"Delete"** button
3. Confirm the deletion
4. The DNS record will be automatically removed

⚠️ **Warning:** Deleting a subdomain is permanent and cannot be undone!

## Subdomain Limits

Your server may have a limit on how many subdomains you can create:
- Default limit: **3 subdomains per server**
- If you reach the limit, you'll need to delete an existing subdomain before creating a new one
- The limit is set by the server administrator

## How Subdomains Work

### DNS Records

When you create a subdomain:
1. The system creates a DNS A record in Cloudflare
2. The record points to your server's IP address
3. It may take a few minutes for DNS to propagate globally

### Using Your Subdomain

After creating a subdomain, you can use it to connect to your server:

**Minecraft Example:**
- Old way: `123.456.789.012:25565`
- New way: `myserver.example.com:25565`

**Web Server Example:**
- Old way: `http://123.456.789.012:8080`
- New way: `http://myserver.example.com:8080`

⚠️ **Note:** You still need to include the port number if your game/application uses a non-standard port.

## Automatic Updates

Your subdomain automatically updates when:
- ✅ Server IP address changes
- ✅ Server is reinstalled
- ✅ Allocation is modified

The DNS record is kept in sync with your server's current IP address.

## Automatic Cleanup

Subdomains are automatically deleted when:
- ❌ You delete the subdomain manually
- ❌ Your server is deleted
- ❌ Server allocation is removed

This ensures no orphaned DNS records remain in the system.

## Troubleshooting

### Subdomain Not Working

If your subdomain isn't connecting:

1. **Check DNS Propagation** (can take 5-30 minutes)
   - Use a DNS checker: https://dnschecker.org
   - Search for your full subdomain

2. **Verify Server is Running**
   - Make sure your server is started
   - Check server status in the panel

3. **Check Port Number**
   - Ensure you're using the correct port
   - Example: `myserver.example.com:25565`

4. **Wait for DNS Update**
   - DNS changes can take up to 24 hours globally
   - Most changes propagate within 5-30 minutes

### "Subdomain Already Exists"

This means:
- Someone else is already using this subdomain
- You have a deleted subdomain with the same name (contact admin)

**Solution:** Choose a different subdomain name.

### "Subdomain Limit Reached"

This means you've created the maximum allowed subdomains for this server.

**Solution:** 
- Delete an old subdomain you no longer need
- Contact administrator to increase your limit

### "Invalid Subdomain Format"

Your subdomain name doesn't meet the requirements.

**Solution:**
- Use only letters, numbers, and hyphens
- Make sure it's 3-63 characters long
- Don't start or end with a hyphen

## Best Practices

### Naming Conventions

1. **Be Descriptive**
   - ✅ `survival-server`
   - ✅ `creative-world`
   - ❌ `server1`
   - ❌ `abc123`

2. **Keep it Short**
   - Shorter names are easier to remember
   - Aim for 10-15 characters or less

3. **Use Hyphens for Readability**
   - ✅ `my-minecraft-server`
   - ❌ `myminecraftserver`

4. **Avoid Confusion**
   - Don't use numbers that look like letters (0 vs O, 1 vs l)
   - Avoid similar sounding names

### Security Tips

1. **Don't Share Subdomains**
   - Each server should have its own unique subdomain
   - Don't reuse subdomains across different services

2. **Update When Needed**
   - If you change servers, create a new subdomain
   - Delete old subdomains you no longer use

3. **Monitor Your Subdomains**
   - Regularly check your subdomain list
   - Remove any you don't recognize

## Frequently Asked Questions (FAQ)

### Q: How many subdomains can I create?
**A:** The default limit is 3 per server, but your administrator may have set a different limit.

### Q: Can I transfer a subdomain to another server?
**A:** No, subdomains are tied to specific servers. You'll need to create a new subdomain for the new server.

### Q: How long does it take for a subdomain to work?
**A:** Usually 5-30 minutes for DNS propagation. In rare cases, it can take up to 24 hours globally.

### Q: Can I use my subdomain without a port number?
**A:** Only if your service runs on the standard port for that protocol (80 for HTTP, 443 for HTTPS, etc.). Most game servers require a port number.

### Q: What happens if I change my server's IP?
**A:** The subdomain automatically updates to point to the new IP address.

### Q: Can I edit a subdomain after creating it?
**A:** No, you cannot rename a subdomain. You must delete it and create a new one.

### Q: Are subdomains case-sensitive?
**A:** No, DNS is case-insensitive. `MyServer.example.com` is the same as `myserver.example.com`.

### Q: Can I use special characters in my subdomain?
**A:** No, only letters (a-z), numbers (0-9), and hyphens (-) are allowed.

### Q: What if my server has multiple IP addresses?
**A:** The subdomain points to your server's primary allocation IP address.

### Q: Will my subdomain work for both IPv4 and IPv6?
**A:** Currently, subdomains use A records (IPv4 only). IPv6 (AAAA records) may be supported in future updates.

## Activity Logging

All subdomain actions are logged for security and audit purposes:

- ✅ Subdomain creation (who, when, which subdomain)
- ✅ Subdomain deletion (who, when, which subdomain)
- ✅ Failed creation attempts

You can view your activity log in your server's activity section.

## Support

If you encounter any issues:

1. **Check this guide first**
2. **Verify your subdomain follows the rules**
3. **Wait for DNS propagation (5-30 minutes)**
4. **Check server logs for errors**
5. **Contact your server administrator**

## Tips & Tricks

### Quick Access

Bookmark your subdomain URL in your browser for easy access:
```
http://myserver.example.com:8080
```

### Share With Friends

Subdomains are much easier to share than IP addresses:
- ✅ "Connect to myserver.example.com:25565"
- ❌ "Connect to 123.456.789.012:25565"

### Multiple Servers

If you run multiple game modes, create descriptive subdomains:
- `survival.example.com` - Survival mode
- `creative.example.com` - Creative mode
- `skyblock.example.com` - Skyblock

### Testing

Before sharing your subdomain with players:
1. Test it yourself first
2. Verify it connects properly
3. Make sure it points to the correct server
4. Confirm the port number is correct

## Examples by Game Type

### Minecraft Servers
```
Format: subdomain.domain.com:PORT
Example: survival.example.com:25565
```

### CS:GO/Source Servers
```
Format: subdomain.domain.com:PORT
Example: csgo.example.com:27015
```

### Web Applications
```
Format: http://subdomain.domain.com:PORT
Example: http://dashboard.example.com:8080
```

### Voice Servers (TeamSpeak/Discord Bots)
```
Format: subdomain.domain.com:PORT
Example: voice.example.com:9987
```

## Limitations

Current system limitations:
- Maximum 3 subdomains per server (default, configurable)
- Subdomain names cannot be changed (must delete and recreate)
- Only A records (IPv4) are currently supported
- Subdomains are server-specific (cannot be shared)

## Future Features

Potential upcoming features:
- IPv6 (AAAA records) support
- Custom TTL settings
- Subdomain renaming
- Bulk subdomain management
- Advanced DNS record types

---

**Need Help?**  
Contact your server administrator or check the admin documentation.

**Version:** 1.0.0  
**Last Updated:** 2026-04-14