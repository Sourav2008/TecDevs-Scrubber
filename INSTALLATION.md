# TecDevs Scrubber - Installation & Setup Guide

## 📁 File Structure

Create the following directory structure for the plugin:

```
tecdevs-scrubber/
├── tecdevs-scrubber.php          (Main plugin file)
├── README.txt                     (WordPress.org readme)
├── includes/
│   ├── class-tdcp-scanner.php    (Scanner engine)
│   ├── class-tdcp-admin.php      (Admin interface)
│   └── class-tdcp-list-table.php (List table display)
├── assets/
│   ├── css/
│   │   └── admin.css             (Admin styles)
│   └── js/
│       └── admin.js              (Admin JavaScript)
└── languages/
    └── tecdevs-scrubber.pot      (Translation template - optional)
```

## 🚀 Quick Installation

### Method 1: Manual Upload

1. Download all files and create the directory structure above
2. Zip the `tecdevs-scrubber` folder
3. Go to WordPress Admin → Plugins → Add New → Upload Plugin
4. Upload the zip file and activate

### Method 2: FTP Upload

1. Create the directory structure on your local machine
2. Upload the `tecdevs-scrubber` folder to `/wp-content/plugins/`
3. Go to WordPress Admin → Plugins
4. Activate "TecDevs Scrubber"

### Method 3: Direct Server Access

```bash
# Navigate to plugins directory
cd /path/to/wordpress/wp-content/plugins/

# Create directory structure
mkdir -p tecdevs-scrubber/includes
mkdir -p tecdevs-scrubber/assets/css
mkdir -p tecdevs-scrubber/assets/js
mkdir -p tecdevs-scrubber/languages

# Upload files to their respective directories
# Then activate through WordPress admin
```

## 📋 File Checklist

Ensure all files are in place:

- [x] `tecdevs-scrubber.php` - Main plugin loader
- [x] `README.txt` - Plugin documentation
- [x] `includes/class-tdcp-scanner.php` - Core scanning logic
- [x] `includes/class-tdcp-admin.php` - Admin interface
- [x] `includes/class-tdcp-list-table.php` - Results display
- [x] `assets/css/admin.css` - Styling
- [x] `assets/js/admin.js` - JavaScript functionality

## ⚙️ System Requirements

- **WordPress:** 6.0 or higher
- **PHP:** 7.4 or higher
- **MySQL:** 5.6 or higher
- **Server:** Apache or Nginx
- **PHP Extensions:** JSON, mysqli
- **File Permissions:** Write access to `wp-content/uploads/`

## 🔧 Post-Installation Setup

1. **Activate Plugin**
   - Go to Plugins → Installed Plugins
   - Find "TecDevs Scrubber"
   - Click "Activate"

2. **Verify Installation**
   - Look for "TecDevs Scrubber" in admin menu
   - Check that quarantine directory was created: `/wp-content/uploads/tdcp-quarantine/`

3. **Run First Scan**
   - Navigate to TecDevs Scrubber menu
   - Click "Run Deep Scan"
   - Wait for scan to complete

## 🔒 Security Notes

### Automatic Security Measures

The plugin automatically:
- Creates `.htaccess` in quarantine directory to prevent direct access
- Adds `index.php` to prevent directory listing
- Uses WordPress nonces for all AJAX requests
- Checks user permissions (`manage_options`)
- Sanitizes all inputs and escapes outputs

### File Permissions

Ensure proper permissions:
```bash
chmod 755 wp-content/plugins/tecdevs-scrubber
chmod 644 wp-content/plugins/tecdevs-scrubber/*.php
chmod 755 wp-content/uploads/tdcp-quarantine
```

## 🧪 Testing the Plugin

### Test Scan Process

1. **Small Library Test**
   - Sites with <100 media files
   - Should complete in <30 seconds

2. **Large Library Test**
   - Sites with >1000 media files
   - Should complete in 2-5 minutes
   - Progress bar should update smoothly

### Test Quarantine System

1. Select an unused media file
2. Click "Move to Quarantine"
3. Verify file moved to quarantine directory
4. Check "Quarantined" tab shows the file
5. Click "Restore"
6. Verify file restored to original location

## 🐛 Troubleshooting

### Issue: Scan Times Out

**Solution:**
- Increase PHP `max_execution_time`
- Increase PHP `memory_limit`
- Check server error logs

### Issue: Files Not Found

**Solution:**
- Verify file permissions
- Check upload directory path
- Ensure quarantine directory exists

### Issue: Blank Admin Page

**Solution:**
- Check PHP error logs
- Verify all includes are loading
- Check for plugin conflicts

### Issue: AJAX Not Working

**Solution:**
- Check browser console for JavaScript errors
- Verify nonce is being passed correctly
- Clear browser cache

## 📊 Performance Optimization

### For Large Sites (10,000+ images)

1. **Server Configuration**
   ```php
   // Add to wp-config.php
   define('WP_MEMORY_LIMIT', '512M');
   define('WP_MAX_MEMORY_LIMIT', '512M');
   ```

2. **PHP Settings**
   ```ini
   max_execution_time = 300
   memory_limit = 512M
   post_max_size = 32M
   upload_max_filesize = 32M
   ```

3. **Batch Size Adjustment**
   The plugin processes 50 files per batch by default. This is optimized for most servers.

## 🔄 Updating the Plugin

1. Deactivate the plugin
2. Replace files with new version
3. Reactivate the plugin
4. Check for any update notices

## 🗑️ Uninstallation

### Safe Uninstall (Preserves Quarantined Files)

1. Deactivate plugin
2. Delete plugin folder

### Complete Uninstall (Removes Everything)

1. Restore all quarantined files first
2. Deactivate plugin
3. Delete plugin folder
4. Manually remove quarantine directory:
   ```bash
   rm -rf wp-content/uploads/tdcp-quarantine
   ```

## 📞 Support

For issues or questions:
- **Documentation:** https://tecdevs.com/scrubber-docs
- **Support:** https://tecdevs.com/support
- **Pro Version:** https://tecdevs.com/scrubber-pro

## 👨‍💻 Developer Information

**Author:** Sourav Chowdhury  
**Company:** TecDevs  
**Version:** 1.0.0  
**License:** GPL v2 or later

### Code Standards

This plugin follows:
- WordPress Coding Standards
- WordPress Plugin Handbook guidelines
- Security best practices (nonces, escaping, sanitization)
- Performance optimization (transients, batch processing)

### Hooks & Filters

The plugin provides hooks for extending functionality (Pro version uses these):

```php
// Future extensibility hooks
do_action('tdcp_before_scan', $attachment_id);
do_action('tdcp_after_scan', $results);
do_action('tdcp_before_quarantine', $attachment_id);
do_action('tdcp_after_quarantine', $attachment_id);
```

## 📝 License

This plugin is licensed under GPL v2 or later.
```

---

**Ready to use!** Follow the installation steps above to deploy TecDevs Scrubber on your WordPress site.