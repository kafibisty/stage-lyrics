<?php
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';
$edit_song = null;

// ১. গান যোগ / এডিট / ডিলিট হ্যান্ডলিং
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $title           = trim($_POST['title'] ?? '');
        $original_artist = trim($_POST['original_artist'] ?? '');
        $lyricist        = trim($_POST['lyricist'] ?? '');
        $composer        = trim($_POST['composer'] ?? '');
        $scale           = trim($_POST['scale'] ?? '');
        $tanpura_note    = trim($_POST['tanpura_note'] ?? 'C');
        $taal            = trim($_POST['taal'] ?? 'Kaharwa');
        $bpm             = max(40, min(200, (int)($_POST['bpm'] ?? 90)));
        $lyrics          = trim($_POST['lyrics'] ?? '');
        $scroll_speed    = max(1, min(10, (int)($_POST['scroll_speed'] ?? 3)));

        if ($title === '' || $lyrics === '') {
            $error = 'গানের নাম এবং লিরিক্স অবশ্যই দিতে হবে!';
        } else {
            if ($action === 'add') {
                $stmt = $pdo->prepare("INSERT INTO songs (user_id, title, original_artist, lyricist, composer, scale, tanpura_note, taal, bpm, lyrics, scroll_speed) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $title, $original_artist, $lyricist, $composer, $scale, $tanpura_note, $taal, $bpm, $lyrics, $scroll_speed]);
                $success = 'নতুন গান, তানপুরা ও তাল সেটিংস সফলভাবে সেভ হয়েছে! 🎵';
            } else {
                $song_id = (int)($_POST['song_id'] ?? 0);
                $stmt = $pdo->prepare("UPDATE songs SET title = ?, original_artist = ?, lyricist = ?, composer = ?, scale = ?, tanpura_note = ?, taal = ?, bpm = ?, lyrics = ?, scroll_speed = ? WHERE id = ? AND user_id = ?");
                $stmt->execute([$title, $original_artist, $lyricist, $composer, $scale, $tanpura_note, $taal, $bpm, $lyrics, $scroll_speed, $song_id, $user_id]);
                $success = 'গানের তথ্য আপডেট করা হয়েছে! ✅';
            }
        }
    } elseif ($action === 'delete') {
        $song_id = (int)($_POST['song_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM songs WHERE id = ? AND user_id = ?");
        $stmt->execute([$song_id, $user_id]);
        $success = 'গানটি ডিলিট করা হয়েছে।';
    }
}

// ২. এডিট মোড
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM songs WHERE id = ? AND user_id = ?");
    $stmt->execute([$edit_id, $user_id]);
    $edit_song = $stmt->fetch();
}

