<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Define constants if not already defined
if (!defined('LOG_PATH')) {
    define('LOG_PATH', __DIR__ . '/../logs');
}

// Helper functions
function is_ajax_request() {
    return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

function json_response($data, $status = 200) {
    header('Content-Type: application/json');
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// Ensure admin privileges
if (!isAdmin()) {
    redirect('/login.php');
}

// Initialize maintenance class
class SystemMaintenance {
    private $conn;
    private $logPath;
    private $backupPath;
    
    public function __construct($conn) {
        $this->conn = $conn;
        $this->logPath = LOG_PATH;
        $this->backupPath = __DIR__ . '/../backups';
        
        // Create backup directory if it doesn't exist
        if (!file_exists($this->backupPath)) {
            mkdir($this->backupPath, 0755, true);
        }
    }
    
    // System Health Check
    public function checkSystemHealth() {
        $health = [
            'database' => $this->checkDatabaseHealth(),
            'disk_space' => $this->checkDiskSpace(),
            'permissions' => $this->checkPermissions(),
            'php_version' => $this->checkPHPVersion(),
            'extensions' => $this->checkRequiredExtensions()
        ];
        
        return $health;
    }
    
    // Database Health Check
    private function checkDatabaseHealth() {
        try {
            $result = $this->conn->query("SELECT 1");
            return [
                'status' => 'ok',
                'message' => 'Database connection is healthy'
            ];
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Database error: ' . $e->getMessage()
            ];
        }
    }
    
    // Disk Space Check
    private function checkDiskSpace() {
        $freeSpace = disk_free_space('/');
        $totalSpace = disk_total_space('/');
        $usedSpace = $totalSpace - $freeSpace;
        $usedPercentage = ($usedSpace / $totalSpace) * 100;
        
        return [
            'status' => $usedPercentage > 90 ? 'warning' : 'ok',
            'free_space' => $this->formatBytes($freeSpace),
            'total_space' => $this->formatBytes($totalSpace),
            'used_percentage' => round($usedPercentage, 2)
        ];
    }
    
    // Check Directory Permissions
    private function checkPermissions() {
        $directories = [
            LOG_PATH,
            UPLOAD_PATH,
            $this->backupPath
        ];
        
        $permissions = [];
        foreach ($directories as $dir) {
            $permissions[$dir] = [
                'exists' => file_exists($dir),
                'writable' => is_writable($dir)
            ];
        }
        
        return $permissions;
    }
    
    // Check PHP Version
    private function checkPHPVersion() {
        $requiredVersion = '7.4.0';
        return [
            'current' => PHP_VERSION,
            'required' => $requiredVersion,
            'status' => version_compare(PHP_VERSION, $requiredVersion, '>=') ? 'ok' : 'error'
        ];
    }
    
    // Check Required PHP Extensions
    private function checkRequiredExtensions() {
        $required = ['mysqli', 'json', 'gd', 'mbstring'];
        $status = [];
        
        foreach ($required as $ext) {
            $status[$ext] = extension_loaded($ext);
        }
        
        return $status;
    }
    
    // Create Database Backup
    public function createDatabaseBackup() {
        try {
            $filename = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
            $filepath = $this->backupPath . '/' . $filename;
            
            // Get all tables
            $tables = [];
            $result = $this->conn->query("SHOW TABLES");
            while ($row = $result->fetch_row()) {
                $tables[] = $row[0];
            }
            
            $return = '';
            
            // Generate backup file content
            foreach ($tables as $table) {
                $result = $this->conn->query("SELECT * FROM $table");
                $numFields = $result->field_count;
                
                $return .= "DROP TABLE IF EXISTS $table;";
                
                $row2 = $this->conn->query("SHOW CREATE TABLE $table")->fetch_row();
                $return .= "\n\n" . $row2[1] . ";\n\n";
                
                while ($row = $result->fetch_row()) {
                    $return .= "INSERT INTO $table VALUES(";
                    for ($j = 0; $j < $numFields; $j++) {
                        $row[$j] = addslashes($row[$j]);
                        $row[$j] = str_replace("\n", "\\n", $row[$j]);
                        if (isset($row[$j])) {
                            $return .= '"' . $row[$j] . '"';
                        } else {
                            $return .= '""';
                        }
                        if ($j < ($numFields - 1)) {
                            $return .= ',';
                        }
                    }
                    $return .= ");\n";
                }
                $return .= "\n\n";
            }
            
            // Save backup file
            file_put_contents($filepath, $return);
            
            return [
                'status' => 'success',
                'message' => 'Backup created successfully',
                'filename' => $filename
            ];
            
        } catch (Exception $e) {
            return [
                'status' => 'error',
                'message' => 'Backup failed: ' . $e->getMessage()
            ];
        }
    }
    
    // Format Bytes to Human Readable
    private function formatBytes($bytes) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        return round($bytes / (1024 ** $pow), 2) . ' ' . $units[$pow];
    }
    
    // Get Error Logs
    public function getErrorLogs($limit = 100) {
        $logFile = $this->logPath . '/error.log';
        if (!file_exists($logFile)) {
            return [];
        }
        
        $logs = array_slice(file($logFile), -$limit);
        $formatted = [];
        
        foreach ($logs as $log) {
            if (preg_match('/^\[(.*?)\] (.*)$/', $log, $matches)) {
                $formatted[] = [
                    'timestamp' => $matches[1],
                    'message' => $matches[2]
                ];
            }
        }
        
        return $formatted;
    }
}

// Handle AJAX requests
if (is_ajax_request()) {
    $maintenance = new SystemMaintenance($conn);
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'health_check':
            $health = $maintenance->checkSystemHealth();
            json_response(['success' => true, 'data' => $health]);
            break;
            
        case 'create_backup':
            $result = $maintenance->createDatabaseBackup();
            json_response(['success' => $result['status'] === 'success', 'data' => $result]);
            break;
            
        case 'get_logs':
            $logs = $maintenance->getErrorLogs();
            json_response(['success' => true, 'data' => $logs]);
            break;
            
        default:
            json_response(['success' => false, 'message' => 'Invalid action'], 400);
    }
}
?>
