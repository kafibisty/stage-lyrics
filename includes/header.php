<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stage Lyrics - শিল্পীদের লিরিক্স প্রম্পটার</title>
    <meta name="theme-color" content="#070b14">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/svg+xml" href="assets/icon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= isset($is_stage_mode) && $is_stage_mode ? 'stage-body' : '' ?>">

<?php if (isset($_SESSION['user_id']) && empty($hide_navbar)): ?>
<nav class="navbar">
    <div class="nav-container">
        <a href="index.php" class="brand">🎤 StageLyrics</a>

        <button type="button" class="menu-toggle" id="menuToggle" aria-label="মেনু">☰</button>

        <div class="nav-links" id="navLinks">
            <a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">ড্যাশবোর্ড</a>
            <a href="songs.php" class="<?= $current_page === 'songs.php' ? 'active' : '' ?>">🎵 সব গান</a>
            <a href="setlists.php" class="<?= $current_page === 'setlists.php' ? 'active' : '' ?>">📋 সেটলিস্ট</a>
            <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                <a href="admin.php" class="<?= $current_page === 'admin.php' ? 'active' : '' ?>" style="color: #facc15;">👑 অ্যাডমিন</a>
            <?php endif; ?>
            <a href="index.php?logout=1" class="btn-logout">লগআউট</a>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="<?= isset($is_stage_mode) && $is_stage_mode ? '' : 'container' ?>">