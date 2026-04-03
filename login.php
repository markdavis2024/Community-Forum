<?php
// login.php
require_once 'includes/config.php';
startSession();
if (auth()) { header('Location: '.BASE_URL.'/index.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id  = trim($_POST['identifier'] ?? '');
    $pw  = $_POST['password'] ?? '';
    if (!$id || !$pw) {
        $errors[] = 'Please fill in all fields.';
    } else {
        $st = db()->prepare("SELECT * FROM users WHERE email=? OR username=?");
        $st->execute([$id, $id]);
        $u = $st->fetch();
        if ($u && password_verify($pw, $u['password_hash'])) {
            $_SESSION['user'] = $u;
            flashSet('success', 'Welcome back, '.$u['username'].'!');
            header('Location: '.BASE_URL.'/index.php'); exit;
        }
        $errors[] = 'Invalid email/username or password.';
    }
}
$pageTitle = 'Sign In';
require_once 'includes/header.php';
?>

<div class="auth-outer">
  <div class="auth-box anim-1">
    <div class="auth-top">
      <div class="auth-logo-box">NF</div>
      <div class="auth-title">Welcome Back</div>
      <div class="auth-subtitle">Sign in to your NexusForum account</div>
    </div>
    <div class="auth-mid">
      <?php if ($errors): ?>
        <div style="display:flex;align-items:center;gap:.6rem;background:var(--red-bg);color:var(--red);border:1px solid var(--red-border);border-radius:var(--r6);padding:.8rem 1rem;margin-bottom:1.25rem;font-size:.875rem;font-weight:600;">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          <?= e($errors[0]) ?>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <div class="form-group">
          <label class="form-label">Email or Username</label>
          <input type="text" name="identifier" class="form-control <?= $errors?'is-error':'' ?>"
                 value="<?= e($_POST['identifier']??'') ?>"
                 placeholder="you@example.com" autocomplete="username">
        </div>
        <div class="form-group">
          <label class="form-label" style="display:flex;justify-content:space-between;align-items:center">
            Password
            <a href="#" style="font-size:.8rem;font-weight:600">Forgot password?</a>
          </label>
          <input type="password" name="password" class="form-control <?= $errors?'is-error':'' ?>"
                 placeholder="••••••••" autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg" style="margin-top:.25rem">
          Sign In &rarr;
        </button>
      </form>

      <div class="auth-sep">Demo credentials</div>
      <div class="demo-box">
        <strong>Username:</strong> <code>markdavis</code> &nbsp;
        <strong>Password:</strong> <code>password</code>
        <div style="margin-top:.5rem;font-size:.75rem;color:var(--n400)">
          Or <a href="register.php">register a new account</a> to start fresh.
        </div>
      </div>
    </div>
    <div class="auth-foot">
      Don't have an account? <a href="register.php">Create one free &rarr;</a>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
