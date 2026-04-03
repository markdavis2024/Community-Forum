<?php
// index.php — NexusForum Home
require_once 'includes/config.php';
$user = auth();

// Stats
$stats = [
  'users'   => (int)db()->query("SELECT COUNT(*) FROM users")->fetchColumn(),
  'threads' => (int)db()->query("SELECT COUNT(*) FROM threads")->fetchColumn(),
  'replies' => (int)db()->query("SELECT COUNT(*) FROM replies")->fetchColumn(),
  'online'  => rand(6,22),
];

$cats = allCategories();

$recent = db()->query("
  SELECT t.id,t.title,t.views,t.is_pinned,t.is_locked,t.created_at,t.updated_at,
         t.user_id,u.username,u.avatar,
         c.name cat_name,c.slug cat_slug,c.icon cat_icon,c.color cat_color,
         (SELECT COUNT(*) FROM replies r WHERE r.thread_id=t.id) reply_cnt,
         (SELECT COALESCE(SUM(CASE WHEN v.vote_type='up' THEN 1 ELSE -1 END),0)
          FROM votes v WHERE v.target_type='thread' AND v.target_id=t.id) vote_score
  FROM threads t
  JOIN users u ON u.id=t.user_id
  JOIN categories c ON c.id=t.category_id
  ORDER BY t.is_pinned DESC, t.updated_at DESC
  LIMIT 8
")->fetchAll();

$pageTitle = 'Home — Community Forum';
require_once 'includes/header.php';
?>

<!-- HERO -->
<div class="hero anim-1">
  <div class="hero-body">
    <div class="hero-eyebrow">🏢 Enterprise Community Platform</div>
    <h1 class="hero-title">Where Ideas Meet Expertise</h1>
    <p class="hero-desc">Ask questions, share knowledge, and collaborate with peers. The professional community platform for IAI Cameroon and beyond.</p>
    <div class="hero-cta">
      <?php if($user): ?>
        <a href="new-thread.php" class="btn btn-white btn-xl">+ Start a Discussion</a>
        <a href="threads.php"    class="btn btn-outline-white btn-xl">Browse All Threads</a>
      <?php else: ?>
        <a href="register.php" class="btn btn-white btn-xl">Get Started Free</a>
        <a href="login.php"    class="btn btn-outline-white btn-xl">Sign In</a>
      <?php endif; ?>
    </div>
    <div class="hero-stats">
      <div class="hero-stat"><div class="hero-stat-val"><?= number_format($stats['users']) ?></div><div class="hero-stat-lbl">Members</div></div>
      <div class="hero-stat"><div class="hero-stat-val"><?= number_format($stats['threads']) ?></div><div class="hero-stat-lbl">Discussions</div></div>
      <div class="hero-stat"><div class="hero-stat-val"><?= number_format($stats['replies']) ?></div><div class="hero-stat-lbl">Replies</div></div>
      <div class="hero-stat"><div class="hero-stat-val" style="color:#6EE7B7"><?= $stats['online'] ?></div><div class="hero-stat-lbl">🟢 Online</div></div>
    </div>
  </div>
</div>

<div class="two-col">
  <div>
    <!-- Stats Strip -->
    <div class="stats-strip anim-2">
      <div class="stat-box"><div class="stat-box-icon si-blue">👥</div><div><div class="stat-box-val"><?= $stats['users'] ?></div><div class="stat-box-lbl">Members</div></div></div>
      <div class="stat-box"><div class="stat-box-icon si-green">💬</div><div><div class="stat-box-val"><?= $stats['threads'] ?></div><div class="stat-box-lbl">Discussions</div></div></div>
      <div class="stat-box"><div class="stat-box-icon si-orange">📝</div><div><div class="stat-box-val"><?= $stats['replies'] ?></div><div class="stat-box-lbl">Replies</div></div></div>
      <div class="stat-box"><div class="stat-box-icon si-purple">⭐</div><div><div class="stat-box-val" style="color:var(--green)"><?= $stats['online'] ?></div><div class="stat-box-lbl">Online Now</div></div></div>
    </div>

    <!-- Categories -->
    <div class="section-hd anim-2">
      <div><div class="section-title">Browse Categories</div><div class="section-sub">Explore discussions by topic</div></div>
      <a href="threads.php" class="btn btn-ghost btn-sm">All Threads &rarr;</a>
    </div>
    <div class="cat-grid anim-2" style="margin-bottom:2.25rem">
      <?php foreach($cats as $c): ?>
      <a href="threads.php?category=<?= e($c['slug']) ?>" class="cat-card">
        <div class="cat-icon-wrap" style="background:<?= e($c['color']) ?>22">
          <?= e($c['icon']) ?>
        </div>
        <div>
          <div class="cat-card-name"><?= e($c['name']) ?></div>
          <div class="cat-card-desc"><?= e($c['description']) ?></div>
          <div class="cat-card-count"><?= $c['thread_count'] ?> thread<?= $c['thread_count']!=1?'s':'' ?></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Recent Threads -->
    <div class="section-hd anim-3">
      <div><div class="section-title">Recent Discussions</div><div class="section-sub">Latest activity from the community</div></div>
    </div>
    <div class="thread-table anim-3">
      <div class="thread-table-head">
        <div></div><div>Topic</div>
        <div style="text-align:center">Replies</div>
        <div style="text-align:center">Views</div>
        <div>Last Activity</div>
      </div>
      <?php if(empty($recent)): ?>
        <div class="empty-state"><div class="empty-icon">💬</div><div class="empty-title">No discussions yet</div></div>
      <?php endif; ?>
      <?php foreach($recent as $t): $s=(int)$t['vote_score']; ?>
      <div class="thread-row">
        <div class="vote-col">
          <div class="vote-num <?= $s>0?'up':($s<0?'down':'') ?>"><?= $s ?></div>
          <div class="vote-arrow">▲▼</div>
        </div>
        <div class="thread-info">
          <div class="thread-tags">
            <?php if($t['is_pinned']): ?><span class="tag-pinned">📌 Pinned</span><?php endif; ?>
            <?php if($t['is_locked']): ?><span class="tag-locked">🔒 Locked</span><?php endif; ?>
          </div>
          <a href="thread.php?id=<?= $t['id'] ?>" class="thread-link"><?= e($t['title']) ?></a>
          <div class="thread-meta">
            <span class="cat-pill" style="background:<?= e($t['cat_color']) ?>1a;color:<?= e($t['cat_color']) ?>;border-color:<?= e($t['cat_color']) ?>33"><?= e($t['cat_icon']) ?> <?= e($t['cat_name']) ?></span>
            <span class="meta-item"><img src="<?= avatarUrl($t['avatar'],$t['username']) ?>" class="av-sm" style="display:inline;width:16px;height:16px"><a href="profile.php?id=<?= $t['user_id'] ?>"><?= e($t['username']) ?></a></span>
            <span class="meta-item">🕐 <?= timeAgo($t['created_at']) ?></span>
          </div>
        </div>
        <div class="stat-cell"><div class="stat-n"><?= $t['reply_cnt'] ?></div><div class="stat-l">replies</div></div>
        <div class="stat-cell"><div class="stat-n"><?= number_format($t['views']) ?></div><div class="stat-l">views</div></div>
        <div class="last-act">
          <span class="last-act-user"><a href="profile.php?id=<?= $t['user_id'] ?>"><?= e($t['username']) ?></a></span>
          <?= timeAgo($t['updated_at']) ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Sidebar -->
  <aside class="sidebar">
    <?php if($user): ?>
    <div class="sb-card" style="border:2px solid var(--blue-800)">
      <div class="sb-head" style="background:var(--blue-800);color:#fff">Your Account</div>
      <div style="padding:1rem;display:flex;align-items:center;gap:.75rem;border-bottom:1px solid var(--n50)">
        <img src="<?= avatarUrl($user['avatar'],$user['username']) ?>" class="av-lg">
        <div>
          <div style="font-weight:800;color:var(--n900)"><?= e($user['username']) ?></div>
          <div style="font-size:.78rem;color:var(--n400)">⭐ <?= $user['reputation'] ?> reputation</div>
        </div>
      </div>
      <div style="padding:.75rem;display:grid;grid-template-columns:1fr 1fr;gap:.5rem">
        <a href="new-thread.php" class="btn btn-primary btn-sm btn-full">+ New Thread</a>
        <a href="profile.php?id=<?= $user['id'] ?>" class="btn btn-ghost btn-sm btn-full">My Profile</a>
      </div>
    </div>
    <?php else: ?>
    <div class="sb-card" style="border:2px solid var(--blue-800)">
      <div class="sb-head" style="background:var(--blue-800);color:#fff">Join the Community</div>
      <div style="padding:1rem;display:flex;flex-direction:column;gap:.6rem">
        <a href="register.php" class="btn btn-primary btn-full">Create Free Account</a>
        <a href="login.php"    class="btn btn-ghost btn-full">Sign In</a>
      </div>
    </div>
    <?php endif; ?>

    <div class="sb-card">
      <div class="sb-head">Categories</div>
      <div class="sb-body">
        <a href="threads.php" class="sb-link active">
          <span class="sb-link-icon">🌐</span>All Discussions
          <span class="sb-link-count"><?= $stats['threads'] ?></span>
        </a>
        <?php foreach($cats as $c): ?>
        <a href="threads.php?category=<?= e($c['slug']) ?>" class="sb-link">
          <span class="sb-link-icon"><?= e($c['icon']) ?></span><?= e($c['name']) ?>
          <span class="sb-link-count"><?= $c['thread_count'] ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="sb-card">
      <div class="sb-head">Forum Stats</div>
      <div class="sb-body">
        <div class="sb-stat-row"><span class="sb-stat-label">👥 Members</span><span class="sb-stat-val"><?= $stats['users'] ?></span></div>
        <div class="sb-stat-row"><span class="sb-stat-label">💬 Discussions</span><span class="sb-stat-val"><?= $stats['threads'] ?></span></div>
        <div class="sb-stat-row"><span class="sb-stat-label">📝 Replies</span><span class="sb-stat-val"><?= $stats['replies'] ?></span></div>
        <div class="sb-stat-row"><span class="sb-stat-label">🟢 Online</span><span class="sb-stat-val" style="color:var(--green)"><?= $stats['online'] ?></span></div>
      </div>
    </div>
  </aside>
</div>

<?php require_once 'includes/footer.php'; ?>
