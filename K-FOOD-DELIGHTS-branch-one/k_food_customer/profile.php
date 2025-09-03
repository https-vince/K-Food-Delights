<?php
require_once 'config.php';
require_once 'includes/auth.php';

// Require login for this page
requireLogin();

// Get current user data
$user = getCurrentUser($conn);
if (!$user) {
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - K-Food Delight</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/profile.css">
    <link rel="shortcut icon" href="../logo-tab-icon.ico" type="image/x-icon" />
</head>
<body>
    <!-- Include navigation -->
    <?php include 'includes/nav.php'; ?>

    <div class="profile-container">
        <div class="profile-header">
            <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Back to Home</a>
            <div class="profile-picture">
                <img src="uploads/profile/<?php echo htmlspecialchars($user['profile_picture']); ?>" alt="Profile Picture">
                <button class="change-picture-btn" onclick="document.getElementById('profilePicture').click()">
                    <i class="fas fa-camera"></i>
                </button>
                <input type="file" id="profilePicture" accept="image/*" style="display: none">
            </div>
            <h1><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h1>
        </div>

        <div class="profile-content">
            <div class="profile-section">
                <h2>Profile Information</h2>
                <form id="profileForm">
                    <div class="form-group">
                        <label for="firstName">First Name</label>
                        <input type="text" id="firstName" name="firstName" value="<?php echo htmlspecialchars($user['first_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="lastName">Last Name</label>
                        <input type="text" id="lastName" name="lastName" value="<?php echo htmlspecialchars($user['last_name']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="address">Address</label>
                        <textarea id="address" name="address"><?php echo htmlspecialchars($user['address']); ?></textarea>
                    </div>
                    <button type="submit" class="btn-primary">Update Profile</button>
                </form>
            </div>

            <div class="profile-section">
                <h2>Change Password</h2>
                <form id="passwordForm">
                    <div class="form-group">
                        <label for="currentPassword">Current Password</label>
                        <input type="password" id="currentPassword" name="currentPassword" required>
                    </div>
                    <div class="form-group">
                        <label for="newPassword">New Password</label>
                        <input type="password" id="newPassword" name="newPassword" required>
                        <div class="password-strength"></div>
                    </div>
                    <div class="form-group">
                        <label for="confirmPassword">Confirm New Password</label>
                        <input type="password" id="confirmPassword" name="confirmPassword" required>
                    </div>
                    <button type="submit" class="btn-primary">Change Password</button>
                </form>
            </div>

            <div class="profile-section danger-zone">
                <h2>Account Management</h2>
                <p>This action cannot be undone.</p>
                <button onclick="confirmDeleteAccount()" class="btn-danger">Delete Account</button>
            </div>
        </div>
    </div>

    <!-- Success/Error Message Toast -->
    <div id="toast" class="toast"></div>

    <script src="js/profile.js"></script>
</body>
</html>
