<?php
/**
 * TecDevs Scrubber - Diagnostic Check
 * 
 * USAGE: Upload this file to your plugin root directory and access it via browser:
 * https://yoursite.com/wp-content/plugins/tecdevs-scrubber/diagnostic-check.php
 */

// Define plugin directory
define('TDCP_DIAGNOSTIC_DIR', __DIR__);

?>
<!DOCTYPE html>
<html>
<head>
    <title>TecDevs Scrubber - Diagnostic Check</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2271b1;
            border-bottom: 2px solid #2271b1;
            padding-bottom: 10px;
        }
        .check {
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid #ccc;
            background: #f9f9f9;
        }
        .check.success {
            border-left-color: #00a32a;
            background: #e6f5e8;
        }
        .check.error {
            border-left-color: #d63638;
            background: #fde8e9;
        }
        .check.warning {
            border-left-color: #dba617;
            background: #fef8e6;
        }
        .icon {
            font-weight: bold;
            margin-right: 10px;
        }
        .success .icon { color: #00a32a; }
        .error .icon { color: #d63638; }
        .warning .icon { color: #dba617; }
        code {
            background: #f0f0f1;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        .file-list {
            background: #f0f0f1;
            padding: 15px;
            border-radius: 4px;
            margin: 10px 0;
        }
        .file-list li {
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 TecDevs Scrubber - Diagnostic Check</h1>
        
        <h2>File Structure Check</h2>
        
        <?php
        // Required files
        $required_files = array(
            'tecdevs-scrubber.php' => 'Main Plugin File',
            'includes/class-tdcp-scanner.php' => 'Scanner Engine',
            'includes/class-tdcp-admin.php' => 'Admin Interface',
            'includes/class-tdcp-list-table.php' => 'List Table',
            'assets/css/admin.css' => 'Admin CSS',
            'assets/js/admin.js' => 'Admin JavaScript'
        );
        
        $missing_files = array();
        $found_files = array();
        
        foreach ($required_files as $file => $description) {
            $file_path = TDCP_DIAGNOSTIC_DIR . '/' . $file;
            
            if (file_exists($file_path)) {
                echo '<div class="check success">';
                echo '<span class="icon">✓</span>';
                echo '<strong>' . esc_html($description) . '</strong><br>';
                echo '<code>' . esc_html($file) . '</code> - ' . size_format(filesize($file_path));
                echo '</div>';
                $found_files[] = $file;
            } else {
                echo '<div class="check error">';
                echo '<span class="icon">✗</span>';
                echo '<strong>MISSING: ' . esc_html($description) . '</strong><br>';
                echo '<code>' . esc_html($file) . '</code>';
                echo '</div>';
                $missing_files[] = $file;
            }
        }
        ?>
        
        <h2>Directory Structure Check</h2>
        
        <?php
        $required_dirs = array(
            'includes' => 'Includes Directory',
            'assets' => 'Assets Directory',
            'assets/css' => 'CSS Directory',
            'assets/js' => 'JavaScript Directory',
            'languages' => 'Languages Directory'
        );
        
        foreach ($required_dirs as $dir => $description) {
            $dir_path = TDCP_DIAGNOSTIC_DIR . '/' . $dir;
            
            if (is_dir($dir_path)) {
                echo '<div class="check success">';
                echo '<span class="icon">✓</span>';
                echo '<strong>' . esc_html($description) . '</strong><br>';
                echo '<code>' . esc_html($dir) . '/</code>';
                echo '</div>';
            } else {
                echo '<div class="check error">';
                echo '<span class="icon">✗</span>';
                echo '<strong>MISSING: ' . esc_html($description) . '</strong><br>';
                echo '<code>' . esc_html($dir) . '/</code>';
                echo '</div>';
            }
        }
        ?>
        
        <h2>PHP Syntax Check</h2>
        
        <?php
        if (function_exists('exec')) {
            foreach ($found_files as $file) {
                if (pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
                    continue;
                }
                
                $file_path = TDCP_DIAGNOSTIC_DIR . '/' . $file;
                $output = array();
                $return_var = 0;
                
                exec("php -l " . escapeshellarg($file_path) . " 2>&1", $output, $return_var);
                
                if ($return_var === 0) {
                    echo '<div class="check success">';
                    echo '<span class="icon">✓</span>';
                    echo '<strong>Syntax OK:</strong> <code>' . esc_html($file) . '</code>';
                    echo '</div>';
                } else {
                    echo '<div class="check error">';
                    echo '<span class="icon">✗</span>';
                    echo '<strong>Syntax Error:</strong> <code>' . esc_html($file) . '</code><br>';
                    echo '<pre>' . esc_html(implode("\n", $output)) . '</pre>';
                    echo '</div>';
                }
            }
        } else {
            echo '<div class="check warning">';
            echo '<span class="icon">⚠</span>';
            echo '<strong>Cannot check PHP syntax</strong><br>';
            echo 'The <code>exec()</code> function is disabled on this server.';
            echo '</div>';
        }
        ?>
        
        <h2>PHP Version Check</h2>
        
        <?php
        $php_version = phpversion();
        $required_version = '7.4.0';
        
        if (version_compare($php_version, $required_version, '>=')) {
            echo '<div class="check success">';
            echo '<span class="icon">✓</span>';
            echo '<strong>PHP Version:</strong> ' . esc_html($php_version) . ' (Required: ' . $required_version . '+)';
            echo '</div>';
        } else {
            echo '<div class="check error">';
            echo '<span class="icon">✗</span>';
            echo '<strong>PHP Version Too Old:</strong> ' . esc_html($php_version) . '<br>';
            echo 'Required: PHP ' . $required_version . ' or higher';
            echo '</div>';
        }
        ?>
        
        <h2>Summary</h2>
        
        <?php
        if (empty($missing_files)) {
            echo '<div class="check success">';
            echo '<span class="icon">✓</span>';
            echo '<strong>All Required Files Present!</strong><br>';
            echo 'The plugin file structure is correct.';
            echo '</div>';
        } else {
            echo '<div class="check error">';
            echo '<span class="icon">✗</span>';
            echo '<strong>Missing Files Detected</strong><br>';
            echo 'The following files are missing:';
            echo '<ul>';
            foreach ($missing_files as $file) {
                echo '<li><code>' . esc_html($file) . '</code></li>';
            }
            echo '</ul>';
            echo '</div>';
        }
        ?>
        
        <h2>Manual File Check</h2>
        
        <div class="file-list">
            <h3>All Files in Plugin Directory:</h3>
            <ul>
            <?php
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(TDCP_DIAGNOSTIC_DIR, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $relative_path = str_replace(TDCP_DIAGNOSTIC_DIR . '/', '', $file->getPathname());
                    echo '<li>' . esc_html($relative_path) . '</li>';
                }
            }
            ?>
            </ul>
        </div>
        
        <h2>Next Steps</h2>
        
        <div class="check warning">
            <span class="icon">ℹ</span>
            <strong>How to Fix Issues:</strong>
            <ol>
                <li>Upload all missing files to their correct locations</li>
                <li>Ensure file permissions are correct (644 for files, 755 for directories)</li>
                <li>Check PHP error logs for specific error messages</li>
                <li>Try deactivating and reactivating the plugin</li>
                <li>Clear any caching plugins or server cache</li>
            </ol>
        </div>
        
        <div class="check warning">
            <span class="icon">🔒</span>
            <strong>Security Note:</strong><br>
            Delete this diagnostic file (<code>diagnostic-check.php</code>) after troubleshooting is complete.
        </div>
    </div>
</body>
</html>