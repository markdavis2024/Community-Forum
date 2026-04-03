<?php
// profile-edit.php
require_once 'includes/config.php';
requireLogin();
$user   = auth();
$errors = [];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $bio      = trim($_POST['bio']       ?? '');
    $email    = trim($_POST['email']     ?? '');
    $newPw    = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm']      ?? '';
    $avatar   = $user['avatar'];

    // Avatar upload
    if (!empty($_FILES['avatar']['name'])) {
        $mime = mime_content_type($_FILES['avatar']['tmp_name']);
        if (!in_array($mime,['image/jpeg','image/png','image/gif','image/webp'])) {
            $errors[]='Avatar must be JPG, PNG, GIF, or WebP.';
        } elseif ($_FILES['avatar']['size']>2*1024*1024) {
            $errors[]='Avatar must be under 2MB.';
        } else {
            $ext    = pathinfo($_FILES['avatar']['name'],PATHINFO_EXTENSION);
            $fname  = 'av_'.$user['id'].'_'.time().'.'.$ext;
            if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR,0777,true);
            if (move_uploaded_file($_FILES['avatar']['tmp_name'],UPLOAD_DIR.$fname)) {
                if ($user['avatar']&&file_exists(UPLOAD_DIR.$user['avatar'])) unlink(UPLOAD_DIR.$user['avatar']);
                $avatar = $fname;
            } else $errors[]='Upload failed.';
        }
    }
    if ($email && !filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Invalid email address.';
    if ($newPw && strlen($newPw)<8) $errors[]='Password must be at least 8 characters.';
    if ($newPw && $newPw!==$confirm)  $errors[]='Passwords do not match.';

    if (empty($errors)) {
        $hash     = $newPw ? password_hash($newPw,PASSWORD_BCRYPT,['cost'=>12]) : $user['password_hash'];
        $emailVal = $email ?: $user['email'];
        db()->prepare("UPDATE users SET full_name=?,bio=?,email=?,password_hash=?,avatar=? WHERE id=?")
           ->execute([$fullName,$bio,$emailVal,$hash,$avatar,$user['id']]);
        $st = db()->prepare("SELECT * FROM users WHERE id=?"); $st->execute([$user['id']]);
        $_SESSION['user'] = $st->fetch();
        $user = auth();
        flashSet('success','Profile updated successfully!');
        header('Location: '.BASE_URL.'/profile.php?id='.$user['id']); exit;
    }
}
$pageTitle = 'Edit Profile';
require_once 'includes/header.php';
?>
<div class="breadcrumb anim-1">
  <a href="index.php">Home</a><span class="breadcrumb-sep">›</span>
  <a href="profile.php?id=<?= $user['id'] ?>">Profile</a><span class="breadcrumb-sep">›</span><span>Edit</span>
</div>
<div class="two-col">
  <div>
    <div class="section-hd anim-1"><div class="section-title">Edit Your Profile</div></div>
    <div class="card anim-2">
      <div class="card-header"><span class="card-heading">Profile Information</span></div>
      <div class="card-body">
        <?php if($errors): ?><div style="background:var(--red-bg);color:var(--red);border:1px solid var(--red-border);border-radius:var(--r6);padding:.8rem 1rem;margin-bottom:1.25rem;font-size:.875rem;font-weight:600"><?= e($errors[0]) ?></div><?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
          <!-- Avatar -->
          <div class="form-group">
            <label class="form-label">Profile Photo</label>
            <div style="display:flex;align-items:center;gap:1.25rem">
              <img src="<?= avatarUrl($user['avatar'],$user['username']) ?>" id="avPrev" style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:3px solid var(--blue-100)">
              <div>
                <input type="file" name="avatar" id="avFile" accept="image/*" style="display:none" onchange="prevAv(this)">
                <button type="button" onclick="avFile.click()" class="btn btn-ghost btn-sm">📷 Upload Photo</button>
                <div class="form-hint" style="margin-top:.3rem">JPG, PNG, WebP — max 2MB</div>
              </div>
            </div>
          </div>
          <!-- Name/Email -->
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">Username</label>
              <input type="text" class="form-control" value="<?= e($user['username']) ?>" disabled style="background:var(--n30);color:var(--n400)">
              <div class="form-hint">Cannot be changed.</div>
            </div>
            <div class="form-group">
              <label class="form-label">Full Name</label>
              <input type="text" name="full_name" class="form-control" value="<?= e($user['full_name']??'') ?>" placeholder="Your full name">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" value="<?= e($user['email']) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Bio</label>
            <textarea name="bio" rows="4" class="form-control" placeholder="Tell the community about yourself…"><?= e($user['bio']??'') ?></textarea>
          </div>
          <hr style="border:none;border-top:1px solid var(--n50);margin:1.5rem 0">
          <div style="font-weight:700;color:var(--n700);margin-bottom:1rem">Change Password <span style="font-weight:400;font-size:.82rem;color:var(--n400)">(leave blank to keep current)</span></div>
          <div class="form-row">
            <div class="form-group">
              <label class="form-label">New Password</label>
              <input type="password" name="new_password" class="form-control" placeholder="Min. 8 characters">
            </div>
            <div class="form-group">
              <label class="form-label">Confirm Password</label>
              <input type="password" name="confirm" class="form-control" placeholder="Repeat new password">
            </div>
          </div>
          <div style="display:flex;gap:.75rem;justify-content:flex-end;padding-top:.75rem;border-top:1px solid var(--n50)">
            <a href="profile.php?id=<?= $user['id'] ?>" class="btn btn-ghost">Cancel</a>
            <button type="submit" class="btn btn-primary btn-lg">Save Changes ✓</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <aside class="sidebar anim-2">
    <div class="sb-card" style="text-align:center;padding:1.5rem 1rem">
      <img src="<?= avatarUrl($user['avatar'],$user['username']) ?>" id="sideAvPrev" class="av-xl" style="margin:0 auto .85rem">
      <div style="font-weight:800;font-size:1.05rem;color:var(--n900)"><?= e($user['username']) ?></div>
      <div style="font-size:.84rem;color:var(--n400);margin:.25rem 0"><?= e($user['email']) ?></div>
      <div style="color:var(--blue-800);font-weight:700;font-size:.85rem">⭐ <?= $user['reputation'] ?> reputation</div>
    </div>
    <a href="profile.php?id=<?= $user['id'] ?>" class="btn btn-ghost btn-full">View Public Profile</a>
  </aside>
</div>
<script>
function prevAv(input){
  if(input.files&&input.files[0]){
    const r=new FileReader();
    r.onload=e=>{
      document.getElementById('avPrev').src=e.target.result;
      document.getElementById('sideAvPrev').src=e.target.result;
    };
    r.readAsDataURL(input.files[0]);
  }
}
</script>
<?php require_once 'includes/footer.php'; ?>
