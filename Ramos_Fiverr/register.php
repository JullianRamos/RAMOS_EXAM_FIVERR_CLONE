<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';
    $result = register($username, $password, $role);
    if ($result === true) {
        header('Location: index.php');
        exit;
    } else {
        $error = $result;
    }
}
render_header('Register');
?>
<div class="card" style="max-width:400px;margin:40px auto;">
  <h2>Register</h2>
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
    <div class="row" style="margin-bottom:10px;">
      <label for="role" style="width:110px;">Role</label>
      <select id="role" name="role" required>
        <option value="">-- Select Role --</option>
        <option value="fiverr_administrator">Fiverr Administrator</option>
        <option value="freelancer">Freelancer</option>
      </select>
    </div>
    <div class="row" style="justify-content:flex-end;">
      <button class="btn" type="submit">Register</button>
    </div>
    <div class="muted" style="margin-top:10px;">Already have an account? <a href="login.php">Login here</a></div>
  </form>
</div>
<?php render_footer(); ?>
