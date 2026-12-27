<?php
require_once 'includes/auth_check.php';

// শুধুমাত্র অ্যাডমিন ঢুকতে পারবে
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    header("Location: index.php");
    exit;
}

$admin_id = $_SESSION['user_id'];
$error = '';
$success = '';

// অ্যাডমিন অ্যাকশনসমূহ (পাসওয়ার্ড রিসেট, রোল পরিবর্তন, ইউজার ডিলিট)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $target_id = (int)($_POST['target_id'] ?? 0);

    if ($target_id === $admin_id && ($action === 'delete_user' || $action === 'toggle_role')) {
        $error = 'নিরাপত্তার জন্য আপনি নিজের অ্যাডমিন একাউন্ট ডিলিট বা ডিমোট করতে পারবেন না!';
    } elseif ($action === 'reset_password') {
        $new_pass = $_POST['new_password'] ?? '';
        if (strlen($new_pass) < 6) {
            $error = 'নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের হতে হবে।';
        } else {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $target_id]);
            $success = 'ইউজারের পাসওয়ার্ড সফলভাবে রিসেট করা হয়েছে! 🔑';
        }
    } elseif ($action === 'toggle_role') {
        $stmt = $pdo->prepare("UPDATE users SET role = IF(role = 'admin', 'user', 'admin') WHERE id = ?");
        $stmt->execute([$target_id]);
        $success = 'ইউজারের রোল পরিবর্তন করা হয়েছে! 👑';
    } elseif ($action === 'delete_user') {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$target_id]);
        $success = 'ইউজার এবং তার সব ডাটা ডিলিট করা হয়েছে।';
    }
}

// পুরো সিস্টেমের মোট পরিসংখ্যান
$total_users    = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_songs    = $pdo->query("SELECT COUNT(*) FROM songs")->fetchColumn();
$total_setlists = $pdo->query("SELECT COUNT(*) FROM setlists")->fetchColumn();

// সব শিল্পীর তালিকা ও তাদের গান/সেটলিস্টের সংখ্যা
$users = $pdo->query("
    SELECT u.id, u.name, u.email, u.role, u.created_at,
           (SELECT COUNT(*) FROM songs s WHERE s.user_id = u.id) AS song_count,
           (SELECT COUNT(*) FROM setlists sl WHERE sl.user_id = u.id) AS setlist_count
    FROM users u
    ORDER BY u.created_at DESC
")->fetchAll();

include 'includes/header.php';
?>

<div style="margin-bottom: 1.5rem;">
    <h1>👑 ডেভেলপার অ্যাডমিন প্যানেল</h1>
    <p style="color: var(--text-muted);">সিস্টেমের সব শিল্পী, গান এবং একাউন্ট নিয়ন্ত্রণ করুন</p>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- সিস্টেম ওভারভিউ -->
<div class="stats-grid">
    <div class="stat-card">
        <div>
            <p style="color: var(--text-muted);">মোট শিল্পী (Users)</p>
            <div class="stat-num"><?= $total_users ?></div>
        </div>
        <span style="font-size: 2.2rem;">👨‍🎤</span>
    </div>
    <div class="stat-card">
        <div>
            <p style="color: var(--text-muted);">মোট গান (All Artists)</p>
            <div class="stat-num"><?= $total_songs ?></div>
        </div>
        <span style="font-size: 2.2rem;">🎵</span>
    </div>
    <div class="stat-card" style="border-top: 3px solid var(--emerald);">
        <div>
            <p style="color: var(--text-muted);">মোট সেটলিস্ট</p>
            <div class="stat-num"><?= $total_setlists ?></div>
        </div>
        <span style="font-size: 2.2rem;">📋</span>
    </div>
</div>

<!-- সব ইউজার লিস্ট ও কন্ট্রোল -->
<div class="card">
    <h3 style="margin-bottom: 1rem;">👥 নিবন্ধিত শিল্পীদের তালিকা</h3>

    <?php foreach ($users as $u): ?>
        <div class="list-item">
            <div style="flex: 1; min-width: 220px;">
                <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
                    <strong style="font-size: 1.05rem;"><?= htmlspecialchars($u['name']) ?></strong>
                    <?php if ($u['role'] === 'admin'): ?>
                        <span class="badge" style="background: rgba(250, 204, 21, 0.2); border-color: #facc15; color: #fde047;">👑 Admin</span>
                    <?php else: ?>
                        <span class="badge badge-cyan">🎤 Artist</span>
                    <?php endif; ?>
                </div>
                <div style="color: var(--text-muted); font-size: 0.9rem;">
                    📧 <?= htmlspecialchars($u['email']) ?>
                </div>
                <div style="font-size: 0.85rem; color: #cbd5e1; margin-top: 0.25rem;">
                    🎵 গান: <strong><?= $u['song_count'] ?></strong> |
                    📋 সেটলিস্ট: <strong><?= $u['setlist_count'] ?></strong> |
                    📅 জয়েন: <?= date('d M Y', strtotime($u['created_at'])) ?>
                </div>
            </div>

            <div class="action-group" style="display: flex; gap: 0.45rem; flex-wrap: wrap; align-items: center;">
                <!-- পাসওয়ার্ড রিসেট ফর্ম -->
                <form method="POST" style="display: flex; gap: 0.3rem;">
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="target_id" value="<?= $u['id'] ?>">
                    <input type="text" name="new_password" class="form-control"
                           style="width: 120px; padding: 0.35rem 0.5rem; font-size: 0.85rem;"
                           placeholder="নতুন পাসওয়ার্ড" required minlength="6">
                    <button type="submit" class="btn btn-outline btn-sm">🔑 রিসেট</button>
                </form>

                <?php if ($u['id'] !== $admin_id): ?>
                    <!-- রোল পরিবর্তন -->
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="toggle_role">
                        <input type="hidden" name="target_id" value="<?= $u['id'] ?>">
                        <button type="submit" class="btn btn-warm btn-sm">
                            <?= $u['role'] === 'admin' ? 'User করুন' : 'Admin করুন' ?>
                        </button>
                    </form>

                    <!-- ইউজার ডিলিট -->
                    <form method="POST" style="display: inline;"
                          onsubmit="return confirm('সতর্কতা: এই ইউজার এবং তার সব গান ডিলিট হয়ে যাবে। নিশ্চিত?');">
                        <input type="hidden" name="action" value="delete_user">
                        <input type="hidden" name="target_id" value="<?= $u['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>