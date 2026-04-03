<?php
// profile.php
require_once 'includes/config.php';
$me  = auth();
$uid = (int)($_GET['id'] ?? ($me['id'] ?? 0));

$st = db()->prepare("SELECT * FROM users WHERE id=?"); $st->execute([$uid]);
$profile = $st->fetch();
if (!$profile) { header('Location: '.BASE_URL.'/index.php'); exit; }

$stT = db()->prepare("SELECT COUNT(*) FROM threads WHERE user_id=?"); $stT->execute([$uid]);
$threadCount = (int)$stT->fetchColumn();

$stR = db()->prepare("SELECT COUNT(*) FROM replies WHERE user_id=?"); $stR->execute([$uid]);
$replyCount = (int)$stR->fetchColumn();

$stV = db()->prepare("
  SELECT COALESCE(SUM(CASE WHEN v.vote_type='up' THEN 1 ELSE -1 END),0)
  FROM votes v JOIN threads t ON t.id=v.target_id AND v.target_type='thread'
  WHERE t.user_id=?
"); $stV->execute([$uid]);
$totalVotes = (int)$stV->fetchColumn();

$stTh = db()->prepare("
  SELECT t.*,c.name cat_name,c.slug cat_slug,c.icon cat_icon,
         (SELECT COUNT(*) FROM replies r WHERE r.thread_id=t.id) reply_cnt
  FROM threads t JOIN categories c ON c.id=t.category_id
  WHERE t.user_id=? ORDER BY t.created_at DESC LIMIT 6
"); $stTh->execute([$uid]);
$recentThreads = $stTh->fetchAll();

$pageTitle = e($profile['username'])."'s Profile";
require_once 'includes/header.php';
?>
<div class="breadcrumb anim-1">
  <a href="index.php">Home</a><span class="breadcrumb-sep">›</span><span>Profile — <?= e($profile['username']) ?></span>
</div>
<div class="two-col">
  <div>
    <!-- Profile Card -->
    <div class="profile-card anim-1">
      <div class="profile-banner"></div>
      <div class="profile-body">
        <div class="profile-av-row">
          <img src="<?= avatarUrl($profile['avatar'],$profile['username']) ?>" class="profile-av">
          <div style="display:flex;gap:.5rem;padding-top:50px">
            <?php if($me && $me['id']==$uid): ?>
              <a href="profile-edit.php" class="btn btn-primary btn-sm">✏ Edit Profile</a>
            <?php endif; ?>
          </div>
        </div>
        <div class="profile-name">
          <?= e($profile['username']) ?>
          <?php if($profile['role']==='admin'): ?><span class="role-admin">Admin</span><?php elseif($profile['role']==='moderator'): ?><span class="role-mod">Moderator</span><?php endif; ?>
        </div>
        <?php if($profile['full_name']): ?><div class="profile-handle"><?= e($profile['full_name']) ?></div><?php endif; ?>
        <div class="profile-handle">Member since <?= date('F Y',strtotime($profile['created_at'])) ?></div>
        <?php if($profile['bio']): ?><div class="profile-bio" style="margin-top:.75rem"><?= nl2br(e($profile['bio'])) ?></div><?php endif; ?>
      </div>
      <div class="profile-stats">
        <div class="profile-stat"><div class="profile-stat-val"><?= $threadCount ?></div><div class="profile-stat-lbl">Threads</div></div>
        <div class="profile-stat"><div class="profile-stat-val"><?= $replyCount ?></div><div class="profile-stat-lbl">Replies</div></div>
        <div class="profile-stat"><div class="profile-stat-val" style="color:var(--blue-800)"><?= $profile['reputation'] ?></div><div class="profile-stat-lbl">Reputation</div></div>
        <div class="profile-stat"><div class="profile-stat-val" style="color:var(--green)"><?= $totalVotes ?></div><div class="profile-stat-lbl">Votes Earned</div></div>
      </div>
    </div>

    <!-- Recent Threads -->
    <div class="section-hd anim-2"><div class="section-title" style="font-size:1.1rem">Recent Discussions</div></div>
    <?php if(empty($recentThreads)): ?>
      <div class="empty-state" style="background:var(--white);border:1px solid var(--n80);border-radius:var(--r12)">
        <div class="empty-icon">💬</div>
        <div class="empty-title">No discussions yet</div>
        <?php if($me&&$me['id']==$uid): ?><br><a href="new-thread.php" class="btn btn-primary">Start Your First Thread</a><?php endif; ?>
      </div>
    <?php else: ?>
    <div class="thread-table anim-2">
      <div class="thread-table-head"><div>Score</div><div>Topic</div><div style="text-align:center">Replies</div><div style="text-align:center">Views</div><div>Posted</div></div>
      <?php foreach($recentThreads as $t): $s=getVoteScore('thread',$t['id']); ?>
      <div class="thread-row">
        <div class="vote-col"><div class="vote-num <?= $s>0?'up':($s<0?'down':'') ?>"><?= $s ?></div></div>
        <div class="thread-info">
          <a href="thread.php?id=<?= $t['id'] ?>" class="thread-link"><?= e($t['title']) ?></a>
          <div class="thread-meta"><span class="cat-pill"><?= e($t['cat_icon']) ?> <?= e($t['cat_name']) ?></span></div>
        </div>
        <div class="stat-cell"><div class="stat-n"><?= $t['reply_cnt'] ?></div></div>
        <div class="stat-cell"><div class="stat-n"><?= number_format($t['views']) ?></div></div>
        <div class="last-act"><?= timeAgo($t['created_at']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <aside class="sidebar anim-2">
    <div class="sb-card" style="text-align:center">
      <div style="padding:1.5rem 1rem 1rem">
        <img src="<?= avatarUrl($profile['avatar'],$profile['username']) ?>" class="av-xl" style="margin:0 auto 1rem">
        <div style="font-weight:800;font-size:1.05rem;color:var(--n900)"><?= e($profile['username']) ?></div>
        <?php if($profile['full_name']): ?><div style="font-size:.85rem;color:var(--n400)"><?= e($profile['full_name']) ?></div><?php endif; ?>
        <div style="margin-top:.5rem">
          <?php if($profile['role']==='admin'): ?><span class="role-admin">Admin</span><?php elseif($profile['role']==='moderator'): ?><span class="role-mod">Moderator</span><?php else: ?><span class="badge badge-gray">Member</span><?php endif; ?>
        </div>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.5rem;padding:0 1rem 1rem">
        <div style="background:var(--blue-50);border-radius:var(--r8);padding:.75rem;text-align:center">
          <div style="font-family:'JetBrains Mono',monospace;font-weight:700;font-size:1.1rem;color:var(--blue-800)"><?= $profile['reputation'] ?></div>
          <div style="font-size:.68rem;color:var(--n400);font-weight:700;text-transform:uppercase;letter-spacing:.3px">Reputation</div>
        </div>
        <div style="background:var(--green-bg);border-radius:var(--r8);padding:.75rem;text-align:center">
          <div style="font-family:'JetBrains Mono',monospace;font-weight:700;font-size:1.1rem;color:var(--green)"><?= $threadCount ?></div>
          <div style="font-size:.68rem;color:var(--n400);font-weight:700;text-transform:uppercase;letter-spacing:.3px">Threads</div>
        </div>
      </div>
      <?php if($me&&$me['id']==$uid): ?>
        <div style="padding:0 1rem 1rem"><a href="profile-edit.php" class="btn btn-primary btn-full">✏ Edit My Profile</a></div>
      <?php endif; ?>
    </div>
  </aside>
</div>
<?php require_once 'includes/footer.php'; ?>
