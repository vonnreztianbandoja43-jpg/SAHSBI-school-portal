<?php
require_once 'config/db.php';
require_once 'config/auth.php';
requireLogin();

$page_title = 'Profile';
$message = '';

$admin_id = $_SESSION['admin_id'];
$stmt = $conn->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($full_name) {
        $conn->prepare("UPDATE admins SET full_name = ?, email = ? WHERE id = ?")->bind_param('ssi', $full_name, $email, $admin_id)->execute();
        
        if ($new_password) {
            if ($new_password === $confirm_password && strlen($new_password) >= 6) {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                $conn->prepare("UPDATE admins SET password = ? WHERE id = ?")->bind_param('si', $hash, $admin_id)->execute();
                $message = 'Profile and password updated.';
            } else {
                $message = 'Passwords do not match or are too short (min 6 chars).';
            }
        } else {
            $message = 'Profile updated successfully.';
        }
        $admin = $conn->query("SELECT * FROM admins WHERE id = $admin_id")->fetch_assoc();
        $_SESSION['admin_name'] = $admin['full_name'];
    }
}

require_once 'includes/header.php';
?>

        <main class="main-content">
            <div class="page-header">
                <h1>Profile</h1>
                <p>Manage your admin account</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success mb-2"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <div class="card" style="max-width: 500px;">
                <div class="card-title">Account Details</div>
                <form method="POST">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" value="<?= htmlspecialchars($admin['username']) ?>" disabled style="background:#f3f4f6;cursor:not-allowed;">
                    </div>
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" value="<?= htmlspecialchars($admin['full_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($admin['email'] ?? '') ?>">
                    </div>
                    <div class="form-group mt-1">
                        <label>New Password (leave blank to keep)</label>
                        <input type="password" name="new_password" placeholder="Min 6 characters">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" placeholder="Repeat new password">
                    </div>
                    <button type="submit" class="btn btn-primary">Update Profile</button>
                </form>
            </div>
        </main>

<?php require_once 'includes/footer.php'; ?>
