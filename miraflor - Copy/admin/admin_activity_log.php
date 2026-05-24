<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require_once '../includes/db.php';

// ── HANDLE CLEAR ALL ──
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'clear_all') {
        $conn->query("DELETE FROM activity_logs");
        $_SESSION['msg'] = ['type' => 'success', 'text' => "All activity logs cleared."];
        header("Location: admin_activity_log.php"); exit;
    }
    if ($_POST['action'] === 'delete_log') {
        $id = (int)$_POST['log_id'];
        $conn->query("DELETE FROM activity_logs WHERE id = $id");
        header("Location: admin_activity_log.php" . (isset($_GET['page']) ? "?page={$_GET['page']}" : "")); exit;
    }
}

// ── FILTERS ──
$search      = trim($_GET['search'] ?? '');
$filter_action = $_GET['action_filter'] ?? '';
$date_from   = $_GET['date_from'] ?? '';
$date_to     = $_GET['date_to'] ?? '';

$conditions = [];
if ($search)        $conditions[] = "(action LIKE '%" . $conn->real_escape_string($search) . "%' OR description LIKE '%" . $conn->real_escape_string($search) . "%')";
if ($filter_action) $conditions[] = "action = '" . $conn->real_escape_string($filter_action) . "'";
if ($date_from)     $conditions[] = "DATE(created_at) >= '" . $conn->real_escape_string($date_from) . "'";
if ($date_to)       $conditions[] = "DATE(created_at) <= '" . $conn->real_escape_string($date_to) . "'";

$where = $conditions ? "WHERE " . implode(" AND ", $conditions) : "";

// ── PAGINATION ──
$per_page = 20;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $per_page;

$total_result = $conn->query("SELECT COUNT(*) as cnt FROM activity_logs $where");
$total = $total_result ? (int)$total_result->fetch_assoc()['cnt'] : 0;
$total_pages = max(1, ceil($total / $per_page));

$logs = [];
$result = $conn->query("SELECT al.*, au.username FROM activity_logs al LEFT JOIN admin_users au ON al.admin_id = au.id $where ORDER BY al.created_at DESC LIMIT $per_page OFFSET $offset");
if ($result) while ($row = $result->fetch_assoc()) $logs[] = $row;

// ── DISTINCT ACTIONS for filter dropdown ──
$action_types = [];
$ar = $conn->query("SELECT DISTINCT action FROM activity_logs ORDER BY action");
if ($ar) while ($row = $ar->fetch_assoc()) $action_types[] = $row['action'];

