<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireAdminLogin();

if (!hasPermission('manage_system')) {
    header('Location: ../dashboard.php');
    exit();
}

$admin = getCurrentAdmin();
$pageTitle = "Maintenance Settings";
$currentModule = "maintenance";

// Include the common header
include '../includes/header_common.php';
?>
<body>
    <div class="admin-container">
        <!-- Include sidebar -->
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <!-- Include header -->
            <?php include '../includes/header.php'; ?>
            
            <div class="content-wrapper">
                <div class="content-header">
                    <h1>System Maintenance</h1>
                </div>
                
                <div class="content-body">
                    <!-- System Status -->
                    <div class="card">
                        <div class="card-header">
                            <h2>System Status</h2>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label>Current Status:</label>
                                <div class="toggle-switch">
                                    <input type="checkbox" id="systemStatus" class="toggle-input">
                                    <label for="systemStatus" class="toggle-label"></label>
                                </div>
                                <span id="statusText">System is operational</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Maintenance Message -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h2>Maintenance Message</h2>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label for="maintenanceMessage">Message to display during maintenance:</label>
                                <textarea id="maintenanceMessage" class="form-control" rows="4"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Maintenance Schedule -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h2>Maintenance Schedule</h2>
                        </div>
                        <div class="card-body">
                            <div class="schedule-form">
                                <div class="form-group">
                                    <label for="startDate">Start Date & Time:</label>
                                    <input type="datetime-local" id="startDate" class="form-control">
                                </div>
                                
                                <div class="form-group">
                                    <label for="endDate">End Date & Time:</label>
                                    <input type="datetime-local" id="endDate" class="form-control">
                                </div>
                                
                                <div class="form-group">
                                    <label for="maintenanceType">Type:</label>
                                    <select id="maintenanceType" class="form-control">
                                        <option value="planned">Planned Maintenance</option>
                                        <option value="emergency">Emergency Maintenance</option>
                                        <option value="update">System Update</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="schedule-list mt-4">
                                <h3>Upcoming Maintenance</h3>
                                <div id="scheduleList" class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Start Time</th>
                                                <th>End Time</th>
                                                <th>Type</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <!-- Will be populated by JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Save Changes -->
                    <div class="form-actions mt-4">
                        <button type="button" id="saveChanges" class="btn btn-primary">Save Changes</button>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Success Modal -->
    <div class="modal" id="successModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Success</h2>
                <button type="button" class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <p>Maintenance settings have been updated successfully.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary close-modal">OK</button>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/js/all.min.js"></script>
    <script src="../js/admin_script.js"></script>
    <script>
        // Maintenance Settings JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            // Load current settings
            loadMaintenanceSettings();
            
            // Initialize event listeners
            document.getElementById('systemStatus').addEventListener('change', updateStatusText);
            document.getElementById('saveChanges').addEventListener('click', saveMaintenanceSettings);
            
            // Initialize close modal buttons
            document.querySelectorAll('.close-modal').forEach(button => {
                button.addEventListener('click', () => {
                    document.getElementById('successModal').style.display = 'none';
                });
            });
        });
        
        // Load current maintenance settings
        async function loadMaintenanceSettings() {
            try {
                const response = await fetch('../api/maintenance.php');
                const data = await response.json();
                
                // Update form with current settings
                document.getElementById('systemStatus').checked = 
                    data.system_status?.value === 'maintenance';
                document.getElementById('maintenanceMessage').value = 
                    data.maintenance_message?.value || '';
                
                updateStatusText();
                
                // Load maintenance schedule if exists
                if (data.maintenance_schedule?.value) {
                    const schedule = JSON.parse(data.maintenance_schedule.value);
                    updateScheduleList(schedule);
                }
                
            } catch (error) {
                console.error('Error loading maintenance settings:', error);
                showErrorMessage('Failed to load maintenance settings');
            }
        }
        
        // Update system status text
        function updateStatusText() {
            const statusText = document.getElementById('statusText');
            const isMaintenanceMode = document.getElementById('systemStatus').checked;
            
            statusText.textContent = isMaintenanceMode ? 
                'System is in maintenance mode' : 
                'System is operational';
            statusText.className = isMaintenanceMode ? 'text-warning' : 'text-success';
        }
        
        // Save maintenance settings
        async function saveMaintenanceSettings() {
            const settings = {
                system_status: document.getElementById('systemStatus').checked ? 'maintenance' : 'operational',
                maintenance_message: document.getElementById('maintenanceMessage').value,
                maintenance_schedule: {
                    startDate: document.getElementById('startDate').value,
                    endDate: document.getElementById('endDate').value,
                    type: document.getElementById('maintenanceType').value
                }
            };
            
            try {
                const response = await fetch('../api/maintenance.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(settings)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    document.getElementById('successModal').style.display = 'block';
                } else {
                    throw new Error(data.message || 'Failed to update settings');
                }
                
            } catch (error) {
                console.error('Error saving maintenance settings:', error);
                showErrorMessage('Failed to save maintenance settings');
            }
        }
        
        // Update schedule list
        function updateScheduleList(schedule) {
            const tbody = document.querySelector('#scheduleList tbody');
            tbody.innerHTML = schedule.map(item => `
                <tr>
                    <td>${formatDateTime(item.startDate)}</td>
                    <td>${formatDateTime(item.endDate)}</td>
                    <td>${item.type}</td>
                    <td>${getScheduleStatus(item)}</td>
                    <td>
                        <button class="btn btn-sm btn-danger" onclick="deleteSchedule('${item.id}')">
                            Delete
                        </button>
                    </td>
                </tr>
            `).join('');
        }
        
        // Format date and time
        function formatDateTime(dateString) {
            return new Date(dateString).toLocaleString();
        }
        
        // Get schedule status
        function getScheduleStatus(schedule) {
            const now = new Date();
            const start = new Date(schedule.startDate);
            const end = new Date(schedule.endDate);
            
            if (now < start) return 'Scheduled';
            if (now >= start && now <= end) return 'In Progress';
            return 'Completed';
        }
        
        // Delete schedule
        async function deleteSchedule(scheduleId) {
            if (!confirm('Are you sure you want to delete this schedule?')) {
                return;
            }
            
            try {
                const response = await fetch(`../api/maintenance.php`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ scheduleId })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    loadMaintenanceSettings();
                } else {
                    throw new Error(data.message || 'Failed to delete schedule');
                }
                
            } catch (error) {
                console.error('Error deleting schedule:', error);
                showErrorMessage('Failed to delete maintenance schedule');
            }
        }
        
        // Show error message
        function showErrorMessage(message) {
            // Implementation depends on your UI design
            alert(message);
        }
    </script>
</body>
</html>
