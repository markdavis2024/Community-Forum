<?php
// edit-thread.php
require_once 'includes/config.php';
requireLogin();
$user = auth();
$tid  = (int)($_GET['id'] ?? 0);

$st = db()->prepare("SELECT * FROM threads WHERE id=?"); $st->execute([$tid]);
$thread = $st->fetch();
if (!$thread||($thread['user_id']!=$user['id']&&!in_array($user['role'],['admin','moderator']))) {
    header('Location: '.BASE_URL.'/threads.php'); exit;
}
$cats = allCategories();
$errors = [];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $title = trim($_POST['title'] ?? '');
    $body  = trim($_POST['body']  ?? '');
    $catId = (int)($_POST['cat_id'] ?? 0);
    if (strlen($title)<5)  $errors[]='Title must be at least 5 characters.';
    if (strlen($body)<10)  $errors[]='Content must be at least 10 characters.';
    if (!$catId)           $errors[]='Please select a category.';
    if (empty($errors)) {
        db()->prepare("UPDATE threads SET title=?,body=?,category_id=? WHERE id=?")->execute([$title,$body,$catId,$tid]);
        flashSet('success','Thread updated!');
        header("Location: ".BASE_URL."/thread.php?id=$tid"); exit;
    }
}
$pageTitle = 'Edit Thread';
require_once 'includes/header.php';
?>
<div class="breadcrumb anim-1">
  <a href="index.php">Home</a><span class="breadcrumb-sep">›</span>
  <a href="thread.php?id=<?= $tid ?>">Thread</a><span class="breadcrumb-sep">›</span><span>Edit</span>
</div>
<div class="two-col">
  <div>
    <div class="section-hd anim-1"><div class="section-title">Edit Thread</div></div>
    <div class="card anim-2">
      <div class="card-header"><span class="card-heading">Update Thread Details</span></div>
      <div class="card-body">
        <?php if($errors): ?><div style="background:var(--red-bg);color:var(--red);border:1px solid var(--red-border);border-radius:var(--r6);padding:.8rem 1rem;margin-bottom:1.25rem;font-size:.875rem;font-weight:600"><?= e($errors[0]) ?></div><?php endif; ?>
        <form method="POST">
          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="cat_id" class="form-control" required>
              <?php foreach($cats as $c): ?><option value="<?= $c['id'] ?>" <?= ($thread['category_id']==$c['id'])?'selected':'' ?>><?= e($c['icon']) ?> <?= e($c['name']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" value="<?= e($_POST['title']??$thread['title']) ?>" maxlength="200" required>
          </div>
          <div class="form-group">
            <label class="form-label">Content</label>
            <textarea name="body" rows="10" class="form-control" required><?= e($_POST['body']??$thread['body']) ?></textarea>
          </div>
          <div style="display:flex;gap:.75rem;justify-content:flex-end;padding-top:.75rem;border-top:1px solid var(--n50)">
            <a href="thread.php?id=<?= $tid ?>" class="btn btn-ghost">Cancel</a>
            <button type="submit" class="btn btn-primary">Save Changes ✓</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <aside class="sidebar anim-2">
    <div class="sb-card" style="padding:1rem;font-size:.875rem;color:var(--n600);line-height:1.7">
      <strong style="color:var(--n800)">✏ Editing Tips</strong><br><br>
      Keep the topic clear. Major changes that alter the original discussion may confuse existing replies.
    </div>
  </aside>
</div>
<?php require_once 'includes/footer.php'; ?>