// ── STATS ──
$today_count  = (int)$conn->query("SELECT COUNT(*) as c FROM activity_logs WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['c'];
$week_count   = (int)$conn->query("SELECT COUNT(*) as c FROM activity_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch_assoc()['c'];
$total_count  = (int)$conn->query("SELECT COUNT(*) as c FROM activity_logs")->fetch_assoc()['c'];
$admin_count  = (int)$conn->query("SELECT COUNT(DISTINCT admin_id) as c FROM activity_logs")->fetch_assoc()['c'];

// Icon map for action types
function actionIcon($action) {
    $map = [
        'Dashboard View'   => '',
        'Logout'           => '',
        'Add'              => '',
        'Update'           => '',
        'Delete'           => '',
        'Vaccine'          => '',
        'Patient'          => '',
        'Appointment'      => '',
        'Announcement'     => '',
        'Stock'            => '',
    ];
    foreach ($map as $key => $icon) {
        if (stripos($action, $key) !== false) return $icon;
    }
    return '📋';
}

function actionColor($action) {
    if (stripos($action, 'delete') !== false || stripos($action, 'logout') !== false) return '#dc3545';
    if (stripos($action, 'add') !== false    || stripos($action, 'login') !== false)  return '#28a745';
    if (stripos($action, 'update') !== false || stripos($action, 'edit') !== false)   return '#ffc107';
    if (stripos($action, 'view') !== false   || stripos($action, 'dashboard') !== false) return '#6c757d';
    return '#7A4510';
}

function buildQuery($overrides = []) {
    $params = array_merge([
        'search'        => $_GET['search'] ?? '',
        'action_filter' => $_GET['action_filter'] ?? '',
        'date_from'     => $_GET['date_from'] ?? '',
        'date_to'       => $_GET['date_to'] ?? '',
        'page'          => $_GET['page'] ?? 1,
    ], $overrides);
    return '?' . http_build_query(array_filter($params, fn($v) => $v !== ''));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Log — Milaflor Admin</title>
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
        .topbar-left p  { font-size:.75rem; color:var(--brown-light); margin-top:1px; }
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

        /* FILTERS */
        .filters-bar { background:var(--white); border:1px solid var(--cream-dark); border-radius:var(--radius); padding:16px 20px; margin-bottom:20px; display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; }
        .filter-group { display:flex; flex-direction:column; gap:5px; flex:1; min-width:140px; }
        .filter-group label { font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.08em; color:var(--brown-light); }
        .filter-group input,
        .filter-group select { padding:8px 10px; border:1px solid var(--cream-dark); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.85rem; color:var(--text-body); background:var(--cream); }
        .filter-group input:focus,
        .filter-group select:focus { outline:none; border-color:var(--gold-main); box-shadow:0 0 0 3px var(--gold-muted); }
        .filter-actions { display:flex; gap:8px; align-items:flex-end; }
        .btn-filter { padding:8px 16px; background:var(--gold-main); color:var(--brown-dark); border:none; border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.85rem; font-weight:600; cursor:pointer; transition:var(--transition); }
        .btn-filter:hover { background:var(--gold-light); }
        .btn-reset { padding:8px 14px; background:var(--cream); border:1px solid var(--cream-dark); color:var(--brown-light); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.85rem; cursor:pointer; text-decoration:none; transition:var(--transition); }
        .btn-danger-sm { padding:8px 14px; background:rgba(192,57,43,0.1); border:1px solid rgba(192,57,43,0.3); color:var(--red); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.85rem; cursor:pointer; transition:var(--transition); }
        .btn-danger-sm:hover { background:var(--red); color:#fff; }

        /* RESULTS INFO */
        .results-info { font-size:.8rem; color:var(--brown-light); margin-bottom:12px; }
        .results-info strong { color:var(--brown-dark); }

        /* TABLE */
        .table-panel { background:var(--white); border:1px solid var(--cream-dark); border-radius:var(--radius); overflow:hidden; }
        .table-wrapper { overflow-x:auto; }
        .table { width:100%; border-collapse:collapse; }
        .table th { background:var(--cream); padding:11px 16px; font-size:.68rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--brown-light); border-bottom:1px solid var(--cream-dark); text-align:left; white-space:nowrap; }
        .table td { padding:12px 16px; border-bottom:1px solid var(--cream-mid); font-size:.84rem; color:var(--text-body); vertical-align:middle; }
        .table tr:last-child td { border-bottom:none; }
        .table tr:hover { background:var(--cream); }

        /* ACTION BADGE */
        .action-badge { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:20px; font-size:.72rem; font-weight:600; white-space:nowrap; background:var(--cream-mid); border:1px solid var(--cream-dark); }

        /* TIMELINE DOT */
        .dot { width:8px; height:8px; border-radius:50%; display:inline-block; margin-right:4px; flex-shrink:0; }

        /* DELETE BTN */
        .btn-del { display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px; border-radius:50%; border:1px solid var(--cream-dark); background:var(--cream); color:var(--brown-light); cursor:pointer; font-size:.8rem; transition:var(--transition); }
        .btn-del:hover { background:var(--red); border-color:var(--red); color:#fff; }

        /* EMPTY */
        .empty-state { text-align:center; padding:60px 40px; color:var(--brown-light); }

        /* PAGINATION */
        .pagination { display:flex; align-items:center; justify-content:space-between; padding:16px 20px; border-top:1px solid var(--cream-mid); flex-wrap:wrap; gap:10px; }
        .pagination-info { font-size:.8rem; color:var(--brown-light); }
        .pagination-btns { display:flex; gap:4px; }
        .page-btn { display:inline-flex; align-items:center; justify-content:center; width:34px; height:34px; border-radius:var(--radius-sm); border:1px solid var(--cream-dark); background:var(--white); color:var(--brown-dark); text-decoration:none; font-size:.83rem; font-weight:500; transition:var(--transition); }
        .page-btn:hover { background:var(--gold-muted); border-color:var(--gold-dark); }
        .page-btn.active { background:var(--gold-main); border-color:var(--gold-main); color:var(--brown-dark); font-weight:700; }
        .page-btn.disabled { opacity:.4; pointer-events:none; }

        /* MODAL */
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:300; align-items:center; justify-content:center; padding:20px; }
        .modal-overlay.open { display:flex; }
        .modal { background:var(--white); border-radius:var(--radius); max-width:400px; width:100%; box-shadow:0 20px 60px rgba(0,0,0,0.2); animation:slideUp .3s ease; }
        @keyframes slideUp { from{opacity:0;transform:translateY(30px)} to{opacity:1;transform:translateY(0)} }
        .modal-header { padding:20px; border-bottom:1px solid var(--cream-dark); background:var(--cream); border-radius:var(--radius) var(--radius) 0 0; }
        .modal-header h2 { font-family:'Playfair Display',serif; font-size:1.1rem; color:var(--brown-dark); }
        .modal-body { padding:20px 24px; font-size:.88rem; color:var(--brown-light); line-height:1.6; }
        .modal-footer { padding:14px 24px; border-top:1px solid var(--cream-dark); display:flex; gap:8px; justify-content:flex-end; background:var(--cream); border-radius:0 0 var(--radius) var(--radius); }
        .btn-secondary { padding:9px 18px; background:var(--cream); border:1px solid var(--cream-dark); color:var(--brown-dark); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.875rem; cursor:pointer; }
        .btn-danger { padding:9px 18px; background:rgba(192,57,43,0.1); border:1px solid rgba(192,57,43,0.3); color:var(--red); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.875rem; cursor:pointer; transition:var(--transition); }
        .btn-danger:hover { background:var(--red); color:#fff; }
    </style>
</head>
<body>
<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Activity Log</h1>
                <p>Track all admin actions and system events</p>
            </div>
            <button class="btn-danger-sm" onclick="document.getElementById('clearModal').classList.add('open')">🗑️ Clear All Logs</button>
        </div>

        <div class="page-content">

            <?php if (isset($_SESSION['msg'])): ?>
            <div class="alert success">✓ <?= htmlspecialchars($_SESSION['msg']['text']) ?></div>
            <?php unset($_SESSION['msg']); endif; ?>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?= number_format($total_count) ?></div>
                    <div class="stat-label">Total Logs</div>
                </div>
                <div class="stat-card" style="border-color:#28a745">
                    <div class="stat-number" style="color:#155724"><?= $today_count ?></div>
                    <div class="stat-label">Today</div>
                </div>
                <div class="stat-card" style="border-color:var(--gold-dark)">
                    <div class="stat-number" style="color:var(--gold-dark)"><?= $week_count ?></div>
                    <div class="stat-label">This Week</div>
                </div>
                <div class="stat-card" style="border-color:#6c757d">
                    <div class="stat-number" style="color:#495057"><?= $admin_count ?></div>
                    <div class="stat-label">Active Admins</div>
                </div>
            </div>

            <!-- FILTERS -->
            <form method="GET" class="filters-bar">
                <div class="filter-group" style="flex:2;min-width:200px">
                    <label>🔍 Search</label>
                    <input type="text" name="search" placeholder="Search action or description…" value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="filter-group">
                    <label>Action Type</label>
                    <select name="action_filter">
                        <option value="">All Actions</option>
                        <?php foreach ($action_types as $at): ?>
                        <option value="<?= htmlspecialchars($at) ?>" <?= $filter_action === $at ? 'selected' : '' ?>>
                            <?= htmlspecialchars($at) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label>From Date</label>
                    <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>">
                </div>
                <div class="filter-group">
                    <label>To Date</label>
                    <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>">
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn-filter">Filter</button>
                    <a href="admin_activity_log.php" class="btn-reset">Reset</a>
                </div>
            </form>

            <!-- RESULTS INFO -->
            <div class="results-info">
                Showing <strong><?= number_format(min($offset + 1, $total)) ?>–<?= number_format(min($offset + $per_page, $total)) ?></strong>
                of <strong><?= number_format($total) ?></strong> log entries
                <?= ($search || $filter_action || $date_from || $date_to) ? ' (filtered)' : '' ?>
            </div>

            <!-- TABLE -->
            <div class="table-panel">
                <?php if (!empty($logs)): ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Admin</th>
                                <th>Action</th>
                                <th>Description</th>
                                <th>Date & Time</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log):
                                $color = actionColor($log['action']);
                                $icon  = actionIcon($log['action']);
                            ?>
                            <tr>
                                <td style="font-size:.75rem;color:#aaa;width:40px"><?= $log['id'] ?></td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:8px">
                                        <div style="width:28px;height:28px;border-radius:50%;background:var(--gold-muted);border:1px solid var(--gold-dark);display:flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:700;color:var(--gold-dark);flex-shrink:0">
                                            <?= strtoupper(substr($log['username'] ?? 'A', 0, 1)) ?>
                                        </div>
                                        <span style="font-size:.82rem;font-weight:500"><?= htmlspecialchars($log['username'] ?? 'Admin #' . $log['admin_id']) ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="action-badge">
                                        <span class="dot" style="background:<?= $color ?>"></span>
                                        <?= $icon ?> <?= htmlspecialchars($log['action']) ?>
                                    </span>
                                </td>
                                <td style="max-width:360px;color:var(--brown-light)"><?= htmlspecialchars($log['description'] ?? '—') ?></td>
                                <td style="white-space:nowrap;font-size:.78rem;color:#aaa">
                                    <div style="color:var(--brown-dark);font-weight:500"><?= date('M j, Y', strtotime($log['created_at'])) ?></div>
                                    <div><?= date('g:i A', strtotime($log['created_at'])) ?></div>
                                </td>
                                <td>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="action" value="delete_log">
                                        <input type="hidden" name="log_id" value="<?= $log['id'] ?>">
                                        <button type="submit" class="btn-del" title="Delete log" onclick="return confirm('Delete this log entry?')">🗑️</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINATION -->
                <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <div class="pagination-info">
                        Page <?= $page ?> of <?= $total_pages ?>
                    </div>
                    <div class="pagination-btns">
                        <a href="<?= buildQuery(['page' => 1]) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">«</a>
                        <a href="<?= buildQuery(['page' => $page - 1]) ?>" class="page-btn <?= $page <= 1 ? 'disabled' : '' ?>">‹</a>

                        <?php
                        $start = max(1, $page - 2);
                        $end   = min($total_pages, $page + 2);
                        for ($i = $start; $i <= $end; $i++):
                        ?>
                        <a href="<?= buildQuery(['page' => $i]) ?>" class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>

                        <a href="<?= buildQuery(['page' => $page + 1]) ?>" class="page-btn <?= $page >= $total_pages ? 'disabled' : '' ?>">›</a>
                        <a href="<?= buildQuery(['page' => $total_pages]) ?>" class="page-btn <?= $page >= $total_pages ? 'disabled' : '' ?>">»</a>
                    </div>
                </div>
                <?php endif; ?>

                <?php else: ?>
                <div class="empty-state">
                    <div style="font-size:3rem;opacity:.3;margin-bottom:12px">📋</div>
                    <p>No activity logs found<?= ($search || $filter_action || $date_from || $date_to) ? ' matching your filters' : '' ?>.</p>
                    <?php if ($search || $filter_action || $date_from || $date_to): ?>
                    <br><a href="admin_activity_log.php" class="btn-reset" style="display:inline-block;margin-top:4px">Clear filters</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<!-- CLEAR ALL MODAL -->
<div class="modal-overlay" id="clearModal" onclick="if(event.target===this)this.classList.remove('open')">
    <div class="modal">
        <div class="modal-header">
            <h2>⚠️ Clear All Logs</h2>
        </div>
        <div class="modal-body">
            This will permanently delete <strong>all <?= number_format($total_count) ?> log entries</strong>. This action cannot be undone.
        </div>
        <div class="modal-footer">
            <button class="btn-secondary" onclick="document.getElementById('clearModal').classList.remove('open')">Cancel</button>
            <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="clear_all">
                <button type="submit" class="btn-danger">Yes, Clear All</button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
});
</script>

</body>
</html>