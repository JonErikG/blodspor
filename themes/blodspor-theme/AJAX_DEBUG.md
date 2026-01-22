# AJAX Settings Debug Guide

## Problem
"Får ikke lagret settings" - Can't save settings

## Root Causes Fixed

### 1. **Nonce Mismatch** ✅ FIXED
- **Issue**: JavaScript was trying to get nonce from form fields, but the form handler wasn't providing them correctly
- **Fix**: Updated functions.php to pass specific nonces via wp_localize_script for each AJAX action:
  - `registrationNonce`
  - `loginNonce`
  - `contactNonce`
- **JavaScript now uses**: `blodsporTheme.registrationNonce` instead of `$form.find('input[name="..."]').val()`

### 2. **Nonce Verification Errors** ✅ FIXED
- **Issue**: AJAX handlers had minimal error reporting
- **Fix**: Added detailed error checking in ajax-handlers.php:
  - Checks if nonce is present before verification
  - Provides user-friendly error messages
  - Detailed error logging for debugging

### 3. **Form Message Element Placement** ✅ FIXED
- **Issue**: Message display div was placed after the form, could cause timing issues
- **Fix**: Moved message element to appear before the form for better DOM accessibility

## Testing AJAX Connection

### Method 1: Browser Console
Open your browser's developer tools (F12) and run:

```javascript
$.ajax({
    url: blodsporTheme.ajaxUrl,
    type: 'POST',
    data: {
        action: 'blodspor_test'
    },
    success: function(response) {
        console.log('✅ AJAX Working:', response);
    },
    error: function() {
        console.log('❌ AJAX Failed');
    }
});
```

Expected response:
```json
{
    "success": true,
    "data": {
        "message": "AJAX connection test successful",
        "timestamp": "2024-01-07 15:30:45",
        "wordpress_version": "5.x.x",
        "ajax_url": "http://yoursite.com/wp-admin/admin-ajax.php"
    }
}
```

### Method 2: Check Network Tab
1. Open Developer Tools (F12)
2. Go to Network tab
3. Try submitting a form
4. Look for requests to `admin-ajax.php`
5. Check the Response tab for the full response

## Common Issues & Solutions

### Issue: "Sikkerhetskontroll feilet" (Nonce verification failed)
- **Cause**: Nonce mismatch or nonce expired
- **Solution**: 
  - Clear browser cache
  - Reload the page (new nonce generated)
  - Check if blodsporTheme object is defined in console

### Issue: Form doesn't respond when submitted
- **Cause**: JavaScript not properly initialized
- **Solution**:
  - Check console for JavaScript errors
  - Verify jQuery is loaded: `console.log(typeof jQuery)`
  - Check that blodspor-main.js is loaded

### Issue: "Nonce mangler" (Nonce missing)
- **Cause**: blodsporTheme object not properly localized
- **Solution**:
  - Check that wp_localize_script is called in functions.php
  - Verify theme is active
  - Clear all caches

## File Changes Summary

### functions.php
- Updated wp_localize_script to include specific nonces for each action

### js/main.js
- Updated registration and contact form handlers to use blodsporTheme nonces
- Changed from: `$form.find('input[name="blodspor_registration_nonce"]').val()`
- Changed to: `blodsporTheme.registrationNonce`

### inc/ajax-handlers.php
- Added nonce existence checks before verification
- Improved error messages for security failures
- Added AJAX test endpoint for debugging

### inc/user-auth.php
- Reorganized form HTML to place message element before form

## Verification Steps

1. Open Customizer (Utseende → Customize)
2. Change a color setting
3. Check if it saves without errors
4. Go to registration form
5. Try registering a user
6. Check for "Registrering vellykket!" message
7. Check browser console (F12) for any errors

## Additional Resources

- WordPress Nonce Documentation: https://developer.wordpress.org/plugins/security/nonces/
- AJAX Security: https://developer.wordpress.org/plugins/security/sanitizing-output/
- WordPress REST API: https://developer.wordpress.org/rest-api/

## If Problems Persist

1. Check WordPress debug log: wp-content/debug.log
2. Enable debugging in wp-config.php:
   ```php
   define('WP_DEBUG', true);
   define('WP_DEBUG_LOG', true);
   define('WP_DEBUG_DISPLAY', false);
   ```
3. Run AJAX test from console (see Method 1 above)
4. Check that admin-ajax.php is accessible
5. Verify theme is properly activated
