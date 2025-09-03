<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Ensure admin privileges
if (!isAdmin()) {
    redirect('/login.php');
}

$pageTitle = "System Maintenance";
include '../includes/header.php';
?>

<div class="maintenance-dashboard">
    <div class="container">
        <h1>System Maintenance</h1>
        
        <!-- System Health Section -->
        <section class="card" id="health-check">
            <h2>System Health</h2>
            <div class="health-status">
                <div class="loading">Loading system status...</div>
                <div class="health-grid" style="display: none;">
                    <!-- Filled by JavaScript -->
                </div>
            </div>
            <button class="btn btn-primary" onclick="refreshHealthCheck()">
                Refresh Status
            </button>
        </section>
        
        <!-- Backup Section -->
        <section class="card" id="backup">
            <h2>Database Backup</h2>
            <div class="backup-status">
                <button class="btn btn-primary" onclick="createBackup()">
                    Create New Backup
                </button>
                <div id="backup-result"></div>
            </div>
        </section>
        
        <!-- Error Logs Section -->
        <section class="card" id="error-logs">
            <h2>Error Logs</h2>
            <div class="log-viewer">
                <div class="log-entries">
                    <!-- Filled by JavaScript -->
                </div>
                <button class="btn btn-secondary" onclick="refreshLogs()">
                    Refresh Logs
                </button>
            </div>
        </section>
    </div>
</div>

<script>
// System Health Check
async function refreshHealthCheck() {
    try {
        const response = await fetch('maintenance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'action=health_check'
        });
        
        const data = await response.json();
        if (data.success) {
            displayHealthStatus(data.data);
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        showError('Failed to check system health: ' + error.message);
    }
}

function displayHealthStatus(health) {
    const grid = document.querySelector('.health-grid');
    grid.innerHTML = '';
    
    // Database Status
    const dbStatus = health.database;
    grid.innerHTML += `
        <div class="health-item ${dbStatus.status}">
            <h3>Database</h3>
            <p>${dbStatus.message}</p>
        </div>
    `;
    
    // Disk Space
    const diskStatus = health.disk_space;
    grid.innerHTML += `
        <div class="health-item ${diskStatus.status}">
            <h3>Disk Space</h3>
            <p>Used: ${diskStatus.used_percentage}%</p>
            <p>Free: ${diskStatus.free_space}</p>
        </div>
    `;
    
    // PHP Version
    const phpStatus = health.php_version;
    grid.innerHTML += `
        <div class="health-item ${phpStatus.status}">
            <h3>PHP Version</h3>
            <p>Current: ${phpStatus.current}</p>
            <p>Required: ${phpStatus.required}</p>
        </div>
    `;
    
    document.querySelector('.loading').style.display = 'none';
    grid.style.display = 'grid';
}

// Database Backup
async function createBackup() {
    const button = document.querySelector('#backup button');
    button.disabled = true;
    button.textContent = 'Creating Backup...';
    
    try {
        const response = await fetch('maintenance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'action=create_backup'
        });
        
        const data = await response.json();
        if (data.success) {
            document.getElementById('backup-result').innerHTML = `
                <div class="alert alert-success">
                    ${data.data.message}<br>
                    Filename: ${data.data.filename}
                </div>
            `;
        } else {
            throw new Error(data.data.message);
        }
    } catch (error) {
        document.getElementById('backup-result').innerHTML = `
            <div class="alert alert-danger">
                ${error.message}
            </div>
        `;
    } finally {
        button.disabled = false;
        button.textContent = 'Create New Backup';
    }
}

// Error Logs
async function refreshLogs() {
    try {
        const response = await fetch('maintenance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'action=get_logs'
        });
        
        const data = await response.json();
        if (data.success) {
            displayLogs(data.data);
        } else {
            throw new Error(data.message);
        }
    } catch (error) {
        showError('Failed to fetch logs: ' + error.message);
    }
}

function displayLogs(logs) {
    const container = document.querySelector('.log-entries');
    container.innerHTML = logs.length ? '' : '<p>No logs found.</p>';
    
    logs.forEach(log => {
        container.innerHTML += `
            <div class="log-entry">
                <span class="log-timestamp">${log.timestamp}</span>
                <span class="log-message">${log.message}</span>
            </div>
        `;
    });
}

function showError(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-danger';
    alertDiv.textContent = message;
    
    document.querySelector('.container').prepend(alertDiv);
    setTimeout(() => alertDiv.remove(), 5000);
}

// Initial load
refreshHealthCheck();
refreshLogs();
</script>

<style>
.maintenance-dashboard {
    padding: var(--spacing-lg);
}

.card {
    background: var(--white);
    border-radius: var(--border-radius);
    padding: var(--spacing-lg);
    margin-bottom: var(--spacing-lg);
    box-shadow: var(--shadow);
}

.health-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: var(--spacing-md);
    margin: var(--spacing-md) 0;
}

.health-item {
    padding: var(--spacing-md);
    border-radius: var(--border-radius);
    background: var(--background-light);
}

.health-item.ok { border-left: 4px solid var(--success-color); }
.health-item.warning { border-left: 4px solid var(--warning-color); }
.health-item.error { border-left: 4px solid var(--error-color); }

.log-viewer {
    max-height: 400px;
    overflow-y: auto;
}

.log-entry {
    padding: var(--spacing-sm);
    border-bottom: 1px solid var(--border-color);
}

.log-timestamp {
    color: var(--text-muted);
    margin-right: var(--spacing-sm);
}

@media (max-width: 768px) {
    .maintenance-dashboard {
        padding: var(--spacing-md);
    }
    
    .health-grid {
        grid-template-columns: 1fr;
    }
    
    .card {
        padding: var(--spacing-md);
    }
}
</style>

<?php include '../includes/footer.php'; ?>
