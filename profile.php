<?php
require_once 'includes/header.php';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    if (!empty($fullname) && !empty($email)) {
        $upd = $pdo->prepare("UPDATE users SET fullname = ?, email = ? WHERE id = ?");
        $upd->execute([$fullname, $email, $_SESSION['user_id']]);
        $_SESSION['fullname'] = $fullname;
        $success = "Profile updated.";
        // Refresh user data
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
    }
}
?>
<div class="container-fluid">
    <h2>My Profile</h2>
    <?php if(isset($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <div class="card" style="max-width: 500px;">
        <div class="card-body">
            <form method="post">
                <div class="mb-3">
                    <label>Full Name</label>
                    <input type="text" name="fullname" class="form-control" value="<?= htmlspecialchars($user['fullname']) ?>" required>
                </div>
                <div class="mb-3">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                <div class="mb-3">
                    <label>Role</label>
                    <input type="text" class="form-control" value="<?= ucfirst($user['role']) ?>" disabled>
                </div>
                <button type="submit" name="update_profile" class="btn btn-primary">Update Profile</button>
                <a href="change_password.php" class="btn btn-secondary">Change Password</a>
            </form>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>