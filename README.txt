============================================================
  NexusForum — Community Forum Web Application
  Student : NGWA PRINCE MARK DAVIS
  Class   : IAI Cameroon | BA2A | Group 9
  Stack   : PHP · MySQL · HTML · CSS
============================================================

FEATURES IMPLEMENTED
─────────────────────
  ✅ 1. Login screen/feature         → login.php
  ✅ 2. Thread List screen/feature   → threads.php
  ✅ 3. Thread Detail screen/feature → thread.php
  ✅ 4. Reply screen/feature         → thread.php (reply form)
  ✅ 5. Upvote screen/feature        → vote.php (on threads & replies)
  ✅ 6. Profile screen/feature       → profile.php + profile-edit.php

EXTRA FEATURES
──────────────
  • User registration with validation
  • Category browsing & filtering
  • Search & sort (Latest, Top Voted, Most Replied, Most Viewed)
  • Thread creation, editing, deletion
  • Reply deletion
  • Avatar photo upload (JPG/PNG/WebP, max 2MB)
  • Reputation system (earn points for posting & getting votes)
  • Admin/Moderator role badges
  • Pinned & locked thread support
  • Responsive design (mobile friendly)
  • Flash notification messages
  • Breadcrumb navigation
  • Pagination
  • View counter on threads

FILE STRUCTURE
──────────────
  forum/
  ├── database.sql          ← Run this FIRST in MySQL
  ├── index.php             ← Home page
  ├── login.php             ← Login
  ├── register.php          ← Registration
  ├── logout.php            ← Logout
  ├── threads.php           ← Thread list + filters
  ├── thread.php            ← Thread detail + replies
  ├── new-thread.php        ← Create thread
  ├── edit-thread.php       ← Edit thread
  ├── delete-thread.php     ← Delete thread
  ├── delete-reply.php      ← Delete reply
  ├── vote.php              ← Upvote/downvote handler
  ├── profile.php           ← User profile view
  ├── profile-edit.php      ← Edit profile + avatar
  ├── includes/
  │   ├── config.php        ← DB credentials & helpers
  │   ├── header.php        ← Top bar, nav, flash
  │   └── footer.php        ← Footer + JS
  ├── assets/
  │   └── css/
  │       └── style.css     ← Full enterprise stylesheet
  └── uploads/
      └── avatars/          ← User avatar uploads (auto-created)

INSTALLATION STEPS
──────────────────

STEP 1 — Set up the database
  1. Open phpMyAdmin (or MySQL CLI)
  2. Run the file: database.sql
     • Creates database "nexusforum"
     • Creates all tables (users, categories, threads, replies, votes)
     • Seeds demo categories, admin user, and sample threads

STEP 2 — Configure the app
  Open: includes/config.php
  Change these lines to match your setup:

    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');       ← your MySQL username
    define('DB_PASS', '');           ← your MySQL password
    define('DB_NAME', 'nexusforum');
    define('BASE_URL', 'http://localhost/forum'); ← your URL

STEP 3 — Place files on server
  Copy the entire "forum" folder into:
    → XAMPP/WAMP: C:/xampp/htdocs/forum
    → Linux:      /var/www/html/forum

STEP 4 — Open in browser
  http://localhost/forum

DEMO LOGIN CREDENTIALS
────────────────────────
  Username : markdavis
  Password : password
  Role     : Admin (full access)

REQUIREMENTS
────────────
  • PHP 7.4+ (PHP 8.x recommended)
  • MySQL 5.7+ or MariaDB 10.3+
  • Apache/Nginx with mod_rewrite (optional)
  • XAMPP, WAMP, or LAMP stack

PAGES & ROUTES
──────────────
  /forum/index.php              → Home (hero, categories, recent threads)
  /forum/login.php              → Sign In
  /forum/register.php           → Create Account
  /forum/threads.php            → All discussions (filter by category/sort/search)
  /forum/threads.php?category=  → Filter by category slug
  /forum/thread.php?id=         → Thread detail + replies + voting
  /forum/new-thread.php         → Create new thread (auth required)
  /forum/edit-thread.php?id=    → Edit thread (owner/admin)
  /forum/profile.php?id=        → User profile
  /forum/profile-edit.php       → Edit your profile + avatar upload

============================================================
  NexusForum — Enterprise Community Platform
  IAI Cameroon BA2A Group 9 — NGWA Prince Mark Davis
============================================================
