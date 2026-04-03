<?php
// threads.php — Thread List
require_once 'includes/config.php';
$user = auth();

$catSlug = $_GET['category'] ?? '';
$sortBy  = in_array($_GET['sort']??'', ['votes','replies','views','latest']) ? $_GET['sort'] : 'latest';
$search  = trim($_GET['q'] ?? '');
$page    = max(1,(int)($_GET['page']??1));
$perPage = 15;

// Resolve category
$catRow = null;
if ($catSlug) {
    $st = db()->prepare("SELECT * FROM categories WHERE slug=?"); $st->execute([$catSlug]);
    $catRow = $st->fetch() ?: null;
}
$cats = allCategories();

// Build WHERE
$where = []; $params = [];
if ($catRow) { $where[] = 't.category_id=?'; $params[] = $catRow['id']; }
if ($search)  { $where[] = '(t.title LIKE ? OR t.body LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
$wStr = $where ? 'WHERE '.implode(' AND ',$where) : '';

$orderMap = [
    'votes'   => 'vote_score DESC, t.updated_at DESC',
    'replies' => 'reply_cnt DESC, t.updated_at DESC',
    'views'   => 't.views DESC',
    'latest'  => 't.is_pinned DESC, t.updated_at DESC',
];
$orderBy = $orderMap[$sortBy];

$total = (int)db()->prepare("SELECT COUNT(*) FROM threads t $wStr")->execute($params) ?
         (function($w,$p){ $s=db()->prepare("SELECT COUNT(*) FROM threads t $w"); $s->execute($p); return (int)$s->fetchColumn(); })($wStr,$params) : 0;
// fix above:
$cntSt = db()->prepare("SELECT COUNT(*) FROM threads t $wStr"); $cntSt->execute($params);
$total = (int)$cntSt->fetchColumn();
$totalPages = max(1,ceil($total/$perPage));
$offset = ($page-1)*$perPage;

$st = db()->prepare("
  SELECT t.id,t.title,t.views,t.is_pinned,t.is_locked,t.created_at,t.updated_at,
         t.user_id,u.username,u.avatar,
         c.name cat_name,c.slug cat_slug,c.icon cat_icon,c.color cat_color,
         (SELECT COUNT(*) FROM replies r WHERE r.thread_id=t.id) reply_cnt,
         (SELECT COALESCE(SUM(CASE WHEN v.vote_type='up' THEN 1 ELSE -1 END),0)
          FROM votes v WHERE v.target_type='thread' AND v.target_id=t.id) vote_score
  FROM threads t
  JOIN users u ON u.id=t.user_id
  JOIN categories c ON c.id=t.category_id
  $wStr
  ORDER BY $orderBy
  LIMIT $perPage OFFSET $offset
");
$st->execute($params);
$threads = $st->fetchAll();

$pageTitle = $catRow ? e($catRow['name']) : 'All Discussions';
require_once 'includes/header.php';
?>

<div class="breadcrumb anim-1">
  <a href="index.php">Home</a><span class="breadcrumb-sep">›</span>
  <?php if($catRow): ?>
    <a href="threads.php">Discussions</a><span class="breadcrumb-sep">›</span>
    <span><?= e($catRow['icon']) ?> <?= e($catRow['name']) ?></span>
  <?php else: ?><span>All Discussions</span><?php endif; ?>
</div>

<div class="two-col">
  <div>
    <div class="section-hd anim-1">
      <div>
        <div class="section-title"><?= $catRow ? e($catRow['icon']).' '.e($catRow['name']) : '💬 All Discussions' ?></div>
        <div class="section-sub"><?= number_format($total) ?> thread<?= $total!=1?'s':'' ?><?= $search?' matching "'.e($search).'"':'' ?></div>
      </div>
      <?php if($user): ?>
        <a href="new-thread.php<?= $catSlug?'?category='.$catSlug:'' ?>" class="btn btn-primary">+ New Thread</a>
      <?php endif; ?>
    </div>

    <!-- Filter Bar -->
    <form method="GET" class="filter-bar anim-2">
      <?php if($catSlug): ?><input type="hidden" name="category" value="<?= e($catSlug) ?>"><?php endif; ?>
      <input type="text" name="q" class="form-control search-box" value="<?= e($search) ?>" placeholder="🔍 Search discussions…">
      <select name="sort" class="form-control" style="width:auto" onchange="this.form.submit()">
        <option value="latest"  <?= $sortBy==='latest' ?'selected':'' ?>>Latest Activity</option>
        <option value="votes"   <?= $sortBy==='votes'  ?'selected':'' ?>>Top Voted</option>
        <option value="replies" <?= $sortBy==='replies'?'selected':'' ?>>Most Replied</option>
        <option value="views"   <?= $sortBy==='views'  ?'selected':'' ?>>Most Viewed</option>
      </select>
      <button type="submit" class="btn btn-primary btn-sm">Search</button>
      <?php if($search||$catSlug||$sortBy!=='latest'): ?>
        <a href="threads.php" class="btn btn-ghost btn-sm">✕ Clear</a>
      <?php endif; ?>
    </form>

    <!-- Thread Table -->
    <div class="thread-table anim-2">
      <div class="thread-table-head">
        <div>Score</div><div>Topic</div>
        <div style="text-align:center">Replies</div>
        <div style="text-align:center">Views</div>
        <div>Last Activity</div>
      </div>
      <?php if(empty($threads)): ?>
        <div class="empty-state">
          <div class="empty-icon">🔍</div>
          <div class="empty-title">No discussions found</div>
          <div class="empty-sub"><?= $search?'Try a different search term.':'Be the first to start a discussion!' ?></div>
          <?php if($user): ?><br><a href="new-thread.php" class="btn btn-primary">+ Start Discussion</a><?php endif; ?>
        </div>
      <?php endif; ?>
      <?php foreach($threads as $t): $s=(int)$t['vote_score']; ?>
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

    <!-- Pagination -->
    <?php if($totalPages>1): $base='threads.php?'.http_build_query(array_filter(['category'=>$catSlug,'sort'=>$sortBy,'q'=>$search])); ?>
    <div class="pagination anim-3">
      <?php if($page>1): ?><a href="<?= $base ?>&page=<?= $page-1 ?>" class="pg-link">‹ Prev</a><?php endif; ?>
      <?php for($i=max(1,$page-2);$i<=min($totalPages,$page+2);$i++): ?>
        <a href="<?= $base ?>&page=<?= $i ?>" class="pg-link <?= $i===$page?'cur':'' ?>"><?= $i ?></a>
      <?php endfor; ?>
      <?php if($page<$totalPages): ?><a href="<?= $base ?>&page=<?= $page+1 ?>" class="pg-link">Next ›</a><?php endif; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Sidebar -->
  <aside class="sidebar">
    <?php if($user): ?><a href="new-thread.php" class="btn btn-primary btn-full">+ Start New Discussion</a><?php endif; ?>
    <div class="sb-card">
      <div class="sb-head">Filter by Category</div>
      <div class="sb-body">
        <a href="threads.php?sort=<?= e($sortBy) ?>" class="sb-link <?= !$catSlug?'active':'' ?>">
          <span class="sb-link-icon">🌐</span>All Categories
        </a>
        <?php foreach($cats as $c): ?>
        <a href="threads.php?category=<?= e($c['slug']) ?>&sort=<?= e($sortBy) ?>" class="sb-link <?= $c['slug']===$catSlug?'active':'' ?>">
          <span class="sb-link-icon"><?= e($c['icon']) ?></span><?= e($c['name']) ?>
          <span class="sb-link-count"><?= $c['thread_count'] ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </aside>
</div>

<?php require_once 'includes/footer.php'; ?>
