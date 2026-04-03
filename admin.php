<?php
// admin.php — NexusForum Admin Dashboard
// Only accessible by users with role = 'admin'
require_once 'includes/config.php';
requireLogin();

$user = auth();

// Block non-admins immediately
if ($user['role'] !== 'admin') {
    flashSet('error', 'Access denied. Admins only.');
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

// ============================================================
// HANDLE ALL ADMIN ACTIONS (POST requests)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ---- Create a new thread (quick post) ----
    if ($action === 'create_thread') {
        $title = trim($_POST['title'] ?? '');
        $body  = trim($_POST['body']  ?? '');
        $catId = (int)($_POST['cat_id'] ?? 0);
        $pin   = isset($_POST['is_pinned']) ? 1 : 0;

        if (strlen($title) >= 5 && strlen($body) >= 10 && $catId > 0) {
            $st = db()->prepare("INSERT INTO threads (user_id, category_id, title, body, is_pinned) VALUES (?,?,?,?,?)");
            $st->execute([$user['id'], $catId, $title, $body, $pin]);
            flashSet('success', 'Thread created successfully!');
        } else {
            flashSet('error', 'Please fill all fields correctly (title ≥5 chars, body ≥10 chars).');
        }
        header('Location: ' . BASE_URL . '/admin.php'); exit;
    }

    // ---- Add a new category ----
    if ($action === 'create_category') {
        $name = trim($_POST['cat_name'] ?? '');
        $desc = trim($_POST['cat_desc'] ?? '');
        $icon = trim($_POST['cat_icon'] ?? '🗂');
        $color= trim($_POST['cat_color'] ?? '#0052CC');
        $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', $name));
        if ($name) {
            $st = db()->prepare("INSERT INTO categories (name, slug, icon, color, description) VALUES (?,?,?,?,?)");
            $st->execute([$name, $slug, $icon, $color, $desc]);
            flashSet('success', "Category '$name' added!");
        }
        header('Location: ' . BASE_URL . '/admin.php#categories'); exit;
    }

    // ---- Delete a thread ----
    if ($action === 'delete_thread') {
        $tid = (int)($_POST['thread_id'] ?? 0);
        db()->prepare("DELETE FROM threads WHERE id=?")->execute([$tid]);
        flashSet('success', 'Thread deleted.');
        header('Location: ' . BASE_URL . '/admin.php#threads'); exit;
    }

    // ---- Pin / unpin a thread ----
    if ($action === 'toggle_pin') {
        $tid = (int)($_POST['thread_id'] ?? 0);
        db()->prepare("UPDATE threads SET is_pinned = NOT is_pinned WHERE id=?")->execute([$tid]);
        flashSet('success', 'Thread pin status updated.');
        header('Location: ' . BASE_URL . '/admin.php#threads'); exit;
    }

    // ---- Lock / unlock a thread ----
    if ($action === 'toggle_lock') {
        $tid = (int)($_POST['thread_id'] ?? 0);
        db()->prepare("UPDATE threads SET is_locked = NOT is_locked WHERE id=?")->execute([$tid]);
        flashSet('success', 'Thread lock status updated.');
        header('Location: ' . BASE_URL . '/admin.php#threads'); exit;
    }

    // ---- Delete a user ----
    if ($action === 'delete_user') {
        $uid = (int)($_POST['uid'] ?? 0);
        if ($uid !== $user['id']) { // Prevent self-delete
            db()->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
            flashSet('success', 'User removed.');
        } else {
            flashSet('error', 'You cannot delete your own account.');
        }
        header('Location: ' . BASE_URL . '/admin.php#users'); exit;
    }

    // ---- Change user role ----
    if ($action === 'change_role') {
        $uid  = (int)($_POST['uid'] ?? 0);
        $role = $_POST['role'] ?? 'member';
        if (in_array($role, ['member', 'moderator', 'admin']) && $uid !== $user['id']) {
            db()->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role, $uid]);
            flashSet('success', 'User role updated.');
        }
        header('Location: ' . BASE_URL . '/admin.php#users'); exit;
    }

    // ---- Delete a category ----
    if ($action === 'delete_category') {
        $cid = (int)($_POST['cat_id'] ?? 0);
        db()->prepare("DELETE FROM categories WHERE id=?")->execute([$cid]);
        flashSet('success', 'Category deleted.');
        header('Location: ' . BASE_URL . '/admin.php#categories'); exit;
    }
}

