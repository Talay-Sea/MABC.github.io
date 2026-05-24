<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require_once '../includes/db.php';

// ── HANDLE ACTIONS ──
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {

    // Add announcement
    if ($_POST['action'] === 'add_announcement') {
        $title     = trim($_POST['title'] ?? '');
        $content   = trim($_POST['content'] ?? '');
        $is_urgent = isset($_POST['is_urgent']) ? 1 : 0;
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        if ($title && $content) {
            $stmt = $conn->prepare("INSERT INTO announcements (title, content, is_urgent, is_active) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssii", $title, $content, $is_urgent, $is_active);
            $stmt->execute();
            $stmt->close();
            $_SESSION['msg'] = ['type' => 'success', 'text' => "Announcement \"$title\" published successfully."];
        }
        header("Location: admin_announcements.php"); exit;
    }

    // Update announcement
    if ($_POST['action'] === 'update_announcement') {
        $id        = (int)$_POST['ann_id'];
        $title     = trim($_POST['title'] ?? '');
        $content   = trim($_POST['content'] ?? '');
        $is_urgent = isset($_POST['is_urgent']) ? 1 : 0;
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        $stmt = $conn->prepare("UPDATE announcements SET title=?, content=?, is_urgent=?, is_active=? WHERE id=?");
        $stmt->bind_param("ssiis", $title, $content, $is_urgent, $is_active, $id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['msg'] = ['type' => 'success', 'text' => "Announcement updated successfully."];
        header("Location: admin_announcements.php"); exit;
    }

    // Toggle active status
    if ($_POST['action'] === 'toggle_active') {
        $id  = (int)$_POST['ann_id'];
        $val = (int)$_POST['current_active'] === 1 ? 0 : 1;
        $conn->query("UPDATE announcements SET is_active = $val WHERE id = $id");
        $_SESSION['msg'] = ['type' => 'success', 'text' => $val ? "Announcement published." : "Announcement unpublished."];
        header("Location: admin_announcements.php"); exit;
    }

    // Delete announcement
    if ($_POST['action'] === 'delete_announcement') {
        $id = (int)$_POST['ann_id'];
        $conn->query("DELETE FROM announcements WHERE id = $id");
        $_SESSION['msg'] = ['type' => 'success', 'text' => "Announcement deleted."];
        header("Location: admin_announcements.php"); exit;
    }
}

// ── FETCH DATA ──
$filter = $_GET['filter'] ?? 'all';
$where = match($filter) {
    'active'   => "WHERE is_active = 1",
    'inactive' => "WHERE is_active = 0",
    'urgent'   => "WHERE is_urgent = 1",
    default    => "",
};

$announcements = [];
$result = $conn->query("SELECT * FROM announcements $where ORDER BY is_urgent DESC, created_at DESC");
if ($result) while ($row = $result->fetch_assoc()) $announcements[] = $row;

// ── STATS ──
$stats = ['total' => 0, 'active' => 0, 'urgent' => 0, 'inactive' => 0];
$sr = $conn->query("SELECT COUNT(*) as total, SUM(is_active) as active, SUM(is_urgent) as urgent, SUM(is_active=0) as inactive FROM announcements");
if ($sr && $row = $sr->fetch_assoc()) {
    $stats['total']    = (int)$row['total'];
    $stats['active']   = (int)$row['active'];
    $stats['urgent']   = (int)$row['urgent'];
    $stats['inactive'] = (int)$row['inactive'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements — Milaflor Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --brown-dark:#2A1500; --brown-light:#7A4510;
            --gold-main:#F5C518; --gold-light:#FFD84D; --gold-dark:#C9961A; --gold-muted:rgba(245,197,24,0.12);
            --cream:#FDF6E3; --cream-mid:#F5EDD5; --cream-dark:#E8D9B0;
            --text-body:#3D2800; --text-light:#F5EDD5; --text-muted:rgba(245,237,213,0.65);
            --white:#fff; --green:#1A6B3C; --red:#C0392B;
            --radius:12px; --radius-sm:8px; --sidebar-w:260px; --topbar-h:68px;
            --transition:0.3s cubic-bezier(0.4,0,0.2,1);
        }
        html,body { height:100%; font-family:'DM Sans',sans-serif; background:var(--cream); color:var(--text-body); }
        .layout { display:flex; min-height:100vh; }

        /* SIDEBAR */
        .sidebar { width:var(--sidebar-w); min-width:var(--sidebar-w); background:var(--brown-dark); border-right:2px solid var(--gold-dark); display:flex; flex-direction:column; position:fixed; top:0; left:0; bottom:0; z-index:200; }
        .sidebar-brand { display:flex; align-items:center; gap:12px; padding:22px 20px; border-bottom:1px solid rgba(245,197,24,0.15); }
        .sidebar-title .t1 { display:block; font-family:'Playfair Display',serif; font-weight:900; font-size:.85rem; color:var(--gold-main); letter-spacing:.1em; }
        .sidebar-title .t2 { font-size:.65rem; color:var(--text-muted); }
        .sidebar-nav { flex:1; padding:16px 12px; overflow-y:auto; }
        .nav-section-label { font-size:.62rem; font-weight:600; letter-spacing:.15em; text-transform:uppercase; color:rgba(245,197,24,0.4); padding:16px 10px 8px; }
        .nav-item { display:flex; align-items:center; gap:10px; padding:10px 14px; border-radius:var(--radius-sm); color:var(--text-muted); text-decoration:none; font-size:.875rem; font-weight:500; transition:var(--transition); margin-bottom:2px; }
        .nav-item:hover { background:var(--gold-muted); color:var(--gold-main); }
        .nav-item.active { background:var(--gold-main); color:var(--brown-dark); font-weight:600; }
        .nav-icon { font-size:1.05rem; width:20px; text-align:center; }
        .sidebar-footer { padding:16px 12px; border-top:1px solid rgba(245,197,24,0.15); }
        .btn-logout { display:flex; align-items:center; gap:8px; width:100%; padding:9px 14px; background:rgba(192,57,43,0.15); border:1px solid rgba(192,57,43,0.3); border-radius:var(--radius-sm); color:#e07060; font-family:'DM Sans',sans-serif; font-size:.83rem; cursor:pointer; text-decoration:none; transition:var(--transition); }
        .btn-logout:hover { background:rgba(192,57,43,0.3); color:#ff9080; }

        /* MAIN */
        .main { margin-left:var(--sidebar-w); flex:1; display:flex; flex-direction:column; }
        .topbar { height:var(--topbar-h); background:var(--white); border-bottom:2px solid var(--cream-dark); display:flex; align-items:center; justify-content:space-between; padding:0 32px; position:sticky; top:0; z-index:100; box-shadow:0 2px 12px rgba(42,21,0,0.06); }
        .topbar-left h1 { font-family:'Playfair Display',serif; font-size:1.35rem; font-weight:700; color:var(--brown-dark); }
        .topbar-left p { font-size:.75rem; color:var(--brown-light); margin-top:1px; }
        .page-content { padding:28px 32px; flex:1; }

        /* ALERT */
        .alert { padding:14px 18px; border-radius:var(--radius); margin-bottom:20px; font-size:.9rem; }
        .alert.success { background:rgba(26,107,60,0.1); border:1px solid rgba(26,107,60,0.3); color:var(--green); }

        /* STATS */
        .stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:14px; margin-bottom:24px; }
        .stat-card { background:var(--white); border:1px solid var(--cream-dark); border-radius:var(--radius); padding:18px; text-align:center; }
        .stat-number { font-family:'Playfair Display',serif; font-size:2rem; font-weight:700; color:var(--brown-dark); line-height:1; }
        .stat-label { font-size:.7rem; font-weight:600; color:var(--brown-light); text-transform:uppercase; letter-spacing:.05em; margin-top:4px; }
        .stat-icon { font-size:1.3rem; margin-bottom:6px; }

        /* TOOLBAR */
        .toolbar { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:20px; flex-wrap:wrap; }
        .filter-tabs { display:flex; gap:4px; background:var(--cream-mid); border-radius:var(--radius-sm); padding:4px; }
        .filter-tab { padding:7px 14px; border-radius:6px; font-size:.82rem; font-weight:500; cursor:pointer; text-decoration:none; color:var(--brown-light); transition:var(--transition); border:none; background:none; font-family:'DM Sans',sans-serif; }
        .filter-tab.active { background:var(--white); color:var(--brown-dark); font-weight:600; box-shadow:0 1px 4px rgba(0,0,0,0.08); }
        .btn-primary { display:inline-flex; align-items:center; gap:8px; padding:10px 18px; background:var(--gold-main); color:var(--brown-dark); border:none; border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.875rem; font-weight:600; cursor:pointer; transition:var(--transition); text-decoration:none; white-space:nowrap; }
        .btn-primary:hover { background:var(--gold-light); transform:translateY(-2px); }

        /* ANNOUNCEMENT CARDS */
        .cards-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(340px, 1fr)); gap:16px; }
        .ann-card { background:var(--white); border:1px solid var(--cream-dark); border-radius:var(--radius); padding:20px; display:flex; flex-direction:column; gap:10px; transition:var(--transition); position:relative; overflow:hidden; }
        .ann-card:hover { box-shadow:0 4px 20px rgba(42,21,0,0.08); transform:translateY(-2px); }
        .ann-card.urgent { border-left:4px solid #dc3545; }
        .ann-card.inactive { opacity:.6; }
        .ann-card-badges { display:flex; gap:6px; flex-wrap:wrap; }
        .badge { display:inline-flex; align-items:center; gap:4px; padding:3px 10px; border-radius:20px; font-size:.7rem; font-weight:700; letter-spacing:.03em; }
        .badge-urgent  { background:#f8d7da; color:#721c24; border:1px solid #dc3545; }
        .badge-active  { background:#d4edda; color:#155724; border:1px solid #28a745; }
        .badge-inactive{ background:#e2e3e5; color:#495057; border:1px solid #adb5bd; }
        .ann-title { font-family:'Playfair Display',serif; font-size:1.05rem; font-weight:700; color:var(--brown-dark); line-height:1.3; }
        .ann-content { font-size:.85rem; color:var(--brown-light); line-height:1.6; flex:1; }
        .ann-meta { font-size:.72rem; color:#aaa; padding-top:8px; border-top:1px solid var(--cream-mid); }
        .ann-actions { display:flex; gap:6px; justify-content:flex-end; }
        .btn-action { display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:50%; border:1px solid var(--cream-dark); background:var(--cream); color:var(--brown-dark); cursor:pointer; font-size:.85rem; transition:var(--transition); }
        .btn-action:hover { background:var(--gold-main); border-color:var(--gold-main); }
        .btn-action.danger:hover { background:var(--red); border-color:var(--red); color:#fff; }
        .btn-action.toggle-off { background:#fff3cd; border-color:#ffc107; }
        .btn-action.toggle-on  { background:#d4edda; border-color:#28a745; }

        /* EMPTY */
        .empty-state { text-align:center; padding:60px 40px; color:var(--brown-light); background:var(--white); border:1px solid var(--cream-dark); border-radius:var(--radius); }

        /* PREVIEW BANNER (like index.php) */
        .preview-section { margin-bottom:24px; background:var(--white); border:1px solid var(--cream-dark); border-radius:var(--radius); overflow:hidden; }
        .preview-header { padding:14px 20px; background:var(--cream-mid); border-bottom:1px solid var(--cream-dark); display:flex; align-items:center; justify-content:space-between; }
        .preview-header span { font-size:.78rem; font-weight:600; color:var(--brown-light); text-transform:uppercase; letter-spacing:.08em; }
        .preview-header a { font-size:.75rem; color:var(--gold-dark); text-decoration:none; }
        .preview-inner { padding:20px; display:flex; gap:12px; flex-wrap:wrap; }
        .preview-card { flex:1; min-width:200px; background:var(--cream); border-radius:var(--radius-sm); padding:14px 16px; border-left:3px solid var(--gold-dark); }
        .preview-card.urgent { border-left-color:#dc3545; background:#fff5f5; }
        .preview-card h4 { font-family:'Playfair Display',serif; font-size:.95rem; color:var(--brown-dark); margin-bottom:4px; }
        .preview-card p { font-size:.78rem; color:var(--brown-light); line-height:1.5; }
        .preview-card .pdate { font-size:.68rem; color:#aaa; margin-top:8px; }
        .preview-empty { font-size:.85rem; color:#aaa; padding:10px 0; }

        /* MODAL */
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:300; align-items:center; justify-content:center; padding:20px; }
        .modal-overlay.open { display:flex; }
        .modal { background:var(--white); border-radius:var(--radius); max-width:520px; width:100%; max-height:90vh; overflow-y:auto; box-shadow:0 20px 60px rgba(0,0,0,0.2); animation:slideUp .3s ease; }
        @keyframes slideUp { from{opacity:0;transform:translateY(30px)} to{opacity:1;transform:translateY(0)} }
        .modal-header { padding:20px; border-bottom:1px solid var(--cream-dark); display:flex; align-items:center; justify-content:space-between; background:var(--cream); }
        .modal-header h2 { font-family:'Playfair Display',serif; font-size:1.2rem; font-weight:700; color:var(--brown-dark); }
        .modal-close { background:none; border:none; font-size:1.4rem; cursor:pointer; color:var(--brown-light); }
        .modal-body { padding:24px; }
        .modal-footer { padding:16px 24px; border-top:1px solid var(--cream-dark); display:flex; gap:8px; justify-content:flex-end; background:var(--cream); }
        .form-group { margin-bottom:16px; }
        .form-group label { display:block; font-size:.75rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--brown-light); margin-bottom:6px; }
        .form-group input[type="text"],
        .form-group textarea { width:100%; padding:10px 12px; border:1px solid var(--cream-dark); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.9rem; color:var(--text-body); resize:vertical; }
        .form-group input:focus, .form-group textarea:focus { outline:none; border-color:var(--gold-main); box-shadow:0 0 0 3px var(--gold-muted); }
        .form-group textarea { min-height:110px; }
        .checkbox-row { display:flex; align-items:center; gap:10px; padding:10px 14px; border-radius:var(--radius-sm); border:1px solid var(--cream-dark); background:var(--cream); cursor:pointer; }
        .checkbox-row input[type="checkbox"] { width:16px; height:16px; accent-color:var(--gold-main); cursor:pointer; }
        .checkbox-row span { font-size:.875rem; color:var(--text-body); }
        .checkbox-row small { font-size:.75rem; color:var(--brown-light); }
        .checkbox-group { display:flex; flex-direction:column; gap:8px; }
        .btn-secondary { padding:9px 18px; background:var(--cream); border:1px solid var(--cream-dark); color:var(--brown-dark); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.875rem; cursor:pointer; transition:var(--transition); }
        .btn-danger { padding:9px 18px; background:rgba(192,57,43,0.1); border:1px solid rgba(192,57,43,0.3); color:var(--red); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.875rem; cursor:pointer; transition:var(--transition); }
        .btn-danger:hover { background:var(--red); color:#fff; }

        /* LIVE PREVIEW in modal */
        .live-preview { margin-top:16px; padding:14px 16px; background:var(--cream); border-radius:var(--radius-sm); border-left:3px solid var(--gold-dark); }
        .live-preview.urgent { border-left-color:#dc3545; background:#fff5f5; }
        .live-preview h4 { font-family:'Playfair Display',serif; font-size:.95rem; color:var(--brown-dark); }
        .live-preview p { font-size:.78rem; color:var(--brown-light); margin-top:4px; line-height:1.5; }
        .preview-label { font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.1em; color:#aaa; margin-bottom:6px; }
    </style>
</head>
<body>
<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Announcements</h1>
                <p>Manage public announcements shown on the homepage</p>
            </div>
            <button class="btn-primary" onclick="openModal('addModal')">New Announcement</button>
        </div>

        <div class="page-content">

            <?php if (isset($_SESSION['msg'])): ?>
            <div class="alert success">✓ <?= htmlspecialchars($_SESSION['msg']['text']) ?></div>
            <?php unset($_SESSION['msg']); endif; ?>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?= $stats['total'] ?></div>
                    <div class="stat-label">Total</div>
                </div>
                <div class="stat-card" style="border-color:#28a745">
                    <div class="stat-number" style="color:#155724"><?= $stats['active'] ?></div>
                    <div class="stat-label">Published</div>
                </div>
                <div class="stat-card" style="border-color:#dc3545">
                    <div class="stat-number" style="color:#721c24"><?= $stats['urgent'] ?></div>
                    <div class="stat-label">Urgent</div>
                </div>
                <div class="stat-card" style="border-color:#adb5bd">
                    <div class="stat-number" style="color:#6c757d"><?= $stats['inactive'] ?></div>
                    <div class="stat-label">Unpublished</div>
                </div>
            </div>

            <!-- HOMEPAGE PREVIEW -->
            <?php
            $preview_items = [];
            $pr = $conn->query("SELECT * FROM announcements WHERE is_active=1 ORDER BY is_urgent DESC, created_at DESC LIMIT 3");
            if ($pr) while ($row = $pr->fetch_assoc()) $preview_items[] = $row;
            ?>
            <div class="preview-section">
                <div class="preview-header">
                    <span>Homepage Preview — what visitors currently see (top 3 active)</span>
                    <a href="../index.php" target="_blank">View live page →</a>
                </div>
                <div class="preview-inner">
                    <?php if (!empty($preview_items)): ?>
                        <?php foreach ($preview_items as $p): ?>
                        <div class="preview-card <?= $p['is_urgent'] ? 'urgent' : '' ?>">
                            <h4><?= htmlspecialchars($p['title']) ?></h4>
                            <p><?= htmlspecialchars(mb_strimwidth($p['content'], 0, 100, '…')) ?></p>
                            <div class="pdate"><?= date('F j, Y', strtotime($p['created_at'])) ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="preview-empty">No active announcements — homepage will show "No Announcements".</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- FILTER TABS + TABLE/CARDS -->
            <div class="toolbar">
                <div class="filter-tabs">
                    <a href="admin_announcements.php"          class="filter-tab <?= $filter==='all'      ? 'active':'' ?>">All</a>
                    <a href="?filter=active"   class="filter-tab <?= $filter==='active'    ? 'active':'' ?>">Published</a>
                    <a href="?filter=inactive" class="filter-tab <?= $filter==='inactive'  ? 'active':'' ?>">Unpublished</a>
                    <a href="?filter=urgent"   class="filter-tab <?= $filter==='urgent'    ? 'active':'' ?>">Urgent</a>
                </div>
            </div>

            <?php if (!empty($announcements)): ?>
            <div class="cards-grid">
                <?php foreach ($announcements as $ann): ?>
                <div class="ann-card <?= $ann['is_urgent'] ? 'urgent' : '' ?> <?= !$ann['is_active'] ? 'inactive' : '' ?>">
                    <div class="ann-card-badges">
                        <?php if ($ann['is_urgent']): ?>
                            <span class="badge badge-urgent">Urgent</span>
                        <?php endif; ?>
                        <?php if ($ann['is_active']): ?>
                            <span class="badge badge-active">Published</span>
                        <?php else: ?>
                            <span class="badge badge-inactive">Unpublished</span>
                        <?php endif; ?>
                    </div>
                    <div class="ann-title"><?= htmlspecialchars($ann['title']) ?></div>
                    <div class="ann-content"><?= htmlspecialchars(mb_strimwidth($ann['content'], 0, 160, '…')) ?></div>
                    <div class="ann-meta">Posted <?= date('F j, Y \a\t g:i A', strtotime($ann['created_at'])) ?></div>
                    <div class="ann-actions">
                        <!-- Toggle publish -->
                        <form method="POST" style="display:inline">
                            <input type="hidden" name="action" value="toggle_active">
                            <input type="hidden" name="ann_id" value="<?= $ann['id'] ?>">
                            <input type="hidden" name="current_active" value="<?= $ann['is_active'] ?>">
                            <button type="submit" class="btn-action <?= $ann['is_active'] ? 'toggle-on' : 'toggle-off' ?>"
                                title="<?= $ann['is_active'] ? 'Unpublish' : 'Publish' ?>">
                                <?= $ann['is_active'] ? '👁️' : '🚫' ?>
                            </button>
                        </form>
                        <button class="btn-action" title="Edit" onclick='openEdit(<?= json_encode($ann) ?>)'>✏️</button>
                        <button class="btn-action danger" title="Delete" onclick="deleteAnn(<?= $ann['id'] ?>, '<?= addslashes($ann['title']) ?>')">🗑️</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <div style="font-size:3rem;opacity:.3;margin-bottom:12px"></div>
                <p>No announcements found. Create your first one!</p>
                <br>
                <button class="btn-primary" onclick="openModal('addModal')">New Announcement</button>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal" onclick="if(event.target===this)closeModal('addModal')">
    <div class="modal">
        <div class="modal-header">
            <h2>New Announcement</h2>
            <button class="modal-close" onclick="closeModal('addModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_announcement">
            <div class="modal-body">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" id="add-title" placeholder="e.g. Holiday Schedule Notice" required oninput="updatePreview('add')">
                </div>
                <div class="form-group">
                    <label>Content *</label>
                    <textarea name="content" id="add-content" placeholder="Write your announcement here…" required oninput="updatePreview('add')"></textarea>
                </div>
                <div class="checkbox-group">
                    <label class="checkbox-row">
                        <input type="checkbox" name="is_urgent" id="add-urgent" onchange="updatePreview('add')">
                        <div>
                            <span>Mark as Urgent</span><br>
                            <small>Highlighted in red on the homepage</small>
                        </div>
                    </label>
                    <label class="checkbox-row">
                        <input type="checkbox" name="is_active" id="add-active" checked>
                        <div>
                            <span>✅ Publish immediately</span><br>
                            <small>Visible to visitors right away</small>
                        </div>
                    </label>
                </div>
                <!-- Live preview -->
                <div style="margin-top:16px">
                    <div class="preview-label">Live Preview</div>
                    <div class="live-preview" id="add-preview">
                        <h4 id="add-preview-title" style="color:#aaa;font-style:italic">Your title will appear here</h4>
                        <p id="add-preview-content" style="color:#aaa;font-style:italic">Your content will appear here</p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-primary">Publish</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal" onclick="if(event.target===this)closeModal('editModal')">
    <div class="modal">
        <div class="modal-header">
            <h2>Edit Announcement</h2>
            <button class="modal-close" onclick="closeModal('editModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="update_announcement">
            <input type="hidden" name="ann_id" id="edit-id">
            <div class="modal-body">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" id="edit-title" required oninput="updatePreview('edit')">
                </div>
                <div class="form-group">
                    <label>Content *</label>
                    <textarea name="content" id="edit-content" required oninput="updatePreview('edit')"></textarea>
                </div>
                <div class="checkbox-group">
                    <label class="checkbox-row">
                        <input type="checkbox" name="is_urgent" id="edit-urgent" onchange="updatePreview('edit')">
                        <div>
                            <span>Mark as Urgent</span><br>
                            <small>Highlighted in red on the homepage</small>
                        </div>
                    </label>
                    <label class="checkbox-row">
                        <input type="checkbox" name="is_active" id="edit-active">
                        <div>
                            <span>Published</span><br>
                            <small>Visible to visitors</small>
                        </div>
                    </label>
                </div>
                <div style="margin-top:16px">
                    <div class="preview-label">Live Preview</div>
                    <div class="live-preview" id="edit-preview">
                        <h4 id="edit-preview-title"></h4>
                        <p id="edit-preview-content"></p>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- DELETE FORM -->
<form method="POST" id="deleteForm" style="display:none">
    <input type="hidden" name="action" value="delete_announcement">
    <input type="hidden" name="ann_id" id="delete-id">
</form>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

function openEdit(a) {
    document.getElementById('edit-id').value       = a.id;
    document.getElementById('edit-title').value    = a.title;
    document.getElementById('edit-content').value  = a.content;
    document.getElementById('edit-urgent').checked = a.is_urgent == 1;
    document.getElementById('edit-active').checked = a.is_active == 1;
    updatePreview('edit');
    openModal('editModal');
}

function deleteAnn(id, name) {
    if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;
    document.getElementById('delete-id').value = id;
    document.getElementById('deleteForm').submit();
}

function updatePreview(prefix) {
    const title   = document.getElementById(prefix + '-title').value || 'Your title will appear here';
    const content = document.getElementById(prefix + '-content').value || 'Your content will appear here';
    const urgent  = document.getElementById(prefix + '-urgent').checked;

    const preview = document.getElementById(prefix + '-preview');
    document.getElementById(prefix + '-preview-title').textContent   = title;
    document.getElementById(prefix + '-preview-content').textContent = content;

    if (urgent) {
        preview.classList.add('urgent');
    } else {
        preview.classList.remove('urgent');
    }
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
});
</script>

</body>
</html>