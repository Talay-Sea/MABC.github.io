<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require_once '../includes/db.php';

// ── HANDLE ACTIONS ──
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    // Add new vaccine
    if ($_POST['action'] === 'add_vaccine') {
        $name   = trim($_POST['vaccine_name'] ?? '');
        $type   = $_POST['vaccine_type'] ?? '';
        $brand  = trim($_POST['brand'] ?? '');
        $qty    = (int)($_POST['stock_quantity'] ?? 0);
        $unit   = $_POST['unit'] ?? 'vial';
        $status = $_POST['status'] ?? 'Active';

        if ($name && $type) {
            $stmt = $conn->prepare("INSERT INTO vaccine_inventory (vaccine_name, vaccine_type, brand, stock_quantity, unit, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiss", $name, $type, $brand, $qty, $unit, $status);
            $stmt->execute();
            $stmt->close();
            $_SESSION['msg'] = ['type' => 'success', 'text' => "Vaccine \"$name\" added successfully."];
        }
        header("Location: admin_inventory.php"); exit;
    }

    // Update vaccine
    if ($_POST['action'] === 'update_vaccine') {
        $id     = (int)$_POST['vaccine_id'];
        $name   = trim($_POST['vaccine_name'] ?? '');
        $type   = $_POST['vaccine_type'] ?? '';
        $brand  = trim($_POST['brand'] ?? '');
        $qty    = (int)($_POST['stock_quantity'] ?? 0);
        $unit   = $_POST['unit'] ?? 'vial';
        $status = $_POST['status'] ?? 'Active';

        $stmt = $conn->prepare("UPDATE vaccine_inventory SET vaccine_name=?, vaccine_type=?, brand=?, stock_quantity=?, unit=?, status=? WHERE id=?");
        $stmt->bind_param("sssissi", $name, $type, $brand, $qty, $unit, $status, $id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['msg'] = ['type' => 'success', 'text' => "Vaccine updated successfully."];
        header("Location: admin_inventory.php"); exit;
    }

    // Adjust stock
    if ($_POST['action'] === 'adjust_stock') {
        $id     = (int)$_POST['vaccine_id'];
        $adjust = (int)$_POST['adjust_qty'];
        $type   = $_POST['adjust_type'] ?? 'add'; // add or deduct

        if ($type === 'add') {
            $conn->query("UPDATE vaccine_inventory SET stock_quantity = stock_quantity + $adjust WHERE id = $id");
        } else {
            $conn->query("UPDATE vaccine_inventory SET stock_quantity = GREATEST(0, stock_quantity - $adjust) WHERE id = $id");
        }

        // Auto-update status based on stock
        $conn->query("UPDATE vaccine_inventory SET status = CASE WHEN stock_quantity = 0 THEN 'Out of Stock' WHEN status = 'Out of Stock' THEN 'Active' ELSE status END WHERE id = $id AND status != 'Discontinued'");

        $_SESSION['msg'] = ['type' => 'success', 'text' => "Stock updated successfully."];
        header("Location: admin_inventory.php"); exit;
    }

    // Delete vaccine
    if ($_POST['action'] === 'delete_vaccine') {
        $id = (int)$_POST['vaccine_id'];
        $conn->query("DELETE FROM vaccine_inventory WHERE id = $id");
        $_SESSION['msg'] = ['type' => 'success', 'text' => "Vaccine deleted."];
        header("Location: admin_inventory.php"); exit;
    }
}

// ── FETCH DATA ──
$filter_type = $_GET['type'] ?? '';
$where = $filter_type ? "WHERE vaccine_type = '" . $conn->real_escape_string($filter_type) . "'" : '';

$vaccines = [];
$result = $conn->query("SELECT * FROM vaccine_inventory $where ORDER BY vaccine_type, vaccine_name");
if ($result) while ($row = $result->fetch_assoc()) $vaccines[] = $row;

// ── SUMMARY STATS ──
$stats = ['total' => 0, 'active' => 0, 'out_of_stock' => 0, 'discontinued' => 0];
$sr = $conn->query("SELECT status, COUNT(*) as cnt FROM vaccine_inventory GROUP BY status");
if ($sr) while ($row = $sr->fetch_assoc()) {
    $stats['total'] += $row['cnt'];
    if ($row['status'] === 'Active')       $stats['active']       = $row['cnt'];
    if ($row['status'] === 'Out of Stock') $stats['out_of_stock'] = $row['cnt'];
    if ($row['status'] === 'Discontinued') $stats['discontinued'] = $row['cnt'];
}

function statusStyle($s) {
    return match($s) {
        'Active'       => 'background:#d4edda;color:#155724;border:1px solid #28a745',
        'Out of Stock' => 'background:#fff3cd;color:#856404;border:1px solid #ffc107',
        'Discontinued' => 'background:#f8d7da;color:#721c24;border:1px solid #dc3545',
        default        => 'background:#eee;color:#333',
    };
}
function typeIcon($t) {
    return match($t) {
        'Anti-Rabies'  => '',
        'Anti-Tetanus' => '',
        'RIG'          => '',
        default        => '',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vaccine Inventory — Milaflor Admin</title>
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

        /* TABLE */
        .table-panel { background:var(--white); border:1px solid var(--cream-dark); border-radius:var(--radius); overflow:hidden; }
        .table-wrapper { overflow-x:auto; }
        .table { width:100%; border-collapse:collapse; }
        .table th { background:var(--cream); padding:12px 16px; font-size:.7rem; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:var(--brown-light); border-bottom:1px solid var(--cream-dark); text-align:left; white-space:nowrap; }
        .table td { padding:13px 16px; border-bottom:1px solid var(--cream-mid); font-size:.85rem; color:var(--text-body); vertical-align:middle; }
        .table tr:last-child td { border-bottom:none; }
        .table tr:hover { background:var(--cream); }
        .status-badge { display:inline-block; padding:4px 10px; border-radius:20px; font-size:.73rem; font-weight:600; white-space:nowrap; }
        .stock-low { color:#856404; font-weight:700; }
        .stock-ok  { color:#155724; font-weight:700; }
        .stock-zero { color:#721c24; font-weight:700; }
        .action-group { display:flex; gap:6px; }
        .btn-action { display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:50%; border:1px solid var(--cream-dark); background:var(--cream); color:var(--brown-dark); cursor:pointer; font-size:.85rem; transition:var(--transition); }
        .btn-action:hover { background:var(--gold-main); border-color:var(--gold-main); }
        .btn-action.danger:hover { background:var(--red); border-color:var(--red); color:#fff; }

        /* EMPTY */
        .empty-state { text-align:center; padding:60px 40px; color:var(--brown-light); }

        /* MODAL */
        .modal-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); z-index:300; align-items:center; justify-content:center; padding:20px; }
        .modal-overlay.open { display:flex; }
        .modal { background:var(--white); border-radius:var(--radius); max-width:480px; width:100%; max-height:90vh; overflow-y:auto; box-shadow:0 20px 60px rgba(0,0,0,0.2); animation:slideUp .3s ease; }
        @keyframes slideUp { from{opacity:0;transform:translateY(30px)} to{opacity:1;transform:translateY(0)} }
        .modal-header { padding:20px; border-bottom:1px solid var(--cream-dark); display:flex; align-items:center; justify-content:space-between; background:var(--cream); }
        .modal-header h2 { font-family:'Playfair Display',serif; font-size:1.2rem; font-weight:700; color:var(--brown-dark); }
        .modal-close { background:none; border:none; font-size:1.4rem; cursor:pointer; color:var(--brown-light); }
        .modal-body { padding:24px; }
        .modal-footer { padding:16px 24px; border-top:1px solid var(--cream-dark); display:flex; gap:8px; justify-content:flex-end; background:var(--cream); }
        .form-group { margin-bottom:16px; }
        .form-group label { display:block; font-size:.75rem; font-weight:700; letter-spacing:.05em; text-transform:uppercase; color:var(--brown-light); margin-bottom:6px; }
        .form-group input, .form-group select { width:100%; padding:10px 12px; border:1px solid var(--cream-dark); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.9rem; color:var(--text-body); }
        .form-group input:focus, .form-group select:focus { outline:none; border-color:var(--gold-main); box-shadow:0 0 0 3px var(--gold-muted); }
        .form-row { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
        .btn-secondary { padding:9px 18px; background:var(--cream); border:1px solid var(--cream-dark); color:var(--brown-dark); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.875rem; cursor:pointer; transition:var(--transition); }
        .btn-danger { padding:9px 18px; background:rgba(192,57,43,0.1); border:1px solid rgba(192,57,43,0.3); color:var(--red); border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-size:.875rem; cursor:pointer; transition:var(--transition); }
        .btn-danger:hover { background:var(--red); color:#fff; }
        .stock-adjust-btns { display:flex; gap:8px; }
        .btn-add    { flex:1; padding:10px; background:#d4edda; border:1px solid #28a745; color:#155724; border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-weight:600; cursor:pointer; }
        .btn-deduct { flex:1; padding:10px; background:#f8d7da; border:1px solid #dc3545; color:#721c24; border-radius:var(--radius-sm); font-family:'DM Sans',sans-serif; font-weight:600; cursor:pointer; }
    </style>
</head>
<body>
<div class="layout">

    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Vaccine Inventory</h1>
                <p>Track and manage vaccine stock levels</p>
            </div>
            <button class="btn-primary" onclick="openModal('addModal')"> Add Vaccine</button>
        </div>

        <div class="page-content">

            <?php if (isset($_SESSION['msg'])): ?>
            <div class="alert success">✓ <?= htmlspecialchars($_SESSION['msg']['text']) ?></div>
            <?php unset($_SESSION['msg']); endif; ?>

            <!-- STATS -->
            <div class="stats-grid">
                <div class="stat-card">

                    <div class="stat-number"><?= $stats['total'] ?></div>
                    <div class="stat-label">Total Vaccines</div>
                </div>
                <div class="stat-card" style="border-color:#28a745">

                    <div class="stat-number" style="color:#155724"><?= $stats['active'] ?></div>
                    <div class="stat-label">Active</div>
                </div>
                <div class="stat-card" style="border-color:#ffc107">

                    <div class="stat-number" style="color:#856404"><?= $stats['out_of_stock'] ?></div>
                    <div class="stat-label">Out of Stock</div>
                </div>
                <div class="stat-card" style="border-color:#dc3545">

                    <div class="stat-number" style="color:#721c24"><?= $stats['discontinued'] ?></div>
                    <div class="stat-label">Discontinued</div>
                </div>
            </div>

            <!-- FILTER TABS -->
            <div class="toolbar">
                <div class="filter-tabs">
                    <a href="admin_inventory.php" class="filter-tab <?= !$filter_type ? 'active' : '' ?>">All</a>
                    <a href="?type=Anti-Rabies"  class="filter-tab <?= $filter_type==='Anti-Rabies'  ? 'active' : '' ?>"> Anti-Rabies</a>
                    <a href="?type=Anti-Tetanus" class="filter-tab <?= $filter_type==='Anti-Tetanus' ? 'active' : '' ?>"> Anti-Tetanus</a>
                    <a href="?type=RIG"          class="filter-tab <?= $filter_type==='RIG'          ? 'active' : '' ?>"> RIG</a>
                </div>
            </div>

            <!-- TABLE -->
            <div class="table-panel">
                <?php if (!empty($vaccines)): ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Vaccine</th>
                                <th>Type</th>
                                <th>Brand</th>
                                <th>Stock</th>
                                <th>Unit</th>
                                <th>Status</th>
                                <th>Last Updated</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($vaccines as $v):
                                $stock_class = $v['stock_quantity'] == 0 ? 'stock-zero' : ($v['stock_quantity'] <= 5 ? 'stock-low' : 'stock-ok');
                            ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($v['vaccine_name']) ?></strong></td>
                                <td><?= typeIcon($v['vaccine_type']) ?> <?= htmlspecialchars($v['vaccine_type']) ?></td>
                                <td><?= htmlspecialchars($v['brand'] ?: '—') ?></td>
                                <td><span class="<?= $stock_class ?>"><?= $v['stock_quantity'] ?></span></td>
                                <td><?= htmlspecialchars($v['unit']) ?></td>
                                <td><span class="status-badge" style="<?= statusStyle($v['status']) ?>"><?= $v['status'] ?></span></td>
                                <td style="font-size:.78rem;color:var(--brown-light)"><?= date('M j, Y', strtotime($v['last_updated'])) ?></td>
                                <td>
                                    <div class="action-group">
                                        <button class="btn-action" title="Adjust Stock" onclick='openStock(<?= json_encode($v) ?>)'>📦</button>
                                        <button class="btn-action" title="Edit" onclick='openEdit(<?= json_encode($v) ?>)'>✏️</button>
                                        <button class="btn-action danger" title="Delete" onclick="deleteVaccine(<?= $v['id'] ?>, '<?= addslashes($v['vaccine_name']) ?>')">🗑️</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <div style="font-size:3rem;opacity:.3;margin-bottom:12px">💉</div>
                    <p>No vaccines found. Add your first vaccine.</p>
                    <br>
                    <button class="btn-primary" onclick="openModal('addModal')">➕ Add Vaccine</button>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<!-- ADD MODAL -->
<div class="modal-overlay" id="addModal" onclick="if(event.target===this)closeModal('addModal')">
    <div class="modal">
        <div class="modal-header">
            <h2>➕ Add Vaccine</h2>
            <button class="modal-close" onclick="closeModal('addModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_vaccine">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Vaccine Name *</label>
                        <input type="text" name="vaccine_name" placeholder="e.g. PCEC" required>
                    </div>
                    <div class="form-group">
                        <label>Brand</label>
                        <input type="text" name="brand" placeholder="e.g. Chirorab">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Vaccine Type *</label>
                        <select name="vaccine_type" required>
                            <option value="">Select...</option>
                            <option value="Anti-Rabies">Anti-Rabies</option>
                            <option value="Anti-Tetanus">Anti-Tetanus</option>
                            <option value="RIG">RIG</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Unit *</label>
                        <select name="unit">
                            <option value="vial">Vial</option>
                            <option value="ampule">Ampule</option>
                            <option value="bottle">Bottle</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Initial Stock</label>
                        <input type="number" name="stock_quantity" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="Active">Active</option>
                            <option value="Out of Stock">Out of Stock</option>
                            <option value="Discontinued">Discontinued</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Vaccine</button>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal-overlay" id="editModal" onclick="if(event.target===this)closeModal('editModal')">
    <div class="modal">
        <div class="modal-header">
            <h2>✏️ Edit Vaccine</h2>
            <button class="modal-close" onclick="closeModal('editModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="update_vaccine">
            <input type="hidden" name="vaccine_id" id="edit-id">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Vaccine Name *</label>
                        <input type="text" name="vaccine_name" id="edit-name" required>
                    </div>
                    <div class="form-group">
                        <label>Brand</label>
                        <input type="text" name="brand" id="edit-brand">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Vaccine Type *</label>
                        <select name="vaccine_type" id="edit-type">
                            <option value="Anti-Rabies">Anti-Rabies</option>
                            <option value="Anti-Tetanus">Anti-Tetanus</option>
                            <option value="RIG">RIG</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Unit</label>
                        <select name="unit" id="edit-unit">
                            <option value="vial">Vial</option>
                            <option value="ampule">Ampule</option>
                            <option value="bottle">Bottle</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock_quantity" id="edit-stock" min="0">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="edit-status">
                            <option value="Active">Active</option>
                            <option value="Out of Stock">Out of Stock</option>
                            <option value="Discontinued">Discontinued</option>
                        </select>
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

<!-- STOCK ADJUST MODAL -->
<div class="modal-overlay" id="stockModal" onclick="if(event.target===this)closeModal('stockModal')">
    <div class="modal">
        <div class="modal-header">
            <h2 id="stock-title">📦 Adjust Stock</h2>
            <button class="modal-close" onclick="closeModal('stockModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="adjust_stock">
            <input type="hidden" name="vaccine_id" id="stock-id">
            <input type="hidden" name="adjust_type" id="stock-type" value="add">
            <div class="modal-body">
                <p style="font-size:.85rem;color:var(--brown-light);margin-bottom:16px">
                    Current stock: <strong id="stock-current" style="color:var(--brown-dark)">0</strong>
                </p>
                <div class="form-group">
                    <label>Quantity to Add / Deduct</label>
                    <input type="number" name="adjust_qty" id="stock-qty" min="1" value="1" required>
                </div>
                <div class="stock-adjust-btns">
                    <button type="submit" class="btn-add" onclick="document.getElementById('stock-type').value='add'">➕ Add Stock</button>
                    <button type="submit" class="btn-deduct" onclick="document.getElementById('stock-type').value='deduct'">➖ Deduct Stock</button>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('stockModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- DELETE FORM -->
<form method="POST" id="deleteForm" style="display:none">
    <input type="hidden" name="action" value="delete_vaccine">
    <input type="hidden" name="vaccine_id" id="delete-id">
</form>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

function openEdit(v) {
    document.getElementById('edit-id').value    = v.id;
    document.getElementById('edit-name').value  = v.vaccine_name;
    document.getElementById('edit-brand').value = v.brand || '';
    document.getElementById('edit-type').value  = v.vaccine_type;
    document.getElementById('edit-unit').value  = v.unit;
    document.getElementById('edit-stock').value = v.stock_quantity;
    document.getElementById('edit-status').value = v.status;
    openModal('editModal');
}

function openStock(v) {
    document.getElementById('stock-id').value      = v.id;
    document.getElementById('stock-current').textContent = v.stock_quantity + ' ' + v.unit + '(s)';
    document.getElementById('stock-title').textContent   = '📦 Adjust Stock — ' + v.vaccine_name;
    document.getElementById('stock-qty').value     = 1;
    openModal('stockModal');
}

function deleteVaccine(id, name) {
    if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;
    document.getElementById('delete-id').value = id;
    document.getElementById('deleteForm').submit();
}

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
});
</script>

</body>
</html>