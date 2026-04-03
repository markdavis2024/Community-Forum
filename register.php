<?php
// register.php
require_once 'includes/config.php';
startSession();
if (auth()) { header('Location: '.BASE_URL.'/index.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username']  ?? '');
    $email     = trim($_POST['email']     ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $pw        = $_POST['password']  ?? '';
    $pw2       = $_POST['password2'] ?? '';

    if (!$username || !$email || !$pw || !$pw2) $errors[] = 'All fields are required.';
    elseif (!preg_match('/^[a-z0-9_]{3,30}$/i', $username)) $errors[] = 'Username: 3-30 chars, letters/digits/underscore only.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    elseif (strlen($pw) < 8) $errors[] = 'Password must be at least 8 characters.';
    elseif ($pw !== $pw2) $errors[] = 'Passwords do not match.';
    else {
        $st = db()->prepare("SELECT id FROM users WHERE username=? OR email=?");
        $st->execute([$username, $email]);
        if ($st->fetch()) $errors[] = 'That username or email is already taken.';
        else {
            $hash = password_hash($pw, PASSWORD_BCRYPT, ['cost'=>12]);
            db()->prepare("INSERT INTO users (username,email,full_name,password_hash) VALUES(?,?,?,?)")
               ->execute([$username, $email, $full_name, $hash]);
            $uid = db()->lastInsertId();
            $st2 = db()->prepare("SELECT * FROM users WHERE id=?"); $st2->execute([$uid]);
            $_SESSION['user'] = $st2->fetch();
            flashSet('success', 'Account created! Welcome to NexusForum.');
            header('Location: '.BASE_URL.'/index.php'); exit;
        }
    }
}
$pageTitle = 'Create Account';
require_once 'includes/header.php';
?>

<div class="auth-outer">
  <div class="auth-box anim-1" style="max-width:500px">
    <div class="auth-top">
      <div class="auth-logo-box">NF</div>
      <div class="auth-title">Create Your Account</div>
      <div class="auth-subtitle">Join the NexusForum community for free</div>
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
          <label class="form-label">Full Name</label>
          <input type="text" name="full_name" class="form-control" value="<?= e($_POST['full_name']??'') ?>" placeholder="NGWA Prince Mark Davis">
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Username <span class="required">*</span></label>
            <input type="text" name="username" class="form-control" value="<?= e($_POST['username']??'') ?>" placeholder="markdavis" required>
          </div>
          <div class="form-group">
            <label class="form-label">Email <span class="required">*</span></label>
            <input type="email" name="email" class="form-control" value="<?= e($_POST['email']??'') ?>" placeholder="you@email.com" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Password <span class="required">*</span></label>
            <input type="password" name="password" class="form-control" placeholder="Min. 8 characters" required>
          </div>
          <div class="form-group">
            <label class="form-label">Confirm Password <span class="required">*</span></label>
            <input type="password" name="password2" class="form-control" placeholder="Repeat password" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-full btn-lg">Create Account &rarr;</button>
      </form>
    </div>
    <div class="auth-foot">Already have an account? <a href="login.php">Sign in &rarr;</a></div>
  </div>
</div>
<?php require_once 'includes/footer.php'; ?>