// ৩. সব গান আনা
$stmt = $pdo->prepare("SELECT * FROM songs WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$songs = $stmt->fetchAll();

$notes = ['C', 'C#', 'D', 'D#', 'E', 'F', 'F#', 'G', 'G#', 'A', 'A#', 'B'];
$taals = [
    'Kaharwa' => 'কাহারবা (৮ মাত্রা)',
    'Dadra'   => 'দাদরা (৬ মাত্রা)',
    'Teental' => 'তিনতাল (১৬ মাত্রা)',
    'Rupak'   => 'রূপক (৭ মাত্রা)',
    'Jhaptal' => 'ঝাঁপতাল (১০ মাত্রা)',
    'Ektaal'  => 'একতাল (১২ মাত্রা)',
    'None'    => 'তবলা বন্ধ (শুধু তানপুরা)'
];

include 'includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.8rem;">
    <div>
        <h1>🎵 আমার গানের ভান্ডার (<?= count($songs) ?>)</h1>
        <p style="color: var(--text-muted);">গীতিকার, সুরকার, তানপুরা স্কেল ও তবলার তালসহ গান সাজান</p>
    </div>
    <?php if (!$edit_song): ?>
        <button type="button" class="btn btn-primary" onclick="toggleSongForm()">
            + নতুন গান যোগ করুন
        </button>
    <?php endif; ?>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- গান যোগ / এডিট করার ফর্ম -->
<div id="songFormCard" class="card" style="display: <?= ($edit_song || empty($songs) || $error) ? 'block' : 'none' ?>; border-top: 3px solid var(--cyan);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h3><?= $edit_song ? '✏️ গান এডিট করুন' : '➕ নতুন গান যুক্ত করুন' ?></h3>
        <?php if ($edit_song): ?>
            <a href="songs.php" class="btn btn-outline btn-sm">বাতিল</a>
        <?php endif; ?>
    </div>

    <form method="POST" action="songs.php">
        <input type="hidden" name="action" value="<?= $edit_song ? 'edit' : 'add' ?>">
        <?php if ($edit_song): ?>
            <input type="hidden" name="song_id" value="<?= $edit_song['id'] ?>">
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem;">
            <div class="form-group">
                <label>গানের নাম *</label>
                <input type="text" name="title" class="form-control" required
                       placeholder="যেমন: আমার সোনার বাংলা"
                       value="<?= htmlspecialchars($edit_song['title'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>মূল শিল্পী (Singer)</label>
                <input type="text" name="original_artist" class="form-control"
                       placeholder="যেমন: আইয়ুব বাচ্চু"
                       value="<?= htmlspecialchars($edit_song['original_artist'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>✍️ গীতিকার (Lyricist)</label>
                <input type="text" name="lyricist" class="form-control"
                       placeholder="গীতিকারের নাম"
                       value="<?= htmlspecialchars($edit_song['lyricist'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>🎼 সুরকার (Composer)</label>
                <input type="text" name="composer" class="form-control"
                       placeholder="সুরকারের নাম"
                       value="<?= htmlspecialchars($edit_song['composer'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>🎸 স্কেল / কর্ডস (লিখলে তানপুরা অটো সেট হবে)</label>
                <input type="text" name="scale" id="scaleInput" class="form-control"
                       placeholder="যেমন: C#m, F# Major, G"
                       value="<?= htmlspecialchars($edit_song['scale'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>🎻 তানপুরার স্কেল / শার্প (Pitch)</label>
                <select name="tanpura_note" id="tanpuraNoteSelect" class="form-control">
                    <?php foreach ($notes as $n): ?>
                        <option value="<?= $n ?>" <?= (($edit_song['tanpura_note'] ?? 'C') === $n) ? 'selected' : '' ?>>
                            <?= $n ?> <?= strpos($n, '#') !== false ? '(Sharp / কড়ি)' : '(Natural / শুদ্ধ)' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>🥁 তবলার তাল (Taal)</label>
                <select name="taal" class="form-control">
                    <?php foreach ($taals as $key => $label): ?>
                        <option value="<?= $key ?>" <?= (($edit_song['taal'] ?? 'Kaharwa') === $key) ? 'selected' : '' ?>>
                            <?= $label ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>⏱️ তবলার গতি / টেম্পো (BPM: 40 - 200)</label>
                <input type="number" name="bpm" class="form-control" min="40" max="200"
                       value="<?= (int)($edit_song['bpm'] ?? 90) ?>">
            </div>

            <div class="form-group">
                <label>📜 অটো-স্ক্রল স্পিড (1 - 10)</label>
                <input type="number" name="scroll_speed" class="form-control" min="1" max="10"
                       value="<?= (int)($edit_song['scroll_speed'] ?? 3) ?>">
            </div>
        </div>

        <div class="form-group">
            <label>সম্পূর্ণ লিরিক্স *</label>
            <textarea name="lyrics" class="form-control" rows="9" required
                      style="white-space: pre-wrap; line-height: 1.7;"
                      placeholder="এখানে গানের সম্পূর্ণ লিরিক্স লিখুন..."><?= htmlspecialchars($edit_song['lyrics'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-success">
            <?= $edit_song ? '💾 পরিবর্তন সেভ করুন' : '💾 গানটি সেভ করুন' ?>
        </button>
    </form>
</div>

<!-- সার্চ এবং ক্লিক করলে বের হওয়া গানের তালিকা -->
<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
        <h3>📃 সংরক্ষিত গানের তালিকা</h3>
        <input type="text" id="songSearch" class="form-control"
               style="max-width: 340px;"
               placeholder="🔍 গান, গীতিকার, সুরকার বা স্কেল খুঁজুন...">
    </div>

    <!-- কন্ট্রোল ও ফিল্টার বাটনসমূহ -->
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.8rem;">
        <button type="button" id="toggleAllSongsBtn" class="btn btn-warm btn-sm" onclick="toggleSongsPanel()">
            👁️ গানগুলো দেখুন (<?= count($songs) ?>)
        </button>
        <button type="button" class="btn btn-outline btn-sm filter-tab" onclick="filterMode('all', this)">🎵 সব গান</button>
        <button type="button" class="btn btn-outline btn-sm filter-tab" onclick="filterMode('lyricist', this)">✍️ গীতিকার অনুযায়ী</button>
        <button type="button" class="btn btn-outline btn-sm filter-tab" onclick="filterMode('composer', this)">🎼 সুরকার অনুযায়ী</button>
    </div>

    <?php if (empty($songs)): ?>
        <p style="color: var(--text-muted); text-align: center; padding: 1.5rem 0;">
            এখনো কোনো গান যোগ করা হয়নি। উপরের ফর্ম থেকে আপনার প্রথম গান যুক্ত করুন! 🎶
        </p>
    <?php else: ?>
        <!-- শুরুতে গানগুলো লুকানো থাকবে (display: none) -->
        <div id="songsWrapper" style="display: none; margin-top: 1rem; border-top: 1px solid var(--border); padding-top: 0.75rem;">
            <div id="songsList">
                <?php foreach ($songs as $song): ?>
                    <?php
                    $search_text = strtolower(
                        $song['title'] . ' ' . $song['original_artist'] . ' ' .
                        ($song['lyricist'] ?? '') . ' ' . ($song['composer'] ?? '') . ' ' .
                        $song['scale'] . ' ' . ($song['taal'] ?? '')
                    );
                    ?>
                    <div class="list-item song-item"
                         data-search="<?= htmlspecialchars($search_text) ?>"
                         data-has-lyricist="<?= !empty($song['lyricist']) ? '1' : '0' ?>"
                         data-has-composer="<?= !empty($song['composer']) ? '1' : '0' ?>"
                         style="flex-direction: column; align-items: stretch;">

                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.8rem;">
                            <div style="flex: 1; min-width: 220px;">
                                <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.4rem;">
                                    <!-- গানের নামে ক্লিক করলেও লিরিক্স বের হবে -->
                                    <strong onclick="toggleLyrics(<?= $song['id'] ?>)"
                                            style="font-size: 1.1rem; color: #fff; cursor: pointer; text-decoration: underline dotted rgba(56,189,248,0.5);">
                                        <?= htmlspecialchars($song['title']) ?>
                                    </strong>
                                    <span class="badge badge-cyan">🎻 <?= htmlspecialchars($song['tanpura_note'] ?? 'C') ?></span>
                                    <span class="badge">🥁 <?= htmlspecialchars($song['taal'] ?? 'Kaharwa') ?> (<?= (int)($song['bpm'] ?? 90) ?> BPM)</span>
                                </div>

                                <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.4rem;">
                                    <?php if (!empty($song['original_artist'])): ?>
                                        <span style="font-size: 0.85rem; color: #cbd5e1;">🎙️ <?= htmlspecialchars($song['original_artist']) ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($song['lyricist'])): ?>
                                        <button type="button" class="btn btn-outline btn-sm" style="padding: 0.15rem 0.55rem; min-height: 26px; font-size: 0.8rem;"
                                                onclick="quickFilter('<?= htmlspecialchars($song['lyricist'], ENT_QUOTES) ?>')">
                                            ✍️ গীতিকার: <?= htmlspecialchars($song['lyricist']) ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if (!empty($song['composer'])): ?>
                                        <button type="button" class="btn btn-outline btn-sm" style="padding: 0.15rem 0.55rem; min-height: 26px; font-size: 0.8rem; border-color: rgba(236,72,153,0.45);"
                                                onclick="quickFilter('<?= htmlspecialchars($song['composer'], ENT_QUOTES) ?>')">
                                            🎼 সুরকার: <?= htmlspecialchars($song['composer']) ?>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="action-group" style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
                                <button type="button" class="btn btn-outline btn-sm" onclick="toggleLyrics(<?= $song['id'] ?>)">📜 লিরিক্স</button>
                                <a href="stage_view.php?song_id=<?= $song['id'] ?>" class="btn btn-success btn-sm">🎤 স্টেজ মোড</a>
                                <a href="songs.php?edit=<?= $song['id'] ?>" class="btn btn-outline btn-sm">✏️ এডিট</a>
                                <form method="POST" action="songs.php" style="display: inline;"
                                      onsubmit="return confirm('আপনি কি নিশ্চিতভাবে এই গানটি ডিলিট করতে চান?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="song_id" value="<?= $song['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                                </form>
                            </div>
                        </div>

                        <!-- প্রতিটি গানের লিরিক্সও শুরুতে হিডেন থাকবে, ক্লিক দিলে বের হবে -->
                        <div id="lyrics-box-<?= $song['id'] ?>"
                             style="display: none; margin-top: 0.85rem; padding: 1rem; border-radius: 10px; background: rgba(7, 11, 20, 0.75); border: 1px solid rgba(56,189,248,0.25); white-space: pre-wrap; line-height: 1.75; color: #e2e8f0;">
<?= htmlspecialchars($song['lyrics']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <p id="noSearchResult" style="display: none; text-align: center; color: var(--text-muted); padding: 1.5rem 0;">
                কোনো গান খুঁজে পাওয়া যায়নি।
            </p>
        </div>
    <?php endif; ?>
</div>

<script>
const totalSongsCount = <?= count($songs) ?>;

function toggleSongForm() {
    const card = document.getElementById('songFormCard');
    card.style.display = card.style.display === 'none' ? 'block' : 'none';
}

// পুরো গানের তালিকা দেখানো / লুকানো
function toggleSongsPanel(forceOpen = null) {
    const wrapper = document.getElementById('songsWrapper');
    const toggleBtn = document.getElementById('toggleAllSongsBtn');
    if (!wrapper) return;

    const isHidden = wrapper.style.display === 'none';
    const shouldOpen = forceOpen !== null ? forceOpen : isHidden;

    wrapper.style.display = shouldOpen ? 'block' : 'none';
    if (toggleBtn) {
        toggleBtn.textContent = shouldOpen
            ? `🙈 গানগুলো লুকান (${totalSongsCount})`
            : `👁️ গানগুলো দেখুন (${totalSongsCount})`;
    }
}

// নির্দিষ্ট গানের লিরিক্স দেখানো / লুকানো
function toggleLyrics(songId) {
    const box = document.getElementById('lyrics-box-' + songId);
    if (!box) return;
    box.style.display = box.style.display === 'none' ? 'block' : 'none';
}

// স্কেল লিখলে স্বয়ংক্রিয়ভাবে তানপুরার নোট সেট হওয়া
const scaleInput = document.getElementById('scaleInput');
const tanpuraSelect = document.getElementById('tanpuraNoteSelect');
if (scaleInput && tanpuraSelect) {
    scaleInput.addEventListener('input', function () {
        const val = this.value.trim().toUpperCase();
        const flatMap = { 'DB': 'C#', 'EB': 'D#', 'GB': 'F#', 'AB': 'G#', 'BB': 'A#' };
        const match = val.match(/^([A-G][#B]?)/);
        if (match) {
            let note = match[1];
            if (flatMap[note]) note = flatMap[note];
            if ([...tanpuraSelect.options].some(o => o.value === note)) {
                tanpuraSelect.value = note;
            }
        }
    });
}

let currentFilterMode = 'all';

function applyFilters() {
    const query = (document.getElementById('songSearch')?.value || '').toLowerCase().trim();
    const items = document.querySelectorAll('.song-item');
    let visible = 0;

    items.forEach(item => {
        const text = item.getAttribute('data-search') || '';
        const hasLyricist = item.getAttribute('data-has-lyricist') === '1';
        const hasComposer = item.getAttribute('data-has-composer') === '1';

        let modeMatch = true;
        if (currentFilterMode === 'lyricist') modeMatch = hasLyricist;
        if (currentFilterMode === 'composer') modeMatch = hasComposer;

        const searchMatch = text.includes(query);
        if (modeMatch && searchMatch) {
            item.style.display = 'flex';
            visible++;
        } else {
            item.style.display = 'none';
        }
    });

    const noRes = document.getElementById('noSearchResult');
    if (noRes) noRes.style.display = visible === 0 ? 'block' : 'none';
}

function filterMode(mode, btn) {
    currentFilterMode = mode;
    document.querySelectorAll('.filter-tab').forEach(b => {
        b.classList.remove('btn-primary');
        b.classList.add('btn-outline');
    });
    btn.classList.remove('btn-outline');
    btn.classList.add('btn-primary');

    toggleSongsPanel(true); // ফিল্টারে ক্লিক করলে গানগুলো বের হয়ে আসবে
    applyFilters();
}

function quickFilter(name) {
    const search = document.getElementById('songSearch');
    if (search) {
        search.value = name;
        toggleSongsPanel(true);
        applyFilters();
    }
}

document.getElementById('songSearch')?.addEventListener('input', function () {
    if (this.value.trim() !== '') {
        toggleSongsPanel(true);
    }
    applyFilters();
});

try {
    localStorage.setItem('stagelyrics_offline_songs', <?= json_encode($songs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?> ? JSON.stringify(<?= json_encode($songs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>) : '[]');
} catch(e) {}







</script>

<?php include 'includes/footer.php'; ?>