<?php
require_once 'includes/auth_check.php';

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';
$selected_id = (int)($_GET['id'] ?? 0);

// ১. সব অ্যাকশন হ্যান্ডলিং
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_setlist') {
        $name = trim($_POST['setlist_name'] ?? '');
        $event_date = !empty($_POST['event_date']) ? $_POST['event_date'] : null;

        if ($name === '') {
            $error = 'সেটলিস্টের নাম অবশ্যই দিতে হবে!';
        } else {
            $stmt = $pdo->prepare("INSERT INTO setlists (user_id, setlist_name, event_date) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $name, $event_date]);
            $selected_id = (int)$pdo->lastInsertId();
            $success = 'নতুন সেটলিস্ট তৈরি হয়েছে! এখন নিচে গান যুক্ত করুন। 📋';
        }
    } elseif ($action === 'delete_setlist') {
        $sl_id = (int)($_POST['setlist_id'] ?? 0);
        $stmt = $pdo->prepare("DELETE FROM setlists WHERE id = ? AND user_id = ?");
        $stmt->execute([$sl_id, $user_id]);
        if ($selected_id === $sl_id) $selected_id = 0;
        $success = 'সেটলিস্টটি ডিলিট করা হয়েছে।';
    } elseif ($action === 'add_item') {
        $sl_id = (int)($_POST['setlist_id'] ?? 0);
        $song_id = (int)($_POST['song_id'] ?? 0);
        $selected_id = $sl_id;

        $chk1 = $pdo->prepare("SELECT id FROM setlists WHERE id = ? AND user_id = ?");
        $chk1->execute([$sl_id, $user_id]);
        $chk2 = $pdo->prepare("SELECT id FROM songs WHERE id = ? AND user_id = ?");
        $chk2->execute([$song_id, $user_id]);

        if ($chk1->fetch() && $chk2->fetch()) {
            $maxStmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM setlist_items WHERE setlist_id = ?");
            $maxStmt->execute([$sl_id]);
            $next_order = (int)$maxStmt->fetchColumn();

            $ins = $pdo->prepare("INSERT INTO setlist_items (setlist_id, song_id, sort_order) VALUES (?, ?, ?)");
            $ins->execute([$sl_id, $song_id, $next_order]);
            $success = 'গানটি সেটলিস্টে যুক্ত হয়েছে! 🎵';
        }
    } elseif ($action === 'remove_item') {
        $item_id = (int)($_POST['item_id'] ?? 0);
        $sl_id = (int)($_POST['setlist_id'] ?? 0);
        $selected_id = $sl_id;

        $stmt = $pdo->prepare("
            DELETE si FROM setlist_items si
            JOIN setlists sl ON si.setlist_id = sl.id
            WHERE si.id = ? AND sl.id = ? AND sl.user_id = ?
        ");
        $stmt->execute([$item_id, $sl_id, $user_id]);
        $success = 'সেটলিস্ট থেকে গানটি সরানো হয়েছে।';
    } elseif ($action === 'move_item') {
        $item_id = (int)($_POST['item_id'] ?? 0);
        $sl_id = (int)($_POST['setlist_id'] ?? 0);
        $dir = $_POST['direction'] ?? '';
        $selected_id = $sl_id;

        $chk = $pdo->prepare("SELECT id FROM setlists WHERE id = ? AND user_id = ?");
        $chk->execute([$sl_id, $user_id]);

        if ($chk->fetch()) {
            $itemsStmt = $pdo->prepare("SELECT id, sort_order FROM setlist_items WHERE setlist_id = ? ORDER BY sort_order ASC, id ASC");
            $itemsStmt->execute([$sl_id]);
            $all_items = $itemsStmt->fetchAll();

            foreach ($all_items as $idx => $it) {
                if ((int)$it['id'] === $item_id) {
                    $swap_idx = ($dir === 'up') ? $idx - 1 : $idx + 1;
                    if (isset($all_items[$swap_idx])) {
                        $other = $all_items[$swap_idx];
                        $pdo->prepare("UPDATE setlist_items SET sort_order = ? WHERE id = ?")->execute([$swap_idx + 1, $it['id']]);
                        $pdo->prepare("UPDATE setlist_items SET sort_order = ? WHERE id = ?")->execute([$idx + 1, $other['id']]);
                    }
                    break;
                }
            }
        }
    }
}

// ২. ইউজারের সব সেটলিস্ট আনা
$slStmt = $pdo->prepare("
    SELECT sl.*, (SELECT COUNT(*) FROM setlist_items si WHERE si.setlist_id = sl.id) AS song_count
    FROM setlists sl
    WHERE sl.user_id = ?
    ORDER BY sl.created_at DESC
");
$slStmt->execute([$user_id]);
$setlists = $slStmt->fetchAll();

if ($selected_id === 0 && !empty($setlists)) {
    $selected_id = (int)$setlists[0]['id'];
}

// সিলেক্ট করা সেটলিস্টের ডিটেইলস ও গানসমূহ আনা
$current_setlist = null;
$setlist_songs = [];
if ($selected_id > 0) {
    $curStmt = $pdo->prepare("SELECT * FROM setlists WHERE id = ? AND user_id = ?");
    $curStmt->execute([$selected_id, $user_id]);
    $current_setlist = $curStmt->fetch();

    if ($current_setlist) {
        $itemsStmt = $pdo->prepare("
            SELECT si.id AS item_id, si.sort_order, s.id AS song_id, s.title, s.scale, s.tanpura_note, s.taal, s.bpm, s.original_artist
            FROM setlist_items si
            JOIN songs s ON si.song_id = s.id
            WHERE si.setlist_id = ?
            ORDER BY si.sort_order ASC, si.id ASC
        ");
        $itemsStmt->execute([$selected_id]);
        $setlist_songs = $itemsStmt->fetchAll();
    }
}

$allSongsStmt = $pdo->prepare("SELECT id, title, scale FROM songs WHERE user_id = ? ORDER BY title ASC");
$allSongsStmt->execute([$user_id]);
$all_songs = $allSongsStmt->fetchAll();

include 'includes/header.php';
?>

<div class="no-print" style="margin-bottom: 1.5rem;">
    <h1>📋 কনসার্ট ও শো সেটলিস্ট</h1>
    <p style="color: var(--text-muted);">প্রতিটি অনুষ্ঠানের জন্য গানের সিরিয়াল আগে থেকেই সাজিয়ে রাখুন</p>
</div>

<?php if ($error): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if ($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- নতুন সেটলিস্ট তৈরি (প্রিন্টে লুকানো থাকবে) -->
<div class="card no-print" style="border-top: 3px solid var(--pink);">
    <h3 style="margin-bottom: 1rem;">➕ নতুন সেটলিস্ট (শো) তৈরি করুন</h3>
    <form method="POST" action="setlists.php" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; align-items: end;">
        <input type="hidden" name="action" value="create_setlist">
        <div class="form-group" style="margin-bottom: 0;">
            <label>শো / কনসার্টের নাম *</label>
            <input type="text" name="setlist_name" class="form-control" required placeholder="যেমন: ঢাকা কনসার্ট ২০২৬">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label>অনুষ্ঠানের তারিখ (ঐচ্ছিক)</label>
            <input type="date" name="event_date" class="form-control">
        </div>
        <button type="submit" class="btn btn-warm">💾 সেটলিস্ট তৈরি করুন</button>
    </form>
</div>

<!-- আপনার সেটলিস্টগুলো (প্রিন্টে লুকানো থাকবে) -->
<div class="card no-print">
    <h3 style="margin-bottom: 1rem;">🗂️ আপনার সব সেটলিস্ট (<?= count($setlists) ?>)</h3>
    <?php if (empty($setlists)): ?>
        <p style="color: var(--text-muted);">এখনো কোনো সেটলিস্ট তৈরি করা হয়নি। উপরের ফর্ম থেকে একটি তৈরি করুন!</p>
    <?php else: ?>
        <?php foreach ($setlists as $sl): ?>
            <div class="list-item" style="<?= (int)$sl['id'] === $selected_id ? 'border-color: var(--cyan); background: rgba(6,182,212,0.08);' : '' ?>">
                <div>
                    <strong style="font-size: 1.05rem;"><?= htmlspecialchars($sl['setlist_name']) ?></strong>
                    <span class="badge badge-cyan">🎵 <?= (int)$sl['song_count'] ?> টি গান</span>
                    <?php if ($sl['event_date']): ?>
                        <span class="badge">📅 <?= htmlspecialchars($sl['event_date']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="action-group" style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
                    <?php if ((int)$sl['song_count'] > 0): ?>
                        <a href="stage_view.php?setlist_id=<?= $sl['id'] ?>" class="btn btn-success btn-sm">🎤 স্টেজ মোড</a>
                    <?php endif; ?>
                    <a href="setlists.php?id=<?= $sl['id'] ?>" class="btn btn-outline btn-sm">📝 গান সাজান</a>
                    <form method="POST" action="setlists.php" style="display: inline;"
                          onsubmit="return confirm('এই সেটলিস্টটি ডিলিট করতে চান?');">
                        <input type="hidden" name="action" value="delete_setlist">
                        <input type="hidden" name="setlist_id" value="<?= $sl['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm">🗑️</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- সিলেক্ট করা সেটলিস্টে গান যোগ ও প্রিন্টযোগ্য কিউ-শিট -->
<?php if ($current_setlist): ?>
<div class="card" style="border-top: 3px solid var(--emerald);">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.2rem;">
        <div>
            <h3>🎶 "<?= htmlspecialchars($current_setlist['setlist_name']) ?>" — গানের সিরিয়াল</h3>
            <?php if (!empty($current_setlist['event_date'])): ?>
                <div class="print-only" style="font-size: 0.95rem; margin-top: 0.2rem;">
                    তারিখ: <?= htmlspecialchars($current_setlist['event_date']) ?> | শিল্পী: <?= htmlspecialchars($_SESSION['user_name']) ?>
                </div>
            <?php endif; ?>
            <small class="no-print" style="color: var(--text-muted);">তীর চিহ্ন (`⬆` `⬇`) দিয়ে গানের ক্রম পরিবর্তন করুন</small>
        </div>
        <?php if (!empty($setlist_songs)): ?>
            <div class="no-print" style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <a href="stage_view.php?setlist_id=<?= $current_setlist['id'] ?>" class="btn btn-success">
                    🎤 স্টেজ পারফরম্যান্স শুরু করুন
                </a>
                <button type="button" onclick="window.print()" class="btn btn-outline">
                    🖨️ প্রিন্ট / PDF
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- গান যোগ করার ফর্ম -->
    <?php if (empty($all_songs)): ?>
        <div class="alert alert-error no-print">
            আপনার ভান্ডারে কোনো গান নেই! আগে <a href="songs.php" style="color: #fff; text-decoration: underline;">সব গান</a> পেজে গিয়ে গান যোগ করুন।
        </div>
    <?php else: ?>
        <form method="POST" action="setlists.php?id=<?= $current_setlist['id'] ?>" class="no-print"
              style="display: flex; gap: 0.6rem; flex-wrap: wrap; margin-bottom: 1.4rem;">
            <input type="hidden" name="action" value="add_item">
            <input type="hidden" name="setlist_id" value="<?= $current_setlist['id'] ?>">
            <select name="song_id" class="form-control" style="flex: 1; min-width: 220px;" required>
                <option value="">-- তালিকায় যোগ করতে গান বাছাই করুন --</option>
                <?php foreach ($all_songs as $s): ?>
                    <option value="<?= $s['id'] ?>">
                        <?= htmlspecialchars($s['title']) ?> <?= $s['scale'] ? '(' . htmlspecialchars($s['scale']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">+ যুক্ত করুন</button>
        </form>
    <?php endif; ?>

    <!-- সেটলিস্টের গানের সিরিয়াল -->
    <?php if (empty($setlist_songs)): ?>
        <p style="color: var(--text-muted); text-align: center; padding: 1.2rem 0;">
            এই সেটলিস্টে এখনো কোনো গান যোগ করা হয়নি।
        </p>
    <?php else: ?>
        <?php foreach ($setlist_songs as $index => $item): ?>
            <div class="list-item">
                <div style="display: flex; align-items: center; gap: 0.8rem;">
                    <span style="width: 30px; height: 30px; border-radius: 50%; background: var(--grad-primary); display: inline-flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0;">
                        <?= $index + 1 ?>
                    </span>
                    <div>
                        <strong><?= htmlspecialchars($item['title']) ?></strong>
                        <span class="badge badge-cyan">🎻 <?= htmlspecialchars($item['tanpura_note'] ?? 'C') ?></span>
                        <span class="badge">🥁 <?= htmlspecialchars($item['taal'] ?? 'Kaharwa') ?> (<?= (int)($item['bpm'] ?? 90) ?> BPM)</span>
                        <?php if ($item['original_artist']): ?>
                            <small style="color: var(--text-muted); display: block;"><?= htmlspecialchars($item['original_artist']) ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="no-print" style="display: flex; gap: 0.35rem;">
                    <?php if ($index > 0): ?>
                        <form method="POST" action="setlists.php?id=<?= $current_setlist['id'] ?>" style="display: inline;">
                            <input type="hidden" name="action" value="move_item">
                            <input type="hidden" name="setlist_id" value="<?= $current_setlist['id'] ?>">
                            <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                            <input type="hidden" name="direction" value="up">
                            <button type="submit" class="btn btn-outline btn-sm" title="উপরে নিন">⬆</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($index < count($setlist_songs) - 1): ?>
                        <form method="POST" action="setlists.php?id=<?= $current_setlist['id'] ?>" style="display: inline;">
                            <input type="hidden" name="action" value="move_item">
                            <input type="hidden" name="setlist_id" value="<?= $current_setlist['id'] ?>">
                            <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                            <input type="hidden" name="direction" value="down">
                            <button type="submit" class="btn btn-outline btn-sm" title="নিচে নিন">⬇</button>
                        </form>
                    <?php endif; ?>

                    <form method="POST" action="setlists.php?id=<?= $current_setlist['id'] ?>" style="display: inline;">
                        <input type="hidden" name="action" value="remove_item">
                        <input type="hidden" name="setlist_id" value="<?= $current_setlist['id'] ?>">
                        <input type="hidden" name="item_id" value="<?= $item['item_id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="সরান">✕</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>