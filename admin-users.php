<?php
// admin-users.php — NexusForum Admin User Management
// Full add, edit, delete, and role management for all users
require_once 'includes/config.php';
requireLogin();

$user = auth();

// Block non-admins
if ($user['role'] !== 'admin') {
    flashSet('error', 'Access denied. Admins only.');
    header('Location: ' . BASE_URL . '/index.php');
    exit;
}

$errors  = [];
$success = '';

// ============================================================
// HANDLE POST ACTIONS
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ---- ADD NEW USER ----
    if ($action === 'add_user') {
        $username  = trim($_POST['username'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $password  = $_POST['password'] ?? '';
        $role      = $_POST['role'] ?? 'member';
        $bio       = trim($_POST['bio'] ?? '');

        // Validation
        if (strlen($username) < 3)  $errors[] = 'Username must be at least 3 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if (strlen($password) < 6)  $errors[] = 'Password must be at least 6 characters.';
        if (!in_array($role, ['member','moderator','admin'])) $errors[] = 'Invalid role selected.';

        // Check duplicates
        if (empty($errors)) {
            $chk = db()->prepare("SELECT id FROM users WHERE username=? OR email=?");
            $chk->execute([$username, $email]);
            if ($chk->fetch()) $errors[] = 'Username or email already exists.';
        }

        if (empty($errors)) {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $st = db()->prepare("INSERT INTO users (username, email, password_hash, full_name, bio, role) VALUES (?,?,?,?,?,?)");
            $st->execute([$username, $email, $hash, $full_name, $bio, $role]);
            flashSet('success', "User '$username' created successfully!");
            header('Location: ' . BASE_URL . '/admin-users.php'); exit;
        }
    }

    // ---- SAVE EDITED USER ----
    if ($action === 'edit_user') {
        $uid       = (int)($_POST['uid'] ?? 0);
        $username  = trim($_POST['username'] ?? '');
        $email     = trim($_POST['email'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $role      = $_POST['role'] ?? 'member';
        $bio       = trim($_POST['bio'] ?? '');
        $rep       = (int)($_POST['reputation'] ?? 0);
        $newpass   = $_POST['new_password'] ?? '';

        if (strlen($username) < 3) $errors[] = 'Username must be at least 3 characters.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
        if (!in_array($role, ['member','moderator','admin'])) $errors[] = 'Invalid role.';
        if ($newpass && strlen($newpass) < 6) $errors[] = 'New password must be at least 6 characters.';

        // Check duplicate username/email for OTHER users
        if (empty($errors)) {
            $chk = db()->prepare("SELECT id FROM users WHERE (username=? OR email=?) AND id != ?");
            $chk->execute([$username, $email, $uid]);
            if ($chk->fetch()) $errors[] = 'Username or email already taken by another user.';
        }

        if (empty($errors)) {
            if ($newpass) {
                $hash = password_hash($newpass, PASSWORD_BCRYPT, ['cost' => 12]);
                db()->prepare("UPDATE users SET username=?,email=?,full_name=?,bio=?,role=?,reputation=?,password_hash=? WHERE id=?")
                    ->execute([$username,$email,$full_name,$bio,$role,$rep,$hash,$uid]);
            } else {
                db()->prepare("UPDATE users SET username=?,email=?,full_name=?,bio=?,role=?,reputation=? WHERE id=?")
                    ->execute([$username,$email,$full_name,$bio,$role,$rep,$uid]);
            }
            // Refresh session if editing self
            if ($uid === $user['id']) {
                $fresh = db()->prepare("SELECT * FROM users WHERE id=?");
                $fresh->execute([$uid]);
                $_SESSION['user'] = $fresh->fetch();
            }
            flashSet('success', "User '$username' updated successfully!");
            header('Location: ' . BASE_URL . '/admin-users.php'); exit;
        }
    }

    // ---- DELETE USER ----
    if ($action === 'delete_user') {
        $uid = (int)($_POST['uid'] ?? 0);
        if ($uid === $user['id']) {
            flashSet('error', 'You cannot delete your own account.');
        } else {
            $uname = db()->prepare("SELECT username FROM users WHERE id=?");
            $uname->execute([$uid]);
            $name = $uname->fetchColumn();
            db()->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
            flashSet('success', "User '$name' deleted.");
        }
        header('Location: ' . BASE_URL . '/admin-users.php'); exit;
    }

    // ---- RESET PASSWORD ----
    if ($action === 'reset_password') {
        $uid     = (int)($_POST['uid'] ?? 0);
        $newpass = $_POST['reset_pass'] ?? '';
        if (strlen($newpass) < 6) {
            flashSet('error', 'Password must be at least 6 characters.');
        } else {
            $hash = password_hash($newpass, PASSWORD_BCRYPT, ['cost' => 12]);
            db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$hash, $uid]);
            flashSet('success', 'Password reset successfully.');
        }
        header('Location: ' . BASE_URL . '/admin-users.php'); exit;
    }

    // ---- ADJUST REPUTATION ----
    if ($action === 'adjust_rep') {
        $uid    = (int)($_POST['uid'] ?? 0);
        $amount = (int)($_POST['amount'] ?? 0);
        db()->prepare("UPDATE users SET reputation = reputation + ? WHERE id=?")->execute([$amount, $uid]);
        flashSet('success', 'Reputation updated.');
        header('Location: ' . BASE_URL . '/admin-users.php'); exit;
    }
}

// ============================================================
// FETCH DATA
// ============================================================
$search   = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? '';
$editId   = (int)($_GET['edit'] ?? 0);
$editUser = null;

// Load user being edited
if ($editId) {
    $es = db()->prepare("SELECT * FROM users WHERE id=?");
    $es->execute([$editId]);
    $editUser = $es->fetch();
}

// Build user query with optional search/filter
$where  = [];
$params = [];
if ($search) {
    $where[]  = "(username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($roleFilter) {
    $where[]  = "role = ?";
    $params[] = $roleFilter;
}
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$users = db()->prepare("
    SELECT u.*,
        (SELECT COUNT(*) FROM threads t WHERE t.user_id = u.id) AS thread_cnt,
        (SELECT COUNT(*) FROM replies r WHERE r.user_id = u.id) AS reply_cnt
    FROM users u
    $whereSQL
    ORDER BY u.created_at DESC
");
$users->execute($params);
$users = $users->fetchAll();

// Summary counts
$roleCounts = db()->query("SELECT role, COUNT(*) as cnt FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);

$pageTitle = 'User Management — Admin';
require_once 'includes/header.php';
?>

<style>
/* ── Admin shared styles ── */
.adm-wrap { max-width: 1200px; margin: 0 auto; }
.adm-banner {
    background: linear-gradient(135deg,#0747A6,#0052CC 60%,#0065FF);
    border-radius: 10px; padding: 1.5rem 2rem; color:#fff;
    display:flex; align-items:center; justify-content:space-between;
    margin-bottom:1.75rem; gap:1rem; flex-wrap:wrap;
}
.adm-banner-title { font-size:1.4rem; font-weight:800; }
.adm-banner-sub   { font-size:.85rem; opacity:.8; margin-top:.2rem; }
.adm-nav { display:flex; gap:.5rem; margin-bottom:1.5rem; flex-wrap:wrap; }
.adm-nav a {
    padding:.55rem 1.1rem; font-size:.85rem; font-weight:700;
    border-radius:6px; color:var(--n500); background:#F4F5F7;
    text-decoration:none; transition:all .2s;
}
.adm-nav a:hover, .adm-nav a.active { background:var(--blue-800); color:#fff; }

/* Summary cards */
.sum-row { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:.9rem; margin-bottom:1.75rem; }
.sum-card {
    background:#fff; border:1px solid var(--n75); border-radius:10px;
    padding:1.1rem 1.4rem; display:flex; align-items:center; gap:.9rem;
}
.sum-icon { width:40px;height:40px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:1.15rem;flex-shrink:0; }
.si-b{background:#E3F0FF;} .si-g{background:#E3FCEF;} .si-p{background:#EAE6FF;} .si-r{background:#FFEBE6;}
.sum-val { font-size:1.5rem;font-weight:800;color:var(--n900);line-height:1; }
.sum-lbl { font-size:.72rem;color:var(--n400);margin-top:.15rem; }

/* Panel */
.panel {
    background:#fff; border:1px solid var(--n75); border-radius:10px;
    overflow:hidden; margin-bottom:1.5rem;
}
.panel-hd {
    padding:.9rem 1.5rem; border-bottom:1px solid var(--n75);
    display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap;
}
.panel-title { font-weight:800; font-size:1rem; color:var(--n900); }
.panel-sub   { font-size:.78rem; color:var(--n400); margin-top:.1rem; }
.panel-body  { padding:1.5rem; }

/* Form grid */
.fg2 { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
.fg3 { display:grid; grid-template-columns:1fr 1fr 1fr; gap:1rem; }
@media(max-width:640px){ .fg2,.fg3{ grid-template-columns:1fr; } }

/* Table */
.utbl { width:100%;border-collapse:collapse;font-size:.875rem; }
.utbl thead th {
    background:#F4F5F7; padding:.6rem 1.1rem; text-align:left;
    font-size:.7rem;font-weight:700;text-transform:uppercase;
    letter-spacing:.06em;color:var(--n400);border-bottom:1px solid var(--n75);
    white-space:nowrap;
}
.utbl tbody td { padding:.75rem 1.1rem;border-bottom:1px solid var(--n50);vertical-align:middle;color:var(--n700); }
.utbl tbody tr:last-child td { border-bottom:none; }
.utbl tbody tr:hover td { background:#F8F9FF; }

/* Role badge */
.rb { display:inline-block;padding:.2rem .65rem;border-radius:20px;font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.04em; }
.rb-admin     { background:#FFEBE6;color:#BF2600; }
.rb-moderator { background:#EAE6FF;color:#403294; }
.rb-member    { background:#F4F5F7;color:var(--n500); }

/* Action buttons */
.ab { display:inline-flex;align-items:center;gap:.25rem;padding:.28rem .6rem;font-size:.73rem;font-weight:700;border-radius:5px;border:none;cursor:pointer;text-decoration:none;transition:all .15s;white-space:nowrap; }
.ab:hover { transform:translateY(-1px);opacity:.88; }
.ab-blue   { background:#E3F0FF;color:#0052CC; }
.ab-red    { background:#FFEBE6;color:#BF2600; }
.ab-green  { background:#E3FCEF;color:#006644; }
.ab-orange { background:#FFF3E0;color:#974F0C; }
.ab-purple { background:#EAE6FF;color:#403294; }

/* Search/filter bar */
.filter-bar { display:flex;gap:.75rem;align-items:center;flex-wrap:wrap; }
.filter-bar input, .filter-bar select {
    padding:.5rem .9rem;border:1px solid var(--n100);border-radius:6px;
    font-size:.875rem;outline:none;transition:border-color .2s;
    font-family:inherit;
}
.filter-bar input:focus, .filter-bar select:focus { border-color:var(--blue); }
.filter-bar input { width:220px; }

/* Edit form highlight */
.edit-active { border-color:var(--blue)!important; box-shadow:0 0 0 3px rgba(0,82,204,.12); }

/* Modal-style inline edit */
.edit-banner {
    background:linear-gradient(90deg,#E3F0FF,#EAE6FF);
    border:1px solid #B3D4FF; border-radius:8px;
    padding:.75rem 1.25rem; margin-bottom:1.25rem;
    display:flex;align-items:center;gap:.75rem;font-size:.875rem;font-weight:600;color:#0052CC;
}
</style>

<div class="adm-wrap">

<!-- Banner -->
<div class="adm-banner">
    <div>
        <div class="adm-banner-title">👥 User Management</div>
        <div class="adm-banner-sub">Add, edit, delete users and manage roles</div>
    </div>
    <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
        <a href="<?= BASE_URL ?>/admin.php" class="btn btn-ghost btn-sm" style="color:#fff;border-color:rgba(255,255,255,.35);">← Dashboard</a>
        <a href="<?= BASE_URL ?>/admin-moderation.php" class="btn btn-ghost btn-sm" style="color:#fff;border-color:rgba(255,255,255,.35);">🛡 Moderation</a>
    </div>
</div>

<!-- Sub-nav -->
<div class="adm-nav">
    <a href="<?= BASE_URL ?>/admin.php">⚙ Dashboard</a>
    <a href="<?= BASE_URL ?>/admin-users.php" class="active">👥 Users</a>
    <a href="<?= BASE_URL ?>/admin-moderation.php">🛡 Moderation</a>
</div>

<!-- Summary Cards -->
<div class="sum-row">
    <div class="sum-card">
        <div class="sum-icon si-b">👥</div>
        <div><div class="sum-val"><?= array_sum($roleCounts) ?></div><div class="sum-lbl">Total Users</div></div>
    </div>
    <div class="sum-card">
        <div class="sum-icon si-r">🔴</div>
        <div><div class="sum-val"><?= $roleCounts['admin'] ?? 0 ?></div><div class="sum-lbl">Admins</div></div>
    </div>
    <div class="sum-card">
        <div class="sum-icon si-p">🟣</div>
        <div><div class="sum-val"><?= $roleCounts['moderator'] ?? 0 ?></div><div class="sum-lbl">Moderators</div></div>
    </div>
    <div class="sum-card">
        <div class="sum-icon si-g">🟢</div>
        <div><div class="sum-val"><?= $roleCounts['member'] ?? 0 ?></div><div class="sum-lbl">Members</div></div>
    </div>
</div>

<!-- ============================================================
     ADD / EDIT USER FORM
     ============================================================ -->
<div class="panel <?= $editUser ? 'edit-active' : '' ?>">
    <div class="panel-hd">
        <div>
            <div class="panel-title"><?= $editUser ? '✏️ Edit User' : '➕ Add New User' ?></div>
            <div class="panel-sub"><?= $editUser ? 'Editing: <strong>' . e($editUser['username']) . '</strong>' : 'Create a new account with any role' ?></div>
        </div>
        <?php if ($editUser): ?>
            <a href="<?= BASE_URL ?>/admin-users.php" class="ab ab-orange">✕ Cancel Edit</a>
        <?php endif; ?>
    </div>
    <div class="panel-body">

        <?php if ($editUser): ?>
        <div class="edit-banner">
            <span>✏️</span>
            <span>You are editing <strong><?= e($editUser['username']) ?></strong> (ID: <?= $editUser['id'] ?>). Leave "New Password" blank to keep existing password.</span>
        </div>
        <?php endif; ?>

        <!-- Display validation errors -->
        <?php if ($errors): ?>
            <div style="background:#FFEBE6;color:#BF2600;border:1px solid #FFBDAD;border-radius:7px;padding:.8rem 1rem;margin-bottom:1.25rem;font-size:.875rem;font-weight:600;">
                ⚠ <?= e($errors[0]) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="action" value="<?= $editUser ? 'edit_user' : 'add_user' ?>">
            <?php if ($editUser): ?>
                <input type="hidden" name="uid" value="<?= $editUser['id'] ?>">
            <?php endif; ?>

            <div class="fg3" style="margin-bottom:1rem;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Username <span class="required">*</span></label>
                    <input type="text" name="username" class="form-control"
                           value="<?= e($editUser['username'] ?? $_POST['username'] ?? '') ?>"
                           placeholder="e.g. markdavis" required minlength="3">
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Email Address <span class="required">*</span></label>
                    <input type="email" name="email" class="form-control"
                           value="<?= e($editUser['email'] ?? $_POST['email'] ?? '') ?>"
                           placeholder="user@example.com" required>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="full_name" class="form-control"
                           value="<?= e($editUser['full_name'] ?? $_POST['full_name'] ?? '') ?>"
                           placeholder="e.g. Eugene Mote">
                </div>
            </div>

            <div class="fg3" style="margin-bottom:1rem;">
                <div class="form-group" style="margin:0;">
                    <label class="form-label"><?= $editUser ? 'New Password' : 'Password' ?> <?= $editUser ? '' : '<span class="required">*</span>' ?></label>
                    <input type="password" name="<?= $editUser ? 'new_password' : 'password' ?>" class="form-control"
                           placeholder="<?= $editUser ? 'Leave blank to keep current' : 'Minimum 6 characters' ?>"
                           <?= $editUser ? '' : 'required minlength="6"' ?>>
                </div>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Role <span class="required">*</span></label>
                    <select name="role" class="form-control" required>
                        <option value="member"    <?= ($editUser['role']??'member')==='member'    ?'selected':'' ?>>👤 Member</option>
                        <option value="moderator" <?= ($editUser['role']??'')==='moderator' ?'selected':'' ?>>🛡 Moderator</option>
                        <option value="admin"     <?= ($editUser['role']??'')==='admin'     ?'selected':'' ?>>🔐 Admin</option>
                    </select>
                </div>
                <?php if ($editUser): ?>
                <div class="form-group" style="margin:0;">
                    <label class="form-label">Reputation Points</label>
                    <input type="number" name="reputation" class="form-control"
                           value="<?= $editUser['reputation'] ?>" min="0">
                </div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label">Bio / About</label>
                <textarea name="bio" rows="3" class="form-control"
                          placeholder="Short description about this user…"><?= e($editUser['bio'] ?? '') ?></textarea>
            </div>

            <div style="display:flex;gap:.75rem;justify-content:flex-end;padding-top:.75rem;border-top:1px solid var(--n75);">
                <?php if ($editUser): ?>
                    <a href="<?= BASE_URL ?>/admin-users.php" class="btn btn-ghost btn-sm">Cancel</a>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary">
                    <?= $editUser ? '💾 Save Changes' : '➕ Create User' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ============================================================
     USER TABLE
     ============================================================ -->
<div class="panel">
    <div class="panel-hd">
        <div>
            <div class="panel-title">All Users <span style="font-size:.8rem;color:var(--n400);font-weight:400;">(<?= count($users) ?> shown)</span></div>
        </div>
        <!-- Search & Filter Bar -->
        <form method="GET" class="filter-bar">
            <input type="text" name="search" placeholder="Search name, email…"
                   value="<?= e($search) ?>">
            <select name="role">
                <option value="">All Roles</option>
                <option value="admin"     <?= $roleFilter==='admin'     ?'selected':'' ?>>🔐 Admin</option>
                <option value="moderator" <?= $roleFilter==='moderator' ?'selected':'' ?>>🛡 Moderator</option>
                <option value="member"    <?= $roleFilter==='member'    ?'selected':'' ?>>👤 Member</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Filter</button>
            <?php if ($search || $roleFilter): ?>
                <a href="<?= BASE_URL ?>/admin-users.php" class="btn btn-ghost btn-sm">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div style="overflow-x:auto;">
        <table class="utbl">
            <thead>
                <tr>
                    <th>#</th>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Rep</th>
                    <th>Threads</th>
                    <th>Replies</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="9" style="text-align:center;padding:2rem;color:var(--n300);">No users found.</td></tr>
            <?php endif; ?>
            <?php foreach ($users as $u): ?>
            <tr style="<?= $u['id']===$editId ? 'background:#EBF2FF;' : '' ?>">
                <td style="color:var(--n300);font-size:.75rem;"><?= $u['id'] ?></td>
                <td>
                    <div style="display:flex;align-items:center;gap:.6rem;">
                        <img src="<?= avatarUrl($u['avatar'], $u['username']) ?>"
                             style="width:34px;height:34px;border-radius:50%;object-fit:cover;flex-shrink:0;" alt="">
                        <div>
                            <div style="font-weight:700;color:var(--n900);">
                                <?= e($u['username']) ?>
                                <?php if ($u['id']===$user['id']): ?>
                                    <span style="font-size:.68rem;color:var(--blue);"> (You)</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($u['full_name']): ?>
                                <div style="font-size:.73rem;color:var(--n400);"><?= e($u['full_name']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </td>
                <td style="font-size:.8rem;color:var(--n500);"><?= e($u['email']) ?></td>
                <td><span class="rb rb-<?= $u['role'] ?>"><?= $u['role'] ?></span></td>
                <td style="font-weight:700;text-align:center;">⭐ <?= $u['reputation'] ?></td>
                <td style="text-align:center;"><?= $u['thread_cnt'] ?></td>
                <td style="text-align:center;"><?= $u['reply_cnt'] ?></td>
                <td style="font-size:.75rem;white-space:nowrap;"><?= timeAgo($u['created_at']) ?></td>
                <td>
                    <div style="display:flex;gap:.3rem;flex-wrap:wrap;align-items:center;">

                        <!-- Edit button — goes to same page with ?edit=ID -->
                        <a href="<?= BASE_URL ?>/admin-users.php?edit=<?= $u['id'] ?>#edit-form"
                           class="ab ab-blue">✏️ Edit</a>

                        <!-- View profile -->
                        <a href="<?= BASE_URL ?>/profile.php?id=<?= $u['id'] ?>"
                           class="ab ab-green" target="_blank">👁 View</a>

                        <?php if ($u['id'] !== $user['id']): ?>

                        <!-- Quick reset password inline -->
                        <button class="ab ab-orange"
                                onclick="toggleReset(<?= $u['id'] ?>)">🔑 Reset</button>

                        <!-- Delete -->
                        <form method="POST" style="display:inline;"
                              onsubmit="return confirm('Delete <?= e($u['username']) ?> and ALL their content permanently?');">
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                            <button type="submit" class="ab ab-red">🗑 Delete</button>
                        </form>

                        <?php endif; ?>
                    </div>

                    <!-- Inline password reset form (hidden by default) -->
                    <div id="reset-<?= $u['id'] ?>" style="display:none;margin-top:.5rem;">
                        <form method="POST" style="display:flex;gap:.4rem;align-items:center;">
                            <input type="hidden" name="action" value="reset_password">
                            <input type="hidden" name="uid" value="<?= $u['id'] ?>">
                            <input type="password" name="reset_pass" class="form-control"
                                   placeholder="New password (min 6)" minlength="6" required
                                   style="padding:.35rem .7rem;font-size:.8rem;height:auto;width:190px;">
                            <button type="submit" class="ab ab-orange">✓ Set</button>
                            <button type="button" class="ab ab-red"
                                    onclick="toggleReset(<?= $u['id'] ?>)">✕</button>
                        </form>
                    </div>

                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</div><!-- /.adm-wrap -->

<script>
// Toggle the inline password reset box
function toggleReset(id) {
    const el = document.getElementById('reset-' + id);
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
// Auto-scroll to edit form when editing
if (window.location.search.includes('edit=')) {
    document.querySelector('.panel.edit-active')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
</script>

<?php require_once 'includes/footer.php'; ?>