// ============================================================
// FETCH DATA FOR DISPLAY
// ============================================================

// Stats
$stats = [
    'users'      => (int)db()->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'threads'    => (int)db()->query("SELECT COUNT(*) FROM threads")->fetchColumn(),
    'replies'    => (int)db()->query("SELECT COUNT(*) FROM replies")->fetchColumn(),
    'categories' => (int)db()->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
    'pinned'     => (int)db()->query("SELECT COUNT(*) FROM threads WHERE is_pinned=1")->fetchColumn(),
    'locked'     => (int)db()->query("SELECT COUNT(*) FROM threads WHERE is_locked=1")->fetchColumn(),
];

// All threads (with author + category info)
$threads = db()->query("
    SELECT t.id, t.title, t.views, t.is_pinned, t.is_locked, t.created_at,
           u.username, u.id AS uid,
           c.name AS cat_name, c.icon AS cat_icon, c.color AS cat_color,
           (SELECT COUNT(*) FROM replies r WHERE r.thread_id = t.id) AS reply_cnt
    FROM threads t
    JOIN users u ON u.id = t.user_id
    JOIN categories c ON c.id = t.category_id
    ORDER BY t.is_pinned DESC, t.created_at DESC
    LIMIT 50
")->fetchAll();

// All users
$users = db()->query("
    SELECT u.*,
           (SELECT COUNT(*) FROM threads t WHERE t.user_id = u.id) AS thread_cnt,
           (SELECT COUNT(*) FROM replies r WHERE r.user_id = u.id) AS reply_cnt
    FROM users u
    ORDER BY u.created_at DESC
")->fetchAll();

// All categories
$categories = allCategories();

$pageTitle = 'Admin Dashboard';
require_once 'includes/header.php';
?>

<style>
/* ============================================================
   ADMIN DASHBOARD — Custom Styles
   ============================================================ */

/* Breadcrumb */
.admin-breadcrumb {
    font-size: .8rem;
    color: var(--n400);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: .4rem;
}
.admin-breadcrumb a { color: var(--blue); }

/* Admin banner */
.admin-banner {
    background: linear-gradient(135deg, #0747A6 0%, #0052CC 60%, #0065FF 100%);
    border-radius: var(--r8);
    padding: 1.75rem 2rem;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 2rem;
    gap: 1rem;
}
.admin-banner-title { font-size: 1.5rem; font-weight: 800; margin-bottom: .25rem; }
.admin-banner-sub   { font-size: .875rem; opacity: .8; }
.admin-badge {
    background: rgba(255,255,255,.15);
    border: 1px solid rgba(255,255,255,.3);
    border-radius: 20px;
    padding: .3rem .9rem;
    font-size: .78rem;
    font-weight: 700;
    letter-spacing: .04em;
}

/* Stat cards */
.admin-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}
.admin-stat {
    background: #fff;
    border: 1px solid var(--n75);
    border-radius: var(--r8);
    padding: 1.25rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: box-shadow .2s, transform .2s;
}
.admin-stat:hover { box-shadow: 0 4px 20px rgba(0,0,0,.08); transform: translateY(-2px); }
.admin-stat-icon {
    width: 44px; height: 44px;
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.3rem;
    flex-shrink: 0;
}
.sti-blue   { background: #E3F0FF; }
.sti-green  { background: #E3FCEF; }
.sti-orange { background: #FFF3E0; }
.sti-purple { background: #EAE6FF; }
.sti-red    { background: #FFEBE6; }
.sti-teal   { background: #E6FCFF; }
.admin-stat-val { font-size: 1.6rem; font-weight: 800; color: var(--n900); line-height: 1; }
.admin-stat-lbl { font-size: .75rem; color: var(--n400); margin-top: .2rem; }

/* Section tabs */
.admin-tabs {
    display: flex;
    gap: .5rem;
    margin-bottom: 1.5rem;
    border-bottom: 2px solid var(--n75);
    flex-wrap: wrap;
}
.admin-tab {
    padding: .65rem 1.25rem;
    font-weight: 700;
    font-size: .875rem;
    color: var(--n400);
    cursor: pointer;
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    transition: color .2s, border-color .2s;
    text-decoration: none;
}
.admin-tab:hover   { color: var(--blue); }
.admin-tab.active  { color: var(--blue); border-color: var(--blue); }

/* Quick-create panel */
.quick-panel {
    background: #fff;
    border: 1px solid var(--n75);
    border-radius: var(--r8);
    overflow: hidden;
    margin-bottom: 2rem;
}
.quick-panel-hd {
    background: linear-gradient(90deg, #0052CC, #0065FF);
    color: #fff;
    padding: .9rem 1.5rem;
    font-weight: 700;
    font-size: .95rem;
    display: flex;
    align-items: center;
    gap: .5rem;
}
.quick-panel-body { padding: 1.5rem; }

/* Data table */
.admin-table-wrap {
    background: #fff;
    border: 1px solid var(--n75);
    border-radius: var(--r8);
    overflow: hidden;
    margin-bottom: 2rem;
}
.admin-table-hd {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--n75);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}
.admin-table-title { font-weight: 800; font-size: 1rem; color: var(--n900); }
.admin-table-sub   { font-size: .8rem; color: var(--n400); margin-top: .15rem; }
.atbl { width: 100%; border-collapse: collapse; font-size: .875rem; }
.atbl thead th {
    background: #F4F5F7;
    padding: .65rem 1.25rem;
    text-align: left;
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .06em;
    color: var(--n400);
    white-space: nowrap;
    border-bottom: 1px solid var(--n75);
}
.atbl tbody td {
    padding: .8rem 1.25rem;
    border-bottom: 1px solid var(--n50);
    color: var(--n700);
    vertical-align: middle;
}
.atbl tbody tr:last-child td { border-bottom: none; }
.atbl tbody tr:hover td { background: #F8F9FF; }

/* Action buttons row */
.act-row { display: flex; gap: .4rem; flex-wrap: wrap; align-items: center; }
.btn-act {
    padding: .3rem .65rem;
    font-size: .75rem;
    font-weight: 700;
    border-radius: 5px;
    border: none;
    cursor: pointer;
    transition: opacity .2s, transform .2s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    white-space: nowrap;
}
.btn-act:hover { opacity: .85; transform: translateY(-1px); }
.ba-red    { background: #FFEBE6; color: #BF2600; }
.ba-blue   { background: #E3F0FF; color: #0052CC; }
.ba-green  { background: #E3FCEF; color: #006644; }
.ba-orange { background: #FFF3E0; color: #974F0C; }
.ba-purple { background: #EAE6FF; color: #403294; }

/* Role badge */
.role-badge {
    display: inline-block;
    padding: .2rem .6rem;
    border-radius: 20px;
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .04em;
    text-transform: uppercase;
}
.rb-admin { background: #FFEBE6; color: #BF2600; }
.rb-moderator { background: #EAE6FF; color: #403294; }
.rb-member { background: #F4F5F7; color: var(--n500); }

/* Pin/lock tags */
.tag-sm {
    display: inline-flex;
    align-items: center;
    gap: .2rem;
    padding: .15rem .5rem;
    border-radius: 4px;
    font-size: .7rem;
    font-weight: 700;
}
.ts-pin  { background: #FFF0B3; color: #974F0C; }
.ts-lock { background: #FFEBE6; color: #BF2600; }

/* Section anchors */
.sec-anchor { display: block; margin-top: -80px; padding-top: 80px; }

/* Search input */
.admin-search {
    padding: .5rem .9rem;
    border: 1px solid var(--n100);
    border-radius: var(--r6);
    font-size: .875rem;
    outline: none;
    width: 220px;
    transition: border-color .2s;
}
.admin-search:focus { border-color: var(--blue); }
</style>

<!-- Breadcrumb -->
<div class="admin-breadcrumb anim-1">
    <a href="<?= BASE_URL ?>/index.php">Home</a> ›
    <span>Admin Dashboard</span>
</div>

<!-- Admin Banner -->
<div class="admin-banner anim-1">
    <div>
        <div class="admin-banner-title">⚙ Admin Dashboard</div>
        <div class="admin-banner-sub">
            Logged in as <strong><?= e($user['username']) ?></strong> — Full administrative control
        </div>
    </div>
    <div style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:center;">
        <span class="admin-badge">🔐 Admin Access</span>
        <a href="<?= BASE_URL ?>/admin-users.php"      class="btn btn-ghost btn-sm" style="color:#fff;border-color:rgba(255,255,255,.4);">👥 Users</a>
        <a href="<?= BASE_URL ?>/admin-moderation.php" class="btn btn-ghost btn-sm" style="color:#fff;border-color:rgba(255,255,255,.4);">🛡 Moderation</a>
        <a href="<?= BASE_URL ?>/index.php"            class="btn btn-ghost btn-sm" style="color:#fff;border-color:rgba(255,255,255,.4);">← Forum</a>
    </div>
</div>

<!-- Stats Grid -->
<div class="admin-stats anim-2">
    <div class="admin-stat">
        <div class="admin-stat-icon sti-blue">👥</div>
        <div><div class="admin-stat-val"><?= $stats['users'] ?></div><div class="admin-stat-lbl">Total Users</div></div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-icon sti-green">💬</div>
        <div><div class="admin-stat-val"><?= $stats['threads'] ?></div><div class="admin-stat-lbl">Threads</div></div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-icon sti-orange">📝</div>
        <div><div class="admin-stat-val"><?= $stats['replies'] ?></div><div class="admin-stat-lbl">Replies</div></div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-icon sti-purple">🗂</div>
        <div><div class="admin-stat-val"><?= $stats['categories'] ?></div><div class="admin-stat-lbl">Categories</div></div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-icon sti-teal">📌</div>
        <div><div class="admin-stat-val"><?= $stats['pinned'] ?></div><div class="admin-stat-lbl">Pinned</div></div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-icon sti-red">🔒</div>
        <div><div class="admin-stat-val"><?= $stats['locked'] ?></div><div class="admin-stat-lbl">Locked</div></div>
    </div>
</div>

<!-- Section Tabs -->
<div class="admin-tabs anim-2">
    <a href="#quick"      class="admin-tab active" onclick="showTab('quick',this)">⚡ Quick Post</a>
    <a href="#threads"    class="admin-tab"         onclick="showTab('threads',this)">💬 Threads</a>
    <a href="#users"      class="admin-tab"         onclick="showTab('users',this)">👥 Users</a>
    <a href="#categories" class="admin-tab"         onclick="showTab('categories',this)">🗂 Categories</a>
    <a href="<?= BASE_URL ?>/admin-users.php"      class="admin-tab" style="margin-left:auto;">👥 Full User Mgmt →</a>
    <a href="<?= BASE_URL ?>/admin-moderation.php" class="admin-tab">🛡 Moderation Panel →</a>
</div>

<!-- ============================================================
     TAB 1: QUICK POST
     ============================================================ -->
<div id="tab-quick" class="anim-3">
    <span class="sec-anchor" id="quick"></span>

    <div class="quick-panel">
        <div class="quick-panel-hd">⚡ Quick Thread Creator — Admin Only</div>
        <div class="quick-panel-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="create_thread">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Category <span class="required">*</span></label>
                        <select name="cat_id" class="form-control" required>
                            <option value="">— Select —</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= e($c['icon']) ?> <?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Thread Title <span class="required">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="Enter a descriptive title..." maxlength="200" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Content <span class="required">*</span></label>
                    <textarea name="body" rows="6" class="form-control" placeholder="Write your thread content here…" required></textarea>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;padding-top:.75rem;border-top:1px solid var(--n75);">
                    <label style="display:flex;align-items:center;gap:.5rem;font-size:.875rem;font-weight:600;cursor:pointer;">
                        <input type="checkbox" name="is_pinned" style="width:16px;height:16px;accent-color:var(--blue);">
                        📌 Pin this thread to the top
                    </label>
                    <button type="submit" class="btn btn-primary">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        Publish Thread
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================
     TAB 2: MANAGE THREADS
     ============================================================ -->
<div id="tab-threads" style="display:none;" class="anim-3">
    <span class="sec-anchor" id="threads"></span>

    <div class="admin-table-wrap">
        <div class="admin-table-hd">
            <div>
                <div class="admin-table-title">💬 All Threads</div>
                <div class="admin-table-sub"><?= count($threads) ?> total — showing latest 50</div>
            </div>
            <input type="text" class="admin-search" placeholder="Search threads…" oninput="filterTable(this,'thread-tbody')">
        </div>
        <div style="overflow-x:auto;">
            <table class="atbl">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Author</th>
                        <th>Replies</th>
                        <th>Views</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="thread-tbody">
                <?php foreach ($threads as $t): ?>
                <tr>
                    <td style="color:var(--n300);font-size:.78rem;"><?= $t['id'] ?></td>
                    <td style="max-width:260px;">
                        <a href="<?= BASE_URL ?>/thread.php?id=<?= $t['id'] ?>" style="font-weight:700;color:var(--n900);text-decoration:none;" target="_blank">
                            <?= e(mb_strimwidth($t['title'], 0, 55, '…')) ?>
                        </a>
                    </td>
                    <td>
                        <span style="color:<?= e($t['cat_color']) ?>;font-weight:600;font-size:.8rem;">
                            <?= e($t['cat_icon']) ?> <?= e($t['cat_name']) ?>
                        </span>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/profile.php?id=<?= $t['uid'] ?>" style="font-weight:600;color:var(--blue);">
                            <?= e($t['username']) ?>
                        </a>
                    </td>
                    <td style="text-align:center;font-weight:700;"><?= $t['reply_cnt'] ?></td>
                    <td style="text-align:center;"><?= number_format($t['views']) ?></td>
                    <td>
                        <div style="display:flex;gap:.3rem;flex-wrap:wrap;">
                            <?php if ($t['is_pinned']): ?><span class="tag-sm ts-pin">📌 Pinned</span><?php endif; ?>
                            <?php if ($t['is_locked']): ?><span class="tag-sm ts-lock">🔒 Locked</span><?php endif; ?>
                            <?php if (!$t['is_pinned'] && !$t['is_locked']): ?>
                                <span style="font-size:.78rem;color:var(--n300);">Normal</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td style="font-size:.78rem;white-space:nowrap;"><?= timeAgo($t['created_at']) ?></td>
                    <td>
                        <div class="act-row">
                            <!-- Pin/Unpin -->
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="toggle_pin">
                                <input type="hidden" name="thread_id" value="<?= $t['id'] ?>">
                                <button type="submit" class="btn-act ba-orange" title="<?= $t['is_pinned'] ? 'Unpin' : 'Pin' ?>">
                                    <?= $t['is_pinned'] ? '📌 Unpin' : '📌 Pin' ?>
                                </button>
                            </form>
                            <!-- Lock/Unlock -->
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="toggle_lock">
                                <input type="hidden" name="thread_id" value="<?= $t['id'] ?>">
                                <button type="submit" class="btn-act ba-purple" title="<?= $t['is_locked'] ? 'Unlock' : 'Lock' ?>">
                                    <?= $t['is_locked'] ? '🔓 Unlock' : '🔒 Lock' ?>
                                </button>
                            </form>
                            <!-- View -->
                            <a href="<?= BASE_URL ?>/thread.php?id=<?= $t['id'] ?>" class="btn-act ba-blue" target="_blank">👁 View</a>
                            <!-- Delete -->
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this thread and all its replies?');">
                                <input type="hidden" name="action" value="delete_thread">
                                <input type="hidden" name="thread_id" value="<?= $t['id'] ?>">
                                <button type="submit" class="btn-act ba-red">🗑 Delete</button>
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
     TAB 3: MANAGE USERS
     ============================================================ -->
<div id="tab-users" style="display:none;" class="anim-3">
    <span class="sec-anchor" id="users"></span>

    <div class="admin-table-wrap">
        <div class="admin-table-hd">
            <div>
                <div class="admin-table-title">👥 All Users</div>
                <div class="admin-table-sub"><?= count($users) ?> registered members</div>
            </div>
            <input type="text" class="admin-search" placeholder="Search users…" oninput="filterTable(this,'user-tbody')">
        </div>
        <div style="overflow-x:auto;">
            <table class="atbl">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Reputation</th>
                        <th>Threads</th>
                        <th>Replies</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="user-tbody">
                <?php foreach ($users as $u): ?>
                <tr>
                    <td style="color:var(--n300);font-size:.78rem;"><?= $u['id'] ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:.6rem;">
                            <img src="<?= avatarUrl($u['avatar'], $u['username']) ?>" 
                                 style="width:32px;height:32px;border-radius:50%;object-fit:cover;" alt="">
                            <div>
                                <a href="<?= BASE_URL ?>/profile.php?id=<?= $u['id'] ?>" style="font-weight:700;color:var(--n900);text-decoration:none;">
                                    <?= e($u['username']) ?>
                                </a>
                                <?php if ($u['id'] === $user['id']): ?>
                                    <span style="font-size:.68rem;color:var(--blue);font-weight:700;"> (You)</span>
                                <?php endif; ?>
                                <?php if ($u['full_name']): ?>
                                    <div style="font-size:.75rem;color:var(--n400);"><?= e($u['full_name']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td style="font-size:.8rem;color:var(--n500);"><?= e($u['email']) ?></td>
                    <td>
                        <span class="role-badge rb-<?= $u['role'] ?>"><?= $u['role'] ?></span>
                    </td>
                    <td style="font-weight:700;text-align:center;">⭐ <?= $u['reputation'] ?></td>
                    <td style="text-align:center;"><?= $u['thread_cnt'] ?></td>
                    <td style="text-align:center;"><?= $u['reply_cnt'] ?></td>
                    <td style="font-size:.78rem;white-space:nowrap;"><?= timeAgo($u['created_at']) ?></td>
                    <td>
                        <div class="act-row">
                            <!-- Change Role -->
                            <?php if ($u['id'] !== $user['id']): ?>
                            <form method="POST" style="display:inline;display:flex;gap:.3rem;align-items:center;">
                                <input type="hidden" name="action" value="change_role">
                                <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                                <select name="role" class="form-control" style="padding:.25rem .5rem;font-size:.75rem;height:auto;width:auto;">
                                    <option value="member"    <?= $u['role']==='member'    ?'selected':'' ?>>Member</option>
                                    <option value="moderator" <?= $u['role']==='moderator' ?'selected':'' ?>>Moderator</option>
                                    <option value="admin"     <?= $u['role']==='admin'     ?'selected':'' ?>>Admin</option>
                                </select>
                                <button type="submit" class="btn-act ba-blue">✓ Save</button>
                            </form>
                            <!-- Delete User -->
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Permanently delete this user and all their content?');">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn-act ba-red">🗑 Delete</button>
                            </form>
                            <?php else: ?>
                                <span style="font-size:.75rem;color:var(--n300);">— Your account —</span>
                            <?php endif; ?>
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
     TAB 4: MANAGE CATEGORIES
     ============================================================ -->
<div id="tab-categories" style="display:none;" class="anim-3">
    <span class="sec-anchor" id="categories"></span>

    <!-- Add new category form -->
    <div class="quick-panel" style="margin-bottom:1.5rem;">
        <div class="quick-panel-hd">🗂 Add New Category</div>
        <div class="quick-panel-body">
            <form method="POST" action="">
                <input type="hidden" name="action" value="create_category">
                <div style="display:grid;grid-template-columns:1fr 1fr 80px 140px;gap:1rem;align-items:end;">
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Category Name <span class="required">*</span></label>
                        <input type="text" name="cat_name" class="form-control" placeholder="e.g. Gaming" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Description</label>
                        <input type="text" name="cat_desc" class="form-control" placeholder="Short description…">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Icon (emoji)</label>
                        <input type="text" name="cat_icon" class="form-control" placeholder="🎮" maxlength="4" style="text-align:center;font-size:1.2rem;">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label class="form-label">Color</label>
                        <div style="display:flex;gap:.5rem;align-items:center;">
                            <input type="color" name="cat_color" value="#0052CC" style="width:44px;height:38px;border:1px solid var(--n100);border-radius:6px;padding:2px;cursor:pointer;">
                            <button type="submit" class="btn btn-primary btn-sm" style="white-space:nowrap;">+ Add</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Categories table -->
    <div class="admin-table-wrap">
        <div class="admin-table-hd">
            <div>
                <div class="admin-table-title">All Categories</div>
                <div class="admin-table-sub"><?= count($categories) ?> categories</div>
            </div>
        </div>
        <div style="overflow-x:auto;">
            <table class="atbl">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Category</th>
                        <th>Slug</th>
                        <th>Color</th>
                        <th>Threads</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($categories as $c): ?>
                <tr>
                    <td style="color:var(--n300);font-size:.78rem;"><?= $c['id'] ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:.6rem;">
                            <div style="width:36px;height:36px;border-radius:8px;background:<?= e($c['color']) ?>22;
                                        display:flex;align-items:center;justify-content:center;font-size:1.2rem;flex-shrink:0;">
                                <?= e($c['icon']) ?>
                            </div>
                            <div>
                                <div style="font-weight:700;color:var(--n900);"><?= e($c['name']) ?></div>
                                <div style="font-size:.75rem;color:var(--n400);"><?= e($c['description']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td style="font-family:monospace;font-size:.8rem;color:var(--n500);"><?= e($c['slug']) ?></td>
                    <td>
                        <div style="display:flex;align-items:center;gap:.5rem;">
                            <div style="width:18px;height:18px;border-radius:4px;background:<?= e($c['color']) ?>;"></div>
                            <span style="font-size:.78rem;font-family:monospace;"><?= e($c['color']) ?></span>
                        </div>
                    </td>
                    <td style="text-align:center;font-weight:700;"><?= $c['thread_count'] ?></td>
                    <td>
                        <div class="act-row">
                            <a href="<?= BASE_URL ?>/threads.php?category=<?= e($c['slug']) ?>" class="btn-act ba-blue" target="_blank">👁 View</a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this category? All threads inside will also be deleted!');">
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="cat_id" value="<?= $c['id'] ?>">
                                <button type="submit" class="btn-act ba-red">🗑 Delete</button>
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

<script>
// ============================================================
// Tab Switching
// ============================================================
function showTab(tabId, clickedLink) {
    // Hide all tab panels
    document.querySelectorAll('[id^="tab-"]').forEach(el => el.style.display = 'none');
    // Show selected
    document.getElementById('tab-' + tabId).style.display = 'block';
    // Update active tab link
    document.querySelectorAll('.admin-tab').forEach(t => t.classList.remove('active'));
    clickedLink.classList.add('active');
}

// ============================================================
// Live search / filter for tables
// ============================================================
function filterTable(input, tbodyId) {
    const q = input.value.toLowerCase();
    document.querySelectorAll('#' + tbodyId + ' tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
}

// Auto-open the correct tab based on URL hash
window.addEventListener('DOMContentLoaded', () => {
    const hash = window.location.hash.replace('#', '');
    const validTabs = ['quick', 'threads', 'users', 'categories'];
    if (validTabs.includes(hash)) {
        const link = document.querySelector(`.admin-tab[href="#${hash}"]`);
        if (link) showTab(hash, link);
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>
