<?php
// thread.php — Thread Detail + Replies + Voting
require_once 'includes/config.php';
$user = auth();
$tid  = (int)($_GET['id'] ?? 0);

// Fetch thread
$st = db()->prepare("
  SELECT t.*,u.username,u.avatar,u.reputation,u.role,u.bio,u.full_name,
         c.name cat_name,c.slug cat_slug,c.icon cat_icon,c.color cat_color
  FROM threads t
  JOIN users u ON u.id=t.user_id
  JOIN categories c ON c.id=t.category_id
  WHERE t.id=?
");
$st->execute([$tid]);
$thread = $st->fetch();
if (!$thread) { header('Location: threads.php'); exit; }

// Increment views
db()->prepare("UPDATE threads SET views=views+1 WHERE id=?")->execute([$tid]);

// Handle reply
if ($_SERVER['REQUEST_METHOD']==='POST' && $user) {
    $body = trim($_POST['reply_body'] ?? '');
    if ($thread['is_locked'] && $user['role']==='member') {
        flashSet('error','This thread is locked.');
    } elseif (strlen($body) < 5) {
        flashSet('error','Reply must be at least 5 characters.');
    } else {
        db()->prepare("INSERT INTO replies (thread_id,user_id,body) VALUES(?,?,?)")
           ->execute([$tid,$user['id'],$body]);
        db()->prepare("UPDATE threads SET updated_at=NOW() WHERE id=?")->execute([$tid]);
        db()->prepare("UPDATE users SET reputation=reputation+2 WHERE id=?")->execute([$user['id']]);
        flashSet('success','Reply posted!');
    }
    header("Location: thread.php?id=$tid#replies"); exit;
}

// Fetch replies
$repSt = db()->prepare("
  SELECT r.*,u.username,u.avatar,u.role,u.reputation
  FROM replies r JOIN users u ON u.id=r.user_id
  WHERE r.thread_id=? ORDER BY r.created_at ASC
");
$repSt->execute([$tid]);
$replies = $repSt->fetchAll();

$tScore   = getVoteScore('thread',$tid);
$myTVote  = $user ? getUserVote($user['id'],'thread',$tid) : null;

$pageTitle = e($thread['title']);
require_once 'includes/header.php';
?>

<div class="breadcrumb anim-1">
  <a href="index.php">Home</a><span class="breadcrumb-sep">›</span>
  <a href="threads.php">Discussions</a><span class="breadcrumb-sep">›</span>
  <a href="threads.php?category=<?= e($thread['cat_slug']) ?>"><?= e($thread['cat_icon']) ?> <?= e($thread['cat_name']) ?></a>
  <span class="breadcrumb-sep">›</span>
  <span><?= mb_strimwidth(e($thread['title']),0,55,'…') ?></span>
</div>

<div class="two-col">
  <div>
    <!-- Main Post -->
    <div class="post-card anim-1">
      <!-- Hero Header -->
      <div class="post-card-hero">
        <h1 class="post-title"><?= e($thread['title']) ?></h1>
        <div class="post-meta">
          <span class="cat-pill" style="background:<?= e($thread['cat_color']) ?>1a;color:<?= e($thread['cat_color']) ?>;border-color:<?= e($thread['cat_color']) ?>33">
            <?= e($thread['cat_icon']) ?> <?= e($thread['cat_name']) ?>
          </span>
          <?php if($thread['is_pinned']): ?><span class="tag-pinned">📌 Pinned</span><?php endif; ?>
          <?php if($thread['is_locked']): ?><span class="tag-locked">🔒 Locked</span><?php endif; ?>
          <span class="meta-item">🕐 <?= timeAgo($thread['created_at']) ?></span>
          <span class="meta-item">👁 <?= number_format($thread['views']) ?> views</span>
          <span class="meta-item">💬 <?= count($replies) ?> replies</span>
        </div>
      </div>
      <!-- Author -->
      <div class="post-author-bar">
        <img src="<?= avatarUrl($thread['avatar'],$thread['username']) ?>" class="av-md">
        <div class="post-author-info">
          <div class="post-author-name">
            <a href="profile.php?id=<?= $thread['user_id'] ?>" style="color:inherit;text-decoration:none"><?= e($thread['username']) ?></a>
            <?php if($thread['role']==='admin'): ?><span class="role-admin">Admin</span><?php elseif($thread['role']==='moderator'): ?><span class="role-mod">Mod</span><?php endif; ?>
          </div>
          <div class="post-author-rep">⭐ <?= $thread['reputation'] ?> reputation</div>
        </div>
      </div>
      <!-- Body -->
      <div class="post-body">
        <div class="post-content"><?= nl2br(e($thread['body'])) ?></div>
      </div>
      <!-- Footer: Voting + Actions -->
      <div class="post-footer">
        <?php if($user && $user['id']!=$thread['user_id']): ?>
        <form method="POST" action="vote.php" class="vote-group">
          <input type="hidden" name="target_type" value="thread">
          <input type="hidden" name="target_id"   value="<?= $tid ?>">
          <input type="hidden" name="redirect"     value="thread.php?id=<?= $tid ?>">
          <button type="submit" name="vote" value="up"   class="vote-btn up <?= $myTVote==='up'?'voted-up':'' ?>">▲ Upvote</button>
          <span class="vote-score <?= $tScore>0?'pos':($tScore<0?'neg':'') ?>"><?= $tScore ?></span>
          <button type="submit" name="vote" value="down" class="vote-btn down <?= $myTVote==='down'?'voted-down':'' ?>">▼ Down</button>
        </form>
        <?php elseif(!$user): ?>
          <span style="font-size:.84rem;color:var(--n400)"><a href="login.php">Sign in</a> to vote</span>
        <?php else: ?>
          <span class="vote-score <?= $tScore>0?'pos':($tScore<0?'neg':'') ?>"><?= $tScore ?> votes</span>
        <?php endif; ?>
        <div style="margin-left:auto;display:flex;gap:.5rem">
          <?php if($user&&($user['id']==$thread['user_id']||in_array($user['role'],['admin','moderator']))): ?>
            <a href="edit-thread.php?id=<?= $tid ?>" class="btn btn-ghost btn-sm">✏ Edit</a>
            <a href="delete-thread.php?id=<?= $tid ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this thread and all replies?')">🗑 Delete</a>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Replies Section -->
    <div id="replies">
      <div class="replies-hd">
        Replies <span class="reply-count-pill"><?= count($replies) ?></span>
      </div>

      <?php if(empty($replies)): ?>
        <div class="empty-state" style="background:var(--white);border:1px solid var(--n80);border-radius:var(--r12)">
          <div class="empty-icon">💬</div>
          <div class="empty-title">No replies yet</div>
          <div class="empty-sub">Be the first to respond!</div>
        </div>
      <?php endif; ?>

      <?php foreach($replies as $i=>$r):
        $rs = getVoteScore('reply',$r['id']);
        $myRV = $user ? getUserVote($user['id'],'reply',$r['id']) : null;
      ?>
      <div class="reply-card" id="reply-<?= $r['id'] ?>">
        <div class="reply-head">
          <div class="reply-user">
            <img src="<?= avatarUrl($r['avatar'],$r['username']) ?>" class="reply-av">
            <div>
              <div style="display:flex;align-items:center;gap:.4rem">
                <a href="profile.php?id=<?= $r['user_id'] ?>" class="reply-username"><?= e($r['username']) ?></a>
                <?php if($r['role']==='admin'): ?><span class="role-admin">Admin</span><?php elseif($r['role']==='moderator'): ?><span class="role-mod">Mod</span><?php endif; ?>
                <?php if($r['user_id']==$thread['user_id']): ?><span class="badge badge-blue" style="font-size:.62rem">OP</span><?php endif; ?>
              </div>
              <div class="reply-time"><?= timeAgo($r['created_at']) ?></div>
            </div>
          </div>
          <span style="font-family:'JetBrains Mono',monospace;font-size:.75rem;color:var(--n300)">#<?= $i+1 ?></span>
        </div>
        <div class="reply-body">
          <div class="post-content"><?= nl2br(e($r['body'])) ?></div>
        </div>
        <div class="reply-foot">
          <?php if($user && $user['id']!=$r['user_id']): ?>
          <form method="POST" action="vote.php" class="vote-group">
            <input type="hidden" name="target_type" value="reply">
            <input type="hidden" name="target_id"   value="<?= $r['id'] ?>">
            <input type="hidden" name="redirect"     value="thread.php?id=<?= $tid ?>#reply-<?= $r['id'] ?>">
            <button type="submit" name="vote" value="up"   class="vote-btn up <?= $myRV==='up'?'voted-up':'' ?>" style="font-size:.75rem;padding:.3rem .55rem">▲</button>
            <span class="vote-score <?= $rs>0?'pos':($rs<0?'neg':'') ?>" style="font-size:.82rem;min-width:20px"><?= $rs ?></span>
            <button type="submit" name="vote" value="down" class="vote-btn down <?= $myRV==='down'?'voted-down':'' ?>" style="font-size:.75rem;padding:.3rem .55rem">▼</button>
          </form>
          <?php endif; ?>
          <?php if($user&&($user['id']==$r['user_id']||in_array($user['role'],['admin','moderator']))): ?>
            <a href="delete-reply.php?id=<?= $r['id'] ?>&thread=<?= $tid ?>" class="btn btn-danger btn-sm" style="margin-left:auto" onclick="return confirm('Delete this reply?')">🗑</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Reply Form -->
    <?php if($user): ?>
      <?php if($thread['is_locked']&&$user['role']==='member'): ?>
        <div class="flash-bar flash-info" style="margin-top:1.5rem;border-radius:var(--r12)">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          This thread is locked. New replies are disabled.
        </div>
      <?php else: ?>
      <div class="reply-form-wrap">
        <div class="reply-form-head">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          Post Your Reply
        </div>
        <div class="reply-form-body">
          <div class="reply-user-row">
            <img src="<?= avatarUrl($user['avatar'],$user['username']) ?>" class="av-md">
            <span class="reply-user-name"><?= e($user['username']) ?></span>
          </div>
          <form method="POST">
            <div class="form-group" style="margin-bottom:.75rem">
              <textarea name="reply_body" rows="5" class="form-control"
                        placeholder="Write your reply… be helpful, constructive, and respectful." required></textarea>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:.5rem">
              <button type="reset"  class="btn btn-ghost btn-sm">Clear</button>
              <button type="submit" class="btn btn-primary">Post Reply &rarr;</button>
            </div>
          </form>
        </div>
      </div>
      <?php endif; ?>
    <?php else: ?>
      <div class="sign-in-prompt">
        <p>Join the discussion — sign in or create a free account</p>
        <div style="display:flex;gap:.75rem;justify-content:center">
          <a href="login.php"    class="btn btn-primary">Sign In</a>
          <a href="register.php" class="btn btn-ghost">Register Free</a>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sb-card">
      <div class="sb-head">Thread Author</div>
      <div style="padding:1rem">
        <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.85rem">
          <img src="<?= avatarUrl($thread['avatar'],$thread['username']) ?>" class="av-lg">
          <div>
            <a href="profile.php?id=<?= $thread['user_id'] ?>" style="font-weight:800;color:var(--n800)"><?= e($thread['username']) ?></a>
            <?php if($thread['full_name']): ?><div style="font-size:.78rem;color:var(--n400)"><?= e($thread['full_name']) ?></div><?php endif; ?>
            <div style="font-size:.75rem;color:var(--n400)">⭐ <?= $thread['reputation'] ?> rep</div>
          </div>
        </div>
        <?php if($thread['bio']): ?><p style="font-size:.82rem;color:var(--n500);line-height:1.5;margin-bottom:.75rem"><?= e(mb_strimwidth($thread['bio'],0,120,'…')) ?></p><?php endif; ?>
        <a href="profile.php?id=<?= $thread['user_id'] ?>" class="btn btn-ghost btn-sm btn-full">View Profile</a>
      </div>
    </div>
    <div class="sb-card">
      <div class="sb-head">Thread Info</div>
      <div class="sb-body">
        <div class="sb-stat-row"><span class="sb-stat-label">Category</span><span class="cat-pill" style="font-size:.72rem"><?= e($thread['cat_icon']) ?> <?= e($thread['cat_name']) ?></span></div>
        <div class="sb-stat-row"><span class="sb-stat-label">Posted</span><strong><?= timeAgo($thread['created_at']) ?></strong></div>
        <div class="sb-stat-row"><span class="sb-stat-label">Replies</span><span class="sb-stat-val"><?= count($replies) ?></span></div>
        <div class="sb-stat-row"><span class="sb-stat-label">Views</span><span class="sb-stat-val"><?= number_format($thread['views']) ?></span></div>
        <div class="sb-stat-row"><span class="sb-stat-label">Score</span><span class="sb-stat-val <?= $tScore>0?'pos':($tScore<0?'neg':'') ?>" style="color:<?= $tScore>0?'var(--green)':($tScore<0?'var(--red)':'var(--n700)') ?>"><?= $tScore ?></span></div>
      </div>
    </div>
    <a href="threads.php?category=<?= e($thread['cat_slug']) ?>" class="btn btn-ghost btn-full">← Back to <?= e($thread['cat_name']) ?></a>
  </aside>
</div>

<?php require_once 'includes/footer.php'; ?>
