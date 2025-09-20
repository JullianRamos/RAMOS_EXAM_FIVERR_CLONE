<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (login($username, $password)) {
        header('Location: index.php');
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}
render_header('Login');
?>
<div class="card" style="max-width:400px;margin:40px auto;">
  <h2>Login</h2>
  <?php if ($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
  <form method="post">
    <div class="row" style="margin-bottom:10px;">
      <label for="username" style="width:110px;">Username</label>
      <input type="text" id="username" name="username" required autofocus />
    </div>
    <div class="row" style="margin-bottom:10px;">
      <label for="password" style="width:110px;">Password</label>
      <input type="password" id="password" name="password" required />
    </div>
    <div class="row" style="justify-content:flex-end;">
      <button class="btn" type="submit">Login</button>
    </div>
    <div class="muted" style="margin-top:10px;">No account? <a href="register.php">Register here</a></div>
  </form>
</div>
<?php render_footer(); ?>
