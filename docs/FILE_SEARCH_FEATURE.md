# File Search Feature

## Overview
Added a search functionality to the File Manager that allows users to quickly find files by name.

## Location
```
http://89.144.32.89/server/{server_uuid}/files
```

## Features

### Real-time Search
- **Input Field**: Search box appears above the file list when directory contains files
- **Live Filtering**: Results update as you type
- **Case-Insensitive**: Searches match regardless of case (e.g., "CONFIG" finds "config.yml")
- **Partial Matching**: Finds files containing the search term anywhere in the name

### User Experience
- **Empty State**: Shows "No files match your search" when no results found
- **Persistent**: Search term stays active while navigating through filtered results
- **Clear Visual**: Dark themed input with focus highlight

## Implementation Details

### Frontend
**File Modified**: `resources/scripts/components/server/files/FileManagerContainer.tsx`

**Changes**:
1. Added `searchTerm` state using React hooks
2. Added search input field with styling
3. Modified file rendering to filter based on search term
4. Added empty state message for no results

### Search Algorithm
```typescript
const filteredFiles = searchTerm
    ? files.filter((file) =>
          file.name.toLowerCase().includes(searchTerm.toLowerCase())
      )
    : files;
```

### Styling
- **Background**: Neutral dark (`bg-neutral-800`)
- **Border**: Neutral with focus highlight (`border-neutral-700`, `focus:border-primary-400`)
- **Text**: Light colored for readability (`text-neutral-200`)
- **Placeholder**: Subtle hint text (`placeholder-neutral-500`)

## Usage Examples

### Finding Config Files
```
Search: "config"
Results: config.yml, server.config, config.json, etc.
```

### Finding by Extension
```
Search: ".jar"
Results: server.jar, plugins.jar, etc.
```

### Finding by Prefix
```
Search: "plugin"
Results: plugins/, plugin-config.yml, plugin.jar, etc.
```

## Technical Notes

### Performance
- **Limit**: Only searches first 250 files (existing limitation)
- **Client-Side**: All filtering happens in browser (no API calls)
- **Efficient**: Uses native JavaScript `Array.filter()` and `String.includes()`

### Limitations
1. **No Regex**: Search is simple text matching (not regex patterns)
2. **No Deep Search**: Only searches current directory (not subdirectories)
3. **Name Only**: Searches file names only (not content or metadata)
4. **250 File Limit**: Inherits existing file manager limitation

## Future Enhancements

### Possible Improvements
- [ ] Add regex pattern support
- [ ] Add recursive directory search
- [ ] Add file content search
- [ ] Add search history
- [ ] Add keyboard shortcuts (Ctrl+F)
- [ ] Add advanced filters (by type, size, date)
- [ ] Add search suggestions/autocomplete

### Backend API Extension
For more advanced features, consider adding a backend API endpoint:
```
POST /api/client/servers/{server}/files/search
{
    "pattern": "*.jar",
    "recursive": true,
    "content_search": false
}
```

## Browser Compatibility
- ✅ Chrome/Edge (Chromium)
- ✅ Firefox
- ✅ Safari
- ✅ Opera

## Testing

### Manual Test Cases
1. **Empty Search**: Leave search blank → shows all files
2. **Exact Match**: Type exact filename → shows single result
3. **Partial Match**: Type part of filename → shows all matches
4. **No Results**: Type gibberish → shows "No files match" message
5. **Case Insensitive**: Try different cases → finds files regardless
6. **Clear Search**: Delete text → restores full list

### Test Scenarios
```typescript
// Test 1: Empty directory
Files: []
Search: "anything"
Expected: "This directory seems to be empty."

// Test 2: No matches
Files: ["server.jar", "config.yml"]
Search: "xyz"
Expected: "No files match your search."

// Test 3: Single match
Files: ["server.jar", "config.yml", "plugins.jar"]
Search: "config"
Expected: ["config.yml"]

// Test 4: Multiple matches
Files: ["server.jar", "config.yml", "plugins.jar"]
Search: ".jar"
Expected: ["server.jar", "plugins.jar"]
```

## Build Instructions

After modifying the file, rebuild frontend:
```bash
cd c:\xampp\htdocs\panel
npm run build
```

## Deployment
✅ **Already Deployed** - Feature is live after running `npm run build`

## Support
No backend changes required. Works with existing File Manager API.