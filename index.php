<?php
ini_set('display_errors', 0);
error_reporting(0);

require_once 'config/db.php';

// লগআউট হ্যান্ডলিং
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';
$active_tab = 'login';

// লগইন ও রেজিস্ট্রেশন ফর্ম সাবমিশন
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_SESSION['user_id'])) {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $active_tab = 'register';
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '' || $email === '' || strlen($password) < 6) {
            $error = 'সব ঘর পূরণ করুন এবং পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের দিন।';
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'এই ইমেইল দিয়ে আগেই একাউন্ট তৈরি করা হয়েছে!';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$name, $email, $hashed]);
                $success = 'রেজিস্ট্রেশন সফল! এখন আপনার ইমেইল ও পাসওয়ার্ড দিয়ে লগইন করুন।';
                $active_tab = 'login';
            }
        }
    } elseif ($action === 'login') {
        $active_tab = 'login';
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            header("Location: index.php");
            exit;
        } else {
            $error = 'ইমেইল বা পাসওয়ার্ড সঠিক নয়!';
        }
    }
}

include 'includes/header.php';
?>

<?php if (!isset($_SESSION['user_id'])): ?>
    <!-- লগইন ও রেজিস্ট্রেশন ভিউ -->
    <div class="auth-wrapper">
        <div style="text-align: center; margin-bottom: 1.5rem;">
            <h1>🎤 StageLyrics</h1>
            <p style="color: var(--text-muted);">স্টেজ পারফর্মারদের স্মার্ট লিরিক্স ম্যানেজমেন্ট</p>
        </div>

        <div class="card">
            <div class="auth-tabs">
                <button type="button" class="auth-tab <?= $active_tab === 'login' ? 'active' : '' ?>" onclick="switchTab('login')">লগইন</button>
                <button type="button" class="auth-tab <?= $active_tab === 'register' ? 'active' : '' ?>" onclick="switchTab('register')">নতুন একাউন্ট</button>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <!-- লগইন ফর্ম -->
            <form id="login-form" method="POST" style="display: <?= $active_tab === 'login' ? 'block' : 'none' ?>;">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label>ইমেইল</label>
                    <input type="email" name="email" class="form-control" required placeholder="artist@example.com">
                </div>
                <div class="form-group">
                    <label>পাসওয়ার্ড</label>
                    <input type="password" name="password" class="form-control" required placeholder="******">
                </div>
                <button type="submit" class="btn btn-primary btn-block">লগইন করুন</button>
            </form>

            <!-- রেজিস্ট্রেশন ফর্ম -->
            <form id="register-form" method="POST" style="display: <?= $active_tab === 'register' ? 'block' : 'none' ?>;">
                <input type="hidden" name="action" value="register">
                <div class="form-group">
                    <label>শিল্পী / ব্যান্ডের নাম</label>
                    <input type="text" name="name" class="form-control" required placeholder="যেমন: রাফি আহমেদ">
                </div>
                <div class="form-group">
                    <label>ইমেইল</label>
                    <input type="email" name="email" class="form-control" required placeholder="artist@example.com">
                </div>
                <div class="form-group">
                    <label>পাসওয়ার্ড (কমপক্ষে ৬ অক্ষর)</label>
                    <input type="password" name="password" class="form-control" required minlength="6" placeholder="******">
                </div>
                <button type="submit" class="btn btn-primary btn-block">একাউন্ট তৈরি করুন</button>
            </form>
        </div>
    </div>

    <script>
    function switchTab(tab) {
        document.getElementById('login-form').style.display = tab === 'login' ? 'block' : 'none';
        document.getElementById('register-form').style.display = tab === 'register' ? 'block' : 'none';
        const tabs = document.querySelectorAll('.auth-tab');
        tabs[0].classList.toggle('active', tab === 'login');
        tabs[1].classList.toggle('active', tab === 'register');
    }
    </script>

<?php else: ?>
    <?php
    $user_id = $_SESSION['user_id'];

    $songCountStmt = $pdo->prepare("SELECT COUNT(*) FROM songs WHERE user_id = ?");
    $songCountStmt->execute([$user_id]);
    $total_songs = $songCountStmt->fetchColumn();

    $setlistCountStmt = $pdo->prepare("SELECT COUNT(*) FROM setlists WHERE user_id = ?");
    $setlistCountStmt->execute([$user_id]);
    $total_setlists = $setlistCountStmt->fetchColumn();

    $recentSongsStmt = $pdo->prepare("SELECT id, title, original_artist, scale FROM songs WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $recentSongsStmt->execute([$user_id]);
    $recent_songs = $recentSongsStmt->fetchAll();

    $recentSetlistsStmt = $pdo->prepare("SELECT id, setlist_name, event_date FROM setlists WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $recentSetlistsStmt->execute([$user_id]);
    $recent_setlists = $recentSetlistsStmt->fetchAll();
    ?>

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1>স্বাগতম, <?= htmlspecialchars($_SESSION['user_name']) ?>! 👋</h1>
            <p style="color: var(--text-muted);">আজকের স্টেজ পারফরম্যান্সের জন্য প্রস্তুত হোন</p>
        </div>
        <div class="action-group" style="display: flex; gap: 0.6rem; flex-wrap: wrap;">
            <a href="songs.php" class="btn btn-primary">+ নতুন গান</a>
            <a href="setlists.php" class="btn btn-warm">+ নতুন সেটলিস্ট</a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <p style="color: var(--text-muted);">মোট সংরক্ষিত গান</p>
                <div class="stat-num"><?= $total_songs ?></div>
            </div>
            <span style="font-size: 2.3rem;">🎵</span>
        </div>
        <div class="stat-card">
            <div>
                <p style="color: var(--text-muted);">মোট সেটলিস্ট (শো)</p>
                <div class="stat-num"><?= $total_setlists ?></div>
            </div>
            <span style="font-size: 2.3rem;">📋</span>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-bottom: 1rem;">🎤 সাম্প্রতিক সেটলিস্ট (শো)</h3>
        <?php if (empty($recent_setlists)): ?>
            <p style="color: var(--text-muted);">এখনো কোনো সেটলিস্ট তৈরি করা হয়নি। <a href="setlists.php" style="color: var(--cyan);">তৈরি করুন</a></p>
        <?php else: ?>
            <?php foreach ($recent_setlists as $sl): ?>
                <div class="list-item">
                    <div>
                        <strong><?= htmlspecialchars($sl['setlist_name']) ?></strong>
                        <?php if ($sl['event_date']): ?>
                            <span class="badge"><?= htmlspecialchars($sl['event_date']) ?></span>
                        <?php endif; ?>
                    </div>
                    <a href="stage_view.php?setlist_id=<?= $sl['id'] ?>" class="btn btn-success btn-sm">🎤 স্টেজ মোড চালু করুন</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3 style="margin-bottom: 1rem;">🎶 সাম্প্রতিক গানসমূহ</h3>
        <?php if (empty($recent_songs)): ?>
            <p style="color: var(--text-muted);">এখনো কোনো গান যোগ করা হয়নি। <a href="songs.php" style="color: var(--cyan);">প্রথম গান যোগ করুন</a></p>
        <?php else: ?>
            <?php foreach ($recent_songs as $song): ?>
                <div class="list-item">
                    <div>
                        <strong><?= htmlspecialchars($song['title']) ?></strong>
                        <?php if ($song['scale']): ?>
                            <span class="badge badge-cyan"><?= htmlspecialchars($song['scale']) ?></span>
                        <?php endif; ?>
                        <?php if ($song['original_artist']): ?>
                            <small style="color: var(--text-muted); display: block;"><?= htmlspecialchars($song['original_artist']) ?></small>
                        <?php endif; ?>
                    </div>
                    <a href="stage_view.php?song_id=<?= $song['id'] ?>" class="btn btn-outline btn-sm">▶ প্রম্পটারে দেখুন</a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>