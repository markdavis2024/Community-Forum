<?php
// admin-moderation.php — NexusForum Moderation Panel
// Admins and moderators can review, edit, delete threads & replies
require_once 'includes/config.php';
requireLogin();

$user = auth();

// Allow admins AND moderators
if (!in_array($user['role'], ['admin', 'moderator'])) {
    flashSet('error', 'Access denied. Moderators and Admins only.');
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$isAdmin = $user['role'] === 'admin';

// ============================================================
// HANDLE MODERATION ACTIONS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ---- Edit a thread ----
    if ($action === 'edit_thread') {
        $tid   = (int)($_POST['thread_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $body  = trim($_POST['body']  ?? '');
        $catId = (int)($_POST['cat_id'] ?? 0);
        $pin   = isset($_POST['is_pinned']) ? 1 : 0;
        $lock  = isset($_POST['is_locked']) ? 1 : 0;

        if (strlen($title) >= 5 && strlen($body) >= 10 && $catId > 0) {
            db()->prepare("UPDATE threads SET title=?, body=?, category_id=?, is_pinned=?, is_locked=? WHERE id=?")
                ->execute([$title, $body, $catId, $pin, $lock, $tid]);
            flashSet('success', 'Thread updated successfully.');
        } else {
            flashSet('error', 'Title must be ≥5 chars and body ≥10 chars.');
        }
        header('Location: ' . BASE_URL . '/admin-moderation.php'); exit;
    }

    // ---- Edit a reply ----
    if ($action === 'edit_reply') {
        $rid  = (int)($_POST['reply_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        if (strlen($body) >= 5) {
            db()->prepare("UPDATE replies SET body=? WHERE id=?")->execute([$body, $rid]);
            flashSet('success', 'Reply updated.');
        } else {
            flashSet('error', 'Reply must be at least 5 characters.');
        }
        header('Location: ' . BASE_URL . '/admin-moderation.php#replies'); exit;
    }

    // ---- Delete a thread ----
    if ($action === 'delete_thread') {
        $tid = (int)($_POST['thread_id'] ?? 0);
        db()->prepare("DELETE FROM threads WHERE id=?")->execute([$tid]);
        flashSet('success', 'Thread and all its replies deleted.');
        header('Location: ' . BASE_URL . '/admin-moderation.php'); exit;
    }

    // ---- Delete a reply ----
    if ($action === 'delete_reply') {
        $rid = (int)($_POST['reply_id'] ?? 0);
        db()->prepare("DELETE FROM replies WHERE id=?")->execute([$rid]);
        flashSet('success', 'Reply deleted.');
        header('Location: ' . BASE_URL . '/admin-moderation.php#replies'); exit;
    }

    // ---- Pin/Unpin thread ----
    if ($action === 'toggle_pin') {
        $tid = (int)($_POST['thread_id'] ?? 0);
        db()->prepare("UPDATE threads SET is_pinned = NOT is_pinned WHERE id=?")->execute([$tid]);
        flashSet('success', 'Thread pin toggled.');
        header('Location: ' . BASE_URL . '/admin-moderation.php'); exit;
    }

    // ---- Lock/Unlock thread ----
    if ($action === 'toggle_lock') {
        $tid = (int)($_POST['thread_id'] ?? 0);
        db()->prepare("UPDATE threads SET is_locked = NOT is_locked WHERE id=?")->execute([$tid]);
        flashSet('success', 'Thread lock toggled.');
        header('Location: ' . BASE_URL . '/admin-moderation.php'); exit;
    }

    // ---- Delete ALL votes on a thread (vote reset) ----
    if ($action === 'clear_votes') {
        $tid = (int)($_POST['thread_id'] ?? 0);
        db()->prepare("DELETE FROM votes WHERE target_type='thread' AND target_id=?")->execute([$tid]);
        flashSet('success', 'Votes cleared for thread.');
        header('Location: ' . BASE_URL . '/admin-moderation.php'); exit;
    }
}

// ============================================================
// FETCH DATA
// ============================================================

// Which thread/reply is being edited inline
$editThreadId = (int)($_GET['edit_thread'] ?? 0);
$editReplyId  = (int)($_GET['edit_reply']  ?? 0);

// Filters
$catFilter    = (int)($_GET['cat'] ?? 0);
$statusFilter = $_GET['status'] ?? '';   // pinned | locked | normal
$searchQ      = trim($_GET['q'] ?? '');

// Thread query with filters
$tWhere  = [];
$tParams = [];
if ($catFilter) { $tWhere[] = 't.category_id = ?'; $tParams[] = $catFilter; }
if ($statusFilter === 'pinned') { $tWhere[] = 't.is_pinned = 1'; }
if ($statusFilter === 'locked') { $tWhere[] = 't.is_locked = 1'; }
if ($statusFilter === 'normal') { $tWhere[] = 't.is_pinned = 0 AND t.is_locked = 0'; }
if ($searchQ) { $tWhere[] = 't.title LIKE ?'; $tParams[] = "%$searchQ%"; }
$tWhereSQL = $tWhere ? 'WHERE ' . implode(' AND ', $tWhere) : '';

$threads = db()->prepare("
    SELECT t.id, t.title, t.body, t.views, t.is_pinned, t.is_locked,
           t.created_at, t.updated_at, t.category_id,
           u.username, u.id AS uid,
           c.name AS cat_name, c.icon AS cat_icon, c.color AS cat_color,
           (SELECT COUNT(*) FROM replies r WHERE r.thread_id = t.id) AS reply_cnt,
           (SELECT COALESCE(SUM(CASE WHEN vote_type='up' THEN 1 ELSE -1 END),0)
            FROM votes v WHERE v.target_type='thread' AND v.target_id=t.id) AS vote_score
    FROM threads t
    JOIN users u ON u.id = t.user_id
    JOIN categories c ON c.id = t.category_id
    $tWhereSQL
    ORDER BY t.is_pinned DESC, t.updated_at DESC
    LIMIT 60
");
$threads->execute($tParams);
$threads = $threads->fetchAll();

// Recent replies (latest 40)
$replies = db()->query("
    SELECT r.id, r.body, r.created_at, r.thread_id,
           u.username, u.id AS uid,
           t.title AS thread_title
    FROM replies r
    JOIN users u ON u.id = r.user_id
    JOIN threads t ON t.id = r.thread_id
    ORDER BY r.created_at DESC
    LIMIT 40
")->fetchAll();

// Thread being edited (for inline form)
$editThread = null;
if ($editThreadId) {
    $es = db()->prepare("SELECT t.*, c.name AS cat_name FROM threads t JOIN categories c ON c.id=t.category_id WHERE t.id=?");
    $es->execute([$editThreadId]);
    $editThread = $es->fetch();
}

// Reply being edited
$editReply = null;
if ($editReplyId) {
    $er = db()->prepare("SELECT r.*, t.title AS thread_title FROM replies r JOIN threads t ON t.id=r.thread_id WHERE r.id=?");
    $er->execute([$editReplyId]);
    $editReply = $er->fetch();
}

$categories = allCategories();

// Moderation stats
$modStats = [
    'total_threads' => (int)db()->query("SELECT COUNT(*) FROM threads")->fetchColumn(),
    'pinned'        => (int)db()->query("SELECT COUNT(*) FROM threads WHERE is_pinned=1")->fetchColumn(),
    'locked'        => (int)db()->query("SELECT COUNT(*) FROM threads WHERE is_locked=1")->fetchColumn(),
    'total_replies' => (int)db()->query("SELECT COUNT(*) FROM replies")->fetchColumn(),
    'total_votes'   => (int)db()->query("SELECT COUNT(*) FROM votes")->fetchColumn(),
];

$pageTitle = 'Moderation Panel — Admin';
require_once 'includes/header.php';
?>

<style>
.adm-wrap { max-width:1200px;margin:0 auto; }
.adm-banner {
    background:linear-gradient(135deg,#403294,#5243AA 60%,#6554C0);
    border-radius:10px;padding:1.5rem 2rem;color:#fff;
    display:flex;align-items:center;justify-content:space-between;
    margin-bottom:1.75rem;gap:1rem;flex-wrap:wrap;
}
.adm-banner-title { font-size:1.4rem;font-weight:800; }
.adm-banner-sub   { font-size:.85rem;opacity:.8;margin-top:.2rem; }
.adm-nav { display:flex;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap; }
.adm-nav a {
    padding:.55rem 1.1rem;font-size:.85rem;font-weight:700;
    border-radius:6px;color:var(--n500);background:#F4F5F7;
    text-decoration:none;transition:all .2s;
}
.adm-nav a:hover,.adm-nav a.active { background:#5243AA;color:#fff; }

/* Stats */
.sum-row { display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.9rem;margin-bottom:1.75rem; }
.sum-card { background:#fff;border:1px solid var(--n75);border-radius:10px;padding:1.1rem 1.4rem;display:flex;align-items:center;gap:.9rem; }
.sum-icon { width:40px;height:40px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:1.15rem;flex-shrink:0; }
.si-b{background:#E3F0FF;} .si-y{background:#FFF3E0;} .si-r{background:#FFEBE6;} .si-g{background:#E3FCEF;} .si-p{background:#EAE6FF;}
.sum-val { font-size:1.5rem;font-weight:800;color:var(--n900);line-height:1; }
.sum-lbl { font-size:.72rem;color:var(--n400);margin-top:.15rem; }

/* Tabs */
.mod-tabs { display:flex;gap:0;margin-bottom:1.5rem;border-bottom:2px solid var(--n75); }
.mod-tab {
    padding:.65rem 1.4rem;font-weight:700;font-size:.875rem;
    color:var(--n400);cursor:pointer;border-bottom:2px solid transparent;
    margin-bottom:-2px;transition:all .2s;background:none;border-top:none;border-left:none;border-right:none;
    font-family:inherit;
}
.mod-tab:hover   { color:#5243AA; }
.mod-tab.active  { color:#5243AA;border-bottom-color:#5243AA; }

/* Panel */
.panel { background:#fff;border:1px solid var(--n75);border-radius:10px;overflow:hidden;margin-bottom:1.5rem; }
.panel-hd { padding:.9rem 1.5rem;border-bottom:1px solid var(--n75);display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap; }
.panel-title { font-weight:800;font-size:1rem;color:var(--n900); }
.panel-sub   { font-size:.78rem;color:var(--n400);margin-top:.1rem; }
.panel-body  { padding:1.5rem; }

/* Inline edit banner */
.edit-banner {
    background:linear-gradient(90deg,#EAE6FF,#E3F0FF);
    border:1px solid #C0B6F2;border-radius:8px;
    padding:.75rem 1.25rem;margin-bottom:1.25rem;
    display:flex;align-items:center;gap:.75rem;font-size:.875rem;font-weight:600;color:#403294;
}

/* Table */
.mtbl { width:100%;border-collapse:collapse;font-size:.875rem; }
.mtbl thead th {
    background:#F4F5F7;padding:.6rem 1rem;text-align:left;
    font-size:.7rem;font-weight:700;text-transform:uppercase;
    letter-spacing:.06em;color:var(--n400);border-bottom:1px solid var(--n75);white-space:nowrap;
}
.mtbl tbody td { padding:.72rem 1rem;border-bottom:1px solid var(--n50);vertical-align:middle;color:var(--n700); }
.mtbl tbody tr:last-child td { border-bottom:none; }
.mtbl tbody tr:hover td { background:#F8F9FF; }

/* Tags */
.tag-sm { display:inline-flex;align-items:center;gap:.2rem;padding:.15rem .5rem;border-radius:4px;font-size:.7rem;font-weight:700; }
.ts-pin  { background:#FFF0B3;color:#974F0C; }
.ts-lock { background:#FFEBE6;color:#BF2600; }

/* Action buttons */
.ab { display:inline-flex;align-items:center;gap:.25rem;padding:.28rem .6rem;font-size:.73rem;font-weight:700;border-radius:5px;border:none;cursor:pointer;text-decoration:none;transition:all .15s;white-space:nowrap; }
.ab:hover { transform:translateY(-1px);opacity:.88; }
.ab-blue   { background:#E3F0FF;color:#0052CC; }
.ab-red    { background:#FFEBE6;color:#BF2600; }
.ab-green  { background:#E3FCEF;color:#006644; }
.ab-orange { background:#FFF3E0;color:#974F0C; }
.ab-purple { background:#EAE6FF;color:#403294; }

/* Filter bar */
.filter-bar { display:flex;gap:.6rem;align-items:center;flex-wrap:wrap; }
.filter-bar input,.filter-bar select {
    padding:.45rem .85rem;border:1px solid var(--n100);border-radius:6px;
    font-size:.85rem;outline:none;font-family:inherit;transition:border-color .2s;
}
.filter-bar input:focus,.filter-bar select:focus { border-color:#5243AA; }
.filter-bar input { width:190px; }

/* Preview text */
.preview-text {
    color:var(--n500);font-size:.8rem;
    display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
    max-width:320px;line-height:1.4;
}

/* Score pill */
.score-pill {
    display:inline-flex;align-items:center;justify-content:center;
    min-width:36px;padding:.2rem .5rem;border-radius:20px;font-size:.8rem;font-weight:800;
}
.sp-up   { background:#E3FCEF;color:#006644; }
.sp-down { background:#FFEBE6;color:#BF2600; }
.sp-zero { background:#F4F5F7;color:var(--n400); }

.fg2 { display:grid;grid-template-columns:1fr 1fr;gap:1rem; }
@media(max-width:640px){ .fg2{ grid-template-columns:1fr; } }
</style>

<div class="adm-wrap">

<!-- Banner -->
<div class="adm-banner">
    <div>
        <div class="adm-banner-title">🛡 Moderation Panel</div>
        <div class="adm-banner-sub">Edit, pin, lock, delete threads and replies</div>
    </div>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/admin.php" class="btn btn-ghost btn-sm" style="color:#fff;border-color:rgba(255,255,255,.35);">← Dashboard</a>
        <?php if ($isAdmin): ?>
        <a href="<?= BASE_URL ?>/admin-users.php" class="btn btn-ghost btn-sm" style="color:#fff;border-color:rgba(255,255,255,.35);">👥 Users</a>
        <?php endif; ?>
    </div>
</div>

<!-- Sub-nav -->
<div class="adm-nav">
    <a href="<?= BASE_URL ?>/admin.php">⚙ Dashboard</a>
    <?php if ($isAdmin): ?>
    <a href="<?= BASE_URL ?>/admin-users.php">👥 Users</a>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/admin-moderation.php" class="active">🛡 Moderation</a>
</div>

<!-- Stats -->
<div class="sum-row">
    <div class="sum-card"><div class="sum-icon si-b">💬</div><div><div class="sum-val"><?= $modStats['total_threads'] ?></div><div class="sum-lbl">Threads</div></div></div>
    <div class="sum-card"><div class="sum-icon si-y">📌</div><div><div class="sum-val"><?= $modStats['pinned'] ?></div><div class="sum-lbl">Pinned</div></div></div>
    <div class="sum-card"><div class="sum-icon si-r">🔒</div><div><div class="sum-val"><?= $modStats['locked'] ?></div><div class="sum-lbl">Locked</div></div></div>
    <div class="sum-card"><div class="sum-icon si-g">📝</div><div><div class="sum-val"><?= $modStats['total_replies'] ?></div><div class="sum-lbl">Replies</div></div></div>
    <div class="sum-card"><div class="sum-icon si-p">⬆</div><div><div class="sum-val"><?= $modStats['total_votes'] ?></div><div class="sum-lbl">Total Votes</div></div></div>
</div>

<!-- Tabs -->
<div class="mod-tabs">
    <button class="mod-tab active" onclick="showMod('threads',this)">💬 Threads (<?= count($threads) ?>)</button>
    <button class="mod-tab"        onclick="showMod('replies',this)">📝 Replies (<?= count($replies) ?>)</button>
</div>

<!-- ============================================================
     THREAD EDIT FORM (shown when ?edit_thread=ID)
     ============================================================ -->
<?php if ($editThread): ?>
<div class="panel" style="border-color:#C0B6F2;box-shadow:0 0 0 3px rgba(91,79,207,.1);">
    <div class="panel-hd">
        <div>
            <div class="panel-title">✏️ Edit Thread</div>
            <div class="panel-sub">ID #<?= $editThread['id'] ?> — <?= e($editThread['cat_name']) ?></div>
        </div>
        <a href="<?= BASE_URL ?>/admin-moderation.php" class="ab ab-orange">✕ Cancel</a>
    </div>
    <div class="panel-body">
        <div class="edit-banner">
            <span>✏️</span>
            <span>Editing thread: <strong><?= e(mb_strimwidth($editThread['title'],0,60,'…')) ?></strong></span>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="edit_thread">
            <input type="hidden" name="thread_id" value="<?= $editThread['id'] ?>">
            <div class="fg2" style="margin-bottom:1rem;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Category <span class="required">*</span></label>
                    <select name="cat_id" class="form-control" required>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $c['id']==$editThread['category_id']?'selected':'' ?>>
                            <?= e($c['icon']) ?> <?= e($c['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Thread Title <span class="required">*</span></label>
                    <input type="text" name="title" class="form-control"
                           value="<?= e($editThread['title']) ?>" maxlength="200" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Content <span class="required">*</span></label>
                <textarea name="body" rows="8" class="form-control" required><?= e($editThread['body']) ?></textarea>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;
                        padding-top:.75rem;border-top:1px solid var(--n75);">
                <div style="display:flex;gap:1.5rem;">
                    <label style="display:flex;align-items:center;gap:.5rem;font-size:.875rem;font-weight:600;cursor:pointer;">
                        <input type="checkbox" name="is_pinned" style="accent-color:#5243AA;"
                               <?= $editThread['is_pinned'] ? 'checked' : '' ?>>
                        📌 Pinned
                    </label>
                    <label style="display:flex;align-items:center;gap:.5rem;font-size:.875rem;font-weight:600;cursor:pointer;">
                        <input type="checkbox" name="is_locked" style="accent-color:#BF2600;"
                               <?= $editThread['is_locked'] ? 'checked' : '' ?>>
                        🔒 Locked
                    </label>
                </div>
                <div style="display:flex;gap:.75rem;">
                    <a href="<?= BASE_URL ?>/admin-moderation.php" class="btn btn-ghost btn-sm">Cancel</a>
                    <button type="submit" class="btn btn-primary">💾 Save Thread</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ============================================================
     REPLY EDIT FORM (shown when ?edit_reply=ID)
     ============================================================ -->
<?php if ($editReply): ?>
<div class="panel" style="border-color:#C0B6F2;box-shadow:0 0 0 3px rgba(91,79,207,.1);">
    <div class="panel-hd">
        <div>
            <div class="panel-title">✏️ Edit Reply</div>
            <div class="panel-sub">Reply #<?= $editReply['id'] ?> on thread: <?= e(mb_strimwidth($editReply['thread_title'],0,50,'…')) ?></div>
        </div>
        <a href="<?= BASE_URL ?>/admin-moderation.php#replies" class="ab ab-orange">✕ Cancel</a>
    </div>
    <div class="panel-body">
        <div class="edit-banner">
            <span>✏️</span>
            <span>Editing reply in: <strong><?= e(mb_strimwidth($editReply['thread_title'],0,60,'…')) ?></strong></span>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="edit_reply">
            <input type="hidden" name="reply_id" value="<?= $editReply['id'] ?>">
            <div class="form-group">
                <label class="form-label">Reply Content <span class="required">*</span></label>
                <textarea name="body" rows="6" class="form-control" required minlength="5"><?= e($editReply['body']) ?></textarea>
            </div>
            <div style="display:flex;gap:.75rem;justify-content:flex-end;padding-top:.75rem;border-top:1px solid var(--n75);">
                <a href="<?= BASE_URL ?>/admin-moderation.php#replies" class="btn btn-ghost btn-sm">Cancel</a>
                <button type="submit" class="btn btn-primary">💾 Save Reply</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- ============================================================
     TAB: THREADS
     ============================================================ -->
<div id="mod-threads">
    <div class="panel">
        <div class="panel-hd">
            <div>
                <div class="panel-title">All Threads</div>
                <div class="panel-sub">Showing <?= count($threads) ?> threads</div>
            </div>
            <!-- Filter bar -->
            <form method="GET" class="filter-bar">
                <input type="text" name="q" placeholder="Search title…" value="<?= e($searchQ) ?>">
                <select name="cat">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $catFilter==$c['id']?'selected':'' ?>>
                        <?= e($c['icon']) ?> <?= e($c['name']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <select name="status">
                    <option value="">All Status</option>
                    <option value="pinned" <?= $statusFilter==='pinned'?'selected':'' ?>>📌 Pinned</option>
                    <option value="locked" <?= $statusFilter==='locked'?'selected':'' ?>>🔒 Locked</option>
                    <option value="normal" <?= $statusFilter==='normal'?'selected':'' ?>>Normal</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <?php if ($searchQ||$catFilter||$statusFilter): ?>
                <a href="<?= BASE_URL ?>/admin-moderation.php" class="btn btn-ghost btn-sm">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        <div style="overflow-x:auto;">
            <table class="mtbl">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title & Preview</th>
                        <th>Category</th>
                        <th>Author</th>
                        <th>Score</th>
                        <th>Replies</th>
                        <th>Views</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($threads)): ?>
                    <tr><td colspan="10" style="text-align:center;padding:2rem;color:var(--n300);">No threads found.</td></tr>
                <?php endif; ?>
                <?php foreach ($threads as $t): ?>
                <?php $score = (int)$t['vote_score']; ?>
                <tr style="<?= $t['id']===$editThreadId?'background:#F0EBFF;':'' ?>">
                    <td style="color:var(--n300);font-size:.73rem;"><?= $t['id'] ?></td>
                    <td style="max-width:280px;">
                        <a href="<?= BASE_URL ?>/thread.php?id=<?= $t['id'] ?>"
                           style="font-weight:700;color:var(--n900);text-decoration:none;display:block;"
                           target="_blank">
                            <?= e(mb_strimwidth($t['title'],0,55,'…')) ?>
                        </a>
                        <div class="preview-text"><?= e(mb_strimwidth(strip_tags($t['body']),0,100,'…')) ?></div>
                    </td>
                    <td>
                        <span style="color:<?= e($t['cat_color']) ?>;font-weight:700;font-size:.78rem;">
                            <?= e($t['cat_icon']) ?> <?= e($t['cat_name']) ?>
                        </span>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/profile.php?id=<?= $t['uid'] ?>"
                           style="font-weight:600;color:var(--blue);font-size:.82rem;">
                            <?= e($t['username']) ?>
                        </a>
                    </td>
                    <td>
                        <span class="score-pill <?= $score>0?'sp-up':($score<0?'sp-down':'sp-zero') ?>">
                            <?= $score>0?'+':'' ?><?= $score ?>
                        </span>
                    </td>
                    <td style="text-align:center;font-weight:700;"><?= $t['reply_cnt'] ?></td>
                    <td style="text-align:center;"><?= number_format($t['views']) ?></td>
                    <td>
                        <div style="display:flex;gap:.25rem;flex-wrap:wrap;">
                            <?php if ($t['is_pinned']): ?><span class="tag-sm ts-pin">📌</span><?php endif; ?>
                            <?php if ($t['is_locked']): ?><span class="tag-sm ts-lock">🔒</span><?php endif; ?>
                            <?php if (!$t['is_pinned']&&!$t['is_locked']): ?><span style="font-size:.72rem;color:var(--n300);">—</span><?php endif; ?>
                        </div>
                    </td>
                    <td style="font-size:.73rem;white-space:nowrap;"><?= timeAgo($t['created_at']) ?></td>
                    <td>
                        <div style="display:flex;gap:.3rem;flex-wrap:wrap;">
                            <!-- Edit thread -->
                            <a href="<?= BASE_URL ?>/admin-moderation.php?edit_thread=<?= $t['id'] ?>"
                               class="ab ab-purple">✏️ Edit</a>

                            <!-- Pin toggle -->
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="toggle_pin">
                                <input type="hidden" name="thread_id" value="<?= $t['id'] ?>">
                                <button type="submit" class="ab ab-orange">
                                    <?= $t['is_pinned'] ? '📌 Unpin' : '📌 Pin' ?>
                                </button>
                            </form>

                            <!-- Lock toggle -->
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="toggle_lock">
                                <input type="hidden" name="thread_id" value="<?= $t['id'] ?>">
                                <button type="submit" class="ab ab-orange">
                                    <?= $t['is_locked'] ? '🔓 Unlock' : '🔒 Lock' ?>
                                </button>
                            </form>

                            <!-- Clear votes -->
                            <form method="POST" style="display:inline;"
                                  onsubmit="return confirm('Clear all votes on this thread?');">
                                <input type="hidden" name="action" value="clear_votes">
                                <input type="hidden" name="thread_id" value="<?= $t['id'] ?>">
                                <button type="submit" class="ab ab-blue">⬆ Votes</button>
                            </form>

                            <!-- View -->
                            <a href="<?= BASE_URL ?>/thread.php?id=<?= $t['id'] ?>"
                               class="ab ab-green" target="_blank">👁</a>

                            <!-- Delete -->
                            <form method="POST" style="display:inline;"
                                  onsubmit="return confirm('Delete this thread AND all its replies?');">
                                <input type="hidden" name="action" value="delete_thread">
                                <input type="hidden" name="thread_id" value="<?= $t['id'] ?>">
                                <button type="submit" class="ab ab-red">🗑</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ============================================================
     TAB: REPLIES
     ============================================================ -->
<div id="mod-replies" style="display:none;">
    <a class="dummy" id="replies"></a>
    <div class="panel">
        <div class="panel-hd">
            <div>
                <div class="panel-title">Recent Replies</div>
                <div class="panel-sub">Latest 40 replies across all threads</div>
            </div>
        </div>
        <div style="overflow-x:auto;">
            <table class="mtbl">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Reply Preview</th>
                        <th>Thread</th>
                        <th>Author</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($replies)): ?>
                    <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--n300);">No replies yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($replies as $r): ?>
                <tr style="<?= $r['id']===$editReplyId?'background:#F0EBFF;':'' ?>">
                    <td style="color:var(--n300);font-size:.73rem;"><?= $r['id'] ?></td>
                    <td style="max-width:300px;">
                        <div class="preview-text"><?= e(mb_strimwidth(strip_tags($r['body']),0,120,'…')) ?></div>
                    </td>
                    <td style="max-width:200px;">
                        <a href="<?= BASE_URL ?>/thread.php?id=<?= $r['thread_id'] ?>"
                           style="font-weight:600;color:var(--blue);font-size:.8rem;text-decoration:none;"
                           target="_blank">
                            <?= e(mb_strimwidth($r['thread_title'],0,45,'…')) ?>
                        </a>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/profile.php?id=<?= $r['uid'] ?>"
                           style="font-weight:600;color:var(--blue);font-size:.82rem;">
                            <?= e($r['username']) ?>
                        </a>
                    </td>
                    <td style="font-size:.73rem;white-space:nowrap;"><?= timeAgo($r['created_at']) ?></td>
                    <td>
                        <div style="display:flex;gap:.3rem;flex-wrap:wrap;">
                            <!-- Edit reply -->
                            <a href="<?= BASE_URL ?>/admin-moderation.php?edit_reply=<?= $r['id'] ?>#replies"
                               class="ab ab-purple">✏️ Edit</a>

                            <!-- View in context -->
                            <a href="<?= BASE_URL ?>/thread.php?id=<?= $r['thread_id'] ?>"
                               class="ab ab-green" target="_blank">👁 View</a>

                            <!-- Delete reply -->
                            <form method="POST" style="display:inline;"
                                  onsubmit="return confirm('Delete this reply permanently?');">
                                <input type="hidden" name="action" value="delete_reply">
                                <input type="hidden" name="reply_id" value="<?= $r['id'] ?>">
                                <button type="submit" class="ab ab-red">🗑 Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</div><!-- /.adm-wrap -->

<script>
function showMod(tab, btn) {
    document.getElementById('mod-threads').style.display = tab==='threads' ? 'block' : 'none';
    document.getElementById('mod-replies').style.display = tab==='replies' ? 'block' : 'none';
    document.querySelectorAll('.mod-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
}
// Auto-switch to replies tab if hash is #replies
if (window.location.hash === '#replies') {
    document.getElementById('mod-threads').style.display = 'none';
    document.getElementById('mod-replies').style.display = 'block';
    document.querySelectorAll('.mod-tab')[1].classList.add('active');
    document.querySelectorAll('.mod-tab')[0].classList.remove('active');
}
// Scroll to edit form if editing
if (window.location.search.includes('edit_thread') || window.location.search.includes('edit_reply')) {
    setTimeout(() => {
        document.querySelector('.panel[style*="C0B6F2"]')?.scrollIntoView({ behavior:'smooth', block:'start' });
    }, 200);
}
</script>

<?php require_once 'includes/footer.php'; ?>
