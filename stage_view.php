<?php
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$setlist_id = (int)($_GET['setlist_id'] ?? 0);
$song_id = (int)($_GET['song_id'] ?? 0);

$stage_songs = [];

if ($setlist_id > 0) {
    $slStmt = $pdo->prepare("SELECT setlist_name FROM setlists WHERE id = ? AND user_id = ?");
    $slStmt->execute([$setlist_id, $user_id]);
    if ($slStmt->fetch()) {
        $songsStmt = $pdo->prepare("
            SELECT s.id, s.title, s.original_artist, s.lyricist, s.composer, s.scale, s.tanpura_note, s.taal, s.bpm, s.lyrics, s.scroll_speed
            FROM setlist_items si
            JOIN songs s ON si.song_id = s.id
            WHERE si.setlist_id = ?
            ORDER BY si.sort_order ASC, si.id ASC
        ");
        $songsStmt->execute([$setlist_id]);
        $stage_songs = $songsStmt->fetchAll();
    }
} elseif ($song_id > 0) {
    $sStmt = $pdo->prepare("SELECT id, title, original_artist, lyricist, composer, scale, tanpura_note, taal, bpm, lyrics, scroll_speed FROM songs WHERE id = ? AND user_id = ?");
    $sStmt->execute([$song_id, $user_id]);
    $single = $sStmt->fetch();
    if ($single) $stage_songs[] = $single;
}

if (empty($stage_songs)) {
    header("Location: index.php");
    exit;
}

$hide_navbar = true;
$is_stage_mode = true;
include 'includes/header.php';
?>

<style>
body.stage-body {
    background: #000000;
    color: #ffffff;
    transition: background-color 0.3s ease, color 0.3s ease;
}
body.stage-body.theme-amber { background: #0a0a0a; color: #fde047; }
body.stage-body.theme-light { background: #f8fafc; color: #0f172a; }

.stage-toolbar {
    position: sticky;
    top: 0;
    z-index: 500;
    background: rgba(12, 18, 34, 0.96);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid rgba(148, 163, 184, 0.25);
    padding: 0.6rem 0.9rem;
    color: #f8fafc;
}

.toolbar-inner {
    max-width: 1150px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.toolbar-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}

.ctrl-group {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    flex-wrap: wrap;
}

.stage-btn {
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: #fff;
    padding: 0.4rem 0.7rem;
    border-radius: 8px;
    font-family: inherit;
    font-size: 0.86rem;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}
.stage-btn:hover { background: rgba(255, 255, 255, 0.2); }
.stage-btn.active-on {
    background: linear-gradient(135deg, #10b981, #06b6d4);
    border-color: transparent;
    box-shadow: 0 0 12px rgba(16, 185, 129, 0.4);
}
.stage-btn.playing {
    background: linear-gradient(135deg, #ef4444, #db2777);
    border-color: transparent;
}

.mini-box {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    background: rgba(255, 255, 255, 0.08);
    padding: 0.28rem 0.55rem;
    border-radius: 8px;
    font-size: 0.82rem;
}

.mini-select {
    background: #1e293b;
    color: #fff;
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 6px;
    padding: 0.22rem 0.4rem;
    font-family: inherit;
    font-size: 0.82rem;
}

.beat-pill {
    padding: 0.22rem 0.65rem;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.82rem;
    background: rgba(168, 85, 247, 0.25);
    border: 1px solid rgba(168, 85, 247, 0.5);
    color: #e9d5ff;
    transition: transform 0.1s ease;
}
.beat-pill.sam {
    background: #f59e0b;
    color: #000;
    border-color: #fde047;
    transform: scale(1.08);
}

.stage-content {
    max-width: 900px;
    margin: 0 auto;
    padding: 1.6rem 1.2rem 65vh 1.2rem;
}

.song-header {
    border-bottom: 1px solid rgba(148, 163, 184, 0.25);
    padding-bottom: 1rem;
    margin-bottom: 1.6rem;
}

.song-title-stage { font-size: 1.9rem; line-height: 1.25; margin-bottom: 0.45rem; }

.credit-popup {
    margin-top: 0.65rem;
    padding: 0.6rem 0.9rem;
    border-radius: 10px;
    background: rgba(56, 189, 248, 0.14);
    border: 1px solid rgba(56, 189, 248, 0.35);
    font-size: 1rem;
    display: none;
}

.lyrics-display {
    white-space: pre-wrap;
    word-wrap: break-word;
    font-size: 26px;
    line-height: 1.75;
    font-weight: 500;
}

.music-drawer {
    display: none;
    background: rgba(30, 41, 59, 0.95);
    border: 1px solid rgba(148, 163, 184, 0.25);
    border-radius: 10px;
    padding: 0.65rem;
    gap: 0.6rem;
    flex-wrap: wrap;
    align-items: center;
}
.music-drawer.open { display: flex; }

@media (max-width: 640px) {
    .song-title-stage { font-size: 1.45rem; }
    .stage-content { padding: 1.1rem 0.9rem 65vh 0.9rem; }
}
</style>

<!-- স্টেজ কন্ট্রোল টুলবার -->
<div class="stage-toolbar">
    <div class="toolbar-inner">
        <!-- রো ১: স্ক্রল, তানপুরা ও তবলা অন/অফ, ফন্ট ও থিম -->
        <div class="toolbar-row">
            <div class="ctrl-group">
                <a href="<?= $setlist_id > 0 ? 'setlists.php?id=' . $setlist_id : 'songs.php' ?>" class="stage-btn">⬅ বের হন</a>
                <button type="button" id="scrollToggleBtn" class="stage-btn active-on">▶ স্ক্রল</button>
                <div class="mini-box">
                    <span>গতি:<strong id="speedVal">3</strong></span>
                    <input type="range" id="speedRange" min="1" max="10" value="3" style="width: 60px;">
                </div>
            </div>

            <div class="ctrl-group">
                <button type="button" id="tanpuraToggleBtn" class="stage-btn">🎻 তানপুরা</button>
                <button type="button" id="tablaToggleBtn" class="stage-btn">🥁 তবলা</button>
                <span id="beatIndicator" class="beat-pill" style="display: none;">সম ১</span>
                <button type="button" id="musicCustomizeBtn" class="stage-btn" title="তানপুরা ও তবলা কাস্টমাইজ করুন">🎛️ কাস্টমাইজ</button>
                <div id="neonEq" class="eq-bars" title="লাইভ অডিও চলছে"><span></span><span></span><span></span><span></span></div>
            </div>

            <div class="ctrl-group">
                <button type="button" id="fontDecBtn" class="stage-btn">A-</button>
                <button type="button" id="fontIncBtn" class="stage-btn">A+</button>
                <button type="button" id="themeToggleBtn" class="stage-btn">🌑</button>
            </div>
        </div>

        <!-- রো ২: তানপুরা ও তবলা কাস্টমাইজেশন প্যানেল (টগলযোগ্য) -->
        <div id="musicDrawer" class="music-drawer">
            <div class="mini-box">
                <span>🎻 স্কেল:</span>
                <select id="tanpuraNote" class="mini-select">
                    <?php foreach (['C','C#','D','D#','E','F','F#','G','G#','A','A#','B'] as $n): ?>
                        <option value="<?= $n ?>"><?= $n ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="tanpuraOctave" class="mini-select">
                    <option value="1">পুরুষ (Low)</option>
                    <option value="2">নারী (High)</option>
                </select>
                <select id="tanpuraFirstStr" class="mini-select">
                    <option value="pa">পা (Pa)</option>
                    <option value="ma">মা (Ma)</option>
                    <option value="ni">নি (Ni)</option>
                </select>
                <span>ভলিউম</span>
                <input type="range" id="tanpuraVol" min="0" max="100" value="55" style="width: 55px;">
            </div>

            <div class="mini-box">
                <span>🥁 তাল:</span>
                <select id="tablaTaal" class="mini-select">
                    <option value="Kaharwa">কাহারবা (৮)</option>
                    <option value="Dadra">দাদরা (৬)</option>
                    <option value="Teental">তিনতাল (১৬)</option>
                    <option value="Rupak">রূপক (৭)</option>
                    <option value="Jhaptal">ঝাঁপতাল (১০)</option>
                    <option value="Ektaal">একতাল (১২)</option>
                    <option value="None">বন্ধ</option>
                </select>
                <span>BPM: <strong id="bpmVal">90</strong></span>
                <input type="range" id="tablaBpm" min="40" max="200" value="90" style="width: 65px;">
                <span>ভলিউম</span>
                <input type="range" id="tablaVol" min="0" max="100" value="70" style="width: 55px;">
            </div>
        </div>

        <!-- রো ৩: সেটলিস্ট নেভিগেশন (একাধিক গান থাকলে) -->
        <?php if (count($stage_songs) > 1): ?>
        <div class="toolbar-row" style="border-top: 1px solid rgba(255,255,255,0.1); padding-top: 0.4rem;">
            <button type="button" id="prevSongBtn" class="stage-btn">⏮ আগের গান</button>
            <select id="songSelector" class="mini-select" style="max-width: 240px;"></select>
            <button type="button" id="nextSongBtn" class="stage-btn">পরের গান ⏭</button>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- লিরিক্স ও গীতিকার/সুরকার বাটন এরিয়া -->
<div class="stage-content">
    <div class="song-header">
        <h1 class="song-title-stage" id="stageSongTitle"></h1>

        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
            <span id="stageSongArtist" style="opacity: 0.85;"></span>
            <span id="stageSongScale" class="badge badge-cyan" style="display: none;"></span>

            <!-- গীতিকার ও সুরকারের আলাদা বাটন -->
            <button type="button" id="btnLyricist" class="stage-btn" style="display: none; background: rgba(6,182,212,0.2); border-color: #06b6d4;">
                ✍️ গীতিকার
            </button>
            <button type="button" id="btnComposer" class="stage-btn" style="display: none; background: rgba(236,72,153,0.2); border-color: #ec4899;">
                🎼 সুরকার
            </button>
        </div>

        <!-- ক্লিক করলে গীতিকার/সুরকারের নাম বড় করে দেখাবে -->
        <div id="creditPopup" class="credit-popup"></div>
    </div>

    <div id="lyricsBox" class="lyrics-display"></div>
</div>

<script>
window.STAGE_DATA = {
    cacheKey: "stage_cache_<?= $setlist_id > 0 ? 'sl_' . $setlist_id : 'song_' . $song_id ?>",
    songs: <?= json_encode($stage_songs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>
};
</script>
<script src="assets/js/stage.js"></script>

<?php include 'includes/footer.php'; ?>