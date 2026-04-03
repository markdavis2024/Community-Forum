<?php
// new-thread.php
require_once 'includes/config.php';
requireLogin();
$user = auth();
$cats = allCategories();
$preCat = $_GET['category'] ?? '';

$errors = [];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $title = trim($_POST['title'] ?? '');
    $body  = trim($_POST['body']  ?? '');
    $catId = (int)($_POST['cat_id'] ?? 0);
    if (strlen($title)<5)   $errors[]='Title must be at least 5 characters.';
    if (strlen($title)>200) $errors[]='Title cannot exceed 200 characters.';
    if (strlen($body)<10)   $errors[]='Content must be at least 10 characters.';
    if (!$catId)            $errors[]='Please select a category.';
    if (empty($errors)) {
        $st = db()->prepare("INSERT INTO threads (user_id,category_id,title,body) VALUES(?,?,?,?)");
        $st->execute([$user['id'],$catId,$title,$body]);
        $nid = db()->lastInsertId();
        db()->prepare("UPDATE users SET reputation=reputation+5 WHERE id=?")->execute([$user['id']]);
        flashSet('success','Thread published successfully!');
        header("Location: ".BASE_URL."/thread.php?id=$nid"); exit;
    }
}
$pageTitle = 'New Thread';
require_once 'includes/header.php';
?>
<div class="breadcrumb anim-1">
  <a href="index.php">Home</a><span class="breadcrumb-sep">›</span>
  <a href="threads.php">Discussions</a><span class="breadcrumb-sep">›</span><span>New Thread</span>
</div>
<div class="two-col">
  <div>
    <div class="section-hd anim-1"><div><div class="section-title">Start a New Discussion</div><div class="section-sub">Share your thoughts with the community</div></div></div>
    <div class="card anim-2">
      <div class="card-header"><span class="card-heading">Thread Details</span><span style="font-size:.8rem;color:var(--n400)">Fields marked <span class="required">*</span> are required</span></div>
      <div class="card-body">
        <?php if($errors): ?><div style="background:var(--red-bg);color:var(--red);border:1px solid var(--red-border);border-radius:var(--r6);padding:.8rem 1rem;margin-bottom:1.25rem;font-size:.875rem;font-weight:600"><?= e($errors[0]) ?></div><?php endif; ?>
        <form method="POST">
          <div class="form-group">
            <label class="form-label">Category <span class="required">*</span></label>
            <select name="cat_id" class="form-control" required>
              <option value="">— Select a category —</option>
              <?php foreach($cats as $c): ?>
              <option value="<?= $c['id'] ?>" <?= (($_POST['cat_id']??'')==$c['id']||$preCat===$c['slug'])?'selected':'' ?>><?= e($c['icon']) ?> <?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label" style="display:flex;justify-content:space-between">Thread Title <span class="required">*</span><span id="tc" style="font-weight:400;color:var(--n300);font-size:.8rem">0/200</span></label>
            <input type="text" id="ti" name="title" class="form-control" value="<?= e($_POST['title']??'') ?>" placeholder="What is your discussion about? Be specific." maxlength="200" required>
            <div class="form-hint">A clear title helps others find and engage with your post.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Content <span class="required">*</span></label>
            <textarea name="body" rows="10" class="form-control" placeholder="Write your post here…&#10;&#10;Be detailed, respectful, and constructive." required><?= e($_POST['body']??'') ?></textarea>
          </div>
          <div style="display:flex;gap:.75rem;justify-content:flex-end;padding-top:.75rem;border-top:1px solid var(--n50)">
            <a href="threads.php" class="btn btn-ghost">Cancel</a>
            <button type="submit" class="btn btn-primary btn-lg">Publish Thread &rarr;</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <aside class="sidebar anim-2">
    <div class="sb-card">
      <div class="sb-head">Posting Guidelines</div>
      <div style="padding:1rem;font-size:.85rem;color:var(--n600);line-height:1.8">
        <div>✅ <b>Be respectful</b> to everyone</div>
        <div>✅ <b>Stay on topic</b> for the category</div>
        <div>✅ <b>Be specific</b> — clear titles get more responses</div>
        <div>✅ <b>Search first</b> — avoid duplicates</div>
        <div>❌ <b>No spam</b> or self-promotion</div>
      </div>
    </div>
    <div class="sb-card">
      <div class="sb-head">Your Stats</div>
      <div style="padding:1rem;text-align:center">
        <img src="<?= avatarUrl($user['avatar'],$user['username']) ?>" class="av-xl" style="margin:0 auto .75rem">
        <div style="font-weight:800;color:var(--n800)"><?= e($user['username']) ?></div>
        <div style="font-size:.82rem;color:var(--n400)">⭐ <?= $user['reputation'] ?> reputation</div>
      </div>
    </div>
  </aside>
</div>
<script>
const ti=document.getElementById('ti'),tc=document.getElementById('tc');
function upd(){const l=ti.value.length;tc.textContent=l+'/200';tc.style.color=l>180?'var(--red)':'var(--n300)';}
ti.addEventListener('input',upd); upd();
</script>
<?php require_once 'includes/footer.php'; ?>
