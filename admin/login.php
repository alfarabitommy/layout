<?php
require_once __DIR__ . '/../includes/security.php';
secure_session_start();
?>
<!DOCTYPE html>
<html>
<head><title>Admin Login</title></head>
<body>
    <h2>Admin Login</h2>
    <form action="login_process.php" method="post">
        <?php echo csrf_field(); ?>
        <input type="text" name="username" placeholder="Username" required><br>
        <input type="password" name="password" placeholder="Password" required><br>
        <button type="submit">Login</button>
    </form>
    <?php if (isset($_GET['error'])): ?><p style="color:red;">Username atau password salah.</p><?php endif; ?>
</body>
</html>
