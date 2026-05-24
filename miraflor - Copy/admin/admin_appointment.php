<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require_once '../includes/db.php';

// ── ENSURE appointments table has all needed columns ──
$conn->query("
    CREATE TABLE IF NOT EXISTS appointments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        reference_number VARCHAR(20) UNIQUE,
        patient_id INT,
        patient_name VARCHAR(150),
        contact_number VARCHAR(20),
        appointment_date DATE NOT NULL,
        appointment_time TIME NOT NULL,
        reason VARCHAR(200),
        status ENUM('Pending','Confirmed','Completed','Cancelled','No Show') DEFAULT 'Pending',
        notes TEXT,
        admin_notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE SET NULL
    )
");

// Add missing columns if they don't exist yet
$conn->query("ALTER TABLE appointments ADD COLUMN IF NOT EXISTS reference_number VARCHAR(20) UNIQUE AFTER id");
$conn->query("ALTER TABLE appointments ADD COLUMN IF NOT EXISTS patient_name VARCHAR(150) AFTER patient_id");
$conn->query("ALTER TABLE appointments ADD COLUMN IF NOT EXISTS contact_number VARCHAR(20) AFTER patient_name");
$conn->query("ALTER TABLE appointments ADD COLUMN IF NOT EXISTS admin_notes TEXT AFTER notes");
$conn->query("ALTER TABLE appointments ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");

// ── FUNCTION TO GENERATE UNIQUE REFERENCE NUMBER ──
function generateUniqueRefNumber($conn) {
    while (true) {
        $randomNum = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $refNum = 'MABC-' . $randomNum;
        $result = $conn->query("SELECT id FROM appointments WHERE reference_number = '$refNum' LIMIT 1");
        if ($result && $result->num_rows === 0) {
            return $refNum;
        }
    }
}

// ── HANDLE ACTIONS ──
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {

    // Update appointment status
    if ($_POST['action'] === 'update_status') {
        $appt_id    = (int)$_POST['appt_id'];
        $new_status = $_POST['status'] ?? '';
        $admin_note = trim($_POST['admin_notes'] ?? '');

        $allowed = ['Pending','Confirmed','Completed','Cancelled','No Show'];
        if (in_array($new_status, $allowed)) {
            $stmt = $conn->prepare("UPDATE appointments SET status = ?, admin_notes = ? WHERE id = ?");
            $stmt->bind_param('ssi', $new_status, $admin_note, $appt_id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['message'] = ['type' => 'success', 'text' => "Appointment updated to $new_status."];
        }
        $query = !empty($_GET) ? '?' . http_build_query($_GET) : '';
header("Location: admin_appointment.php" . $query);
exit;
    }

    // Add manual appointment
    if ($_POST['action'] === 'add_appointment') {
        $patient_name = trim($_POST['patient_name'] ?? '');
        $contact      = trim($_POST['contact_number'] ?? '');
        $appt_date    = $_POST['appointment_date'] ?? '';
        $appt_time    = $_POST['appointment_time'] ?? '';
        $reason       = trim($_POST['reason'] ?? '');
        $notes        = trim($_POST['notes'] ?? '');
        $patient_id   = (int)($_POST['patient_id'] ?? 0);
        $ref_number   = generateUniqueRefNumber($conn);

        if ($patient_name && $appt_date && $appt_time) {
    $stmt = $conn->prepare("INSERT INTO appointments (reference_number, patient_id, patient_name, contact_number, appointment_date, appointment_time, reason, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Confirmed')");
    // patient_id must be NULL (not 0) and bound as integer type
    $pid = ($patient_id > 0) ? $patient_id : NULL;
    $stmt->bind_param('sissssss', $ref_number, $pid, $patient_name, $contact, $appt_date, $appt_time, $reason, $notes);
    $stmt->execute();
    $stmt->close();
            $_SESSION['message'] = ['type' => 'success', 'text' => "Appointment added successfully! Ref: $ref_number"];
        }
        header("Location: admin_appointment.php");
        exit;
    }

    // Delete appointment
    if ($_POST['action'] === 'delete_appointment') {
        $appt_id = (int)$_POST['appt_id'];
        $conn->query("DELETE FROM appointments WHERE id = $appt_id");
        $_SESSION['message'] = ['type' => 'success', 'text' => "Appointment deleted."];
        header("Location: admin_appointment.php");
        exit;
    }
}

// ── FILTERS ──
$filter_status = $_GET['status'] ?? '';
$filter_date   = $_GET['date']   ?? '';
$search        = $_GET['search'] ?? '';
$view_mode     = $_GET['view']   ?? 'list'; // list | calendar

$where = "WHERE 1";
if ($filter_status) {
    $fs = $conn->real_escape_string($filter_status);
    $where .= " AND a.status = '$fs'";
}
if ($filter_date) {
    $fd = $conn->real_escape_string($filter_date);
    $where .= " AND a.appointment_date = '$fd'";
}
if ($search) {
    $s = $conn->real_escape_string($search);
    $where .= " AND (a.patient_name LIKE '%$s%' OR a.contact_number LIKE '%$s%' OR a.reason LIKE '%$s%' OR a.reference_number LIKE '%$s%' OR a.id = '$s')";
}

$appointments = [];
$result = $conn->query("
    SELECT a.*, p.full_name as linked_name, p.contact_number as linked_contact
    FROM appointments a
    LEFT JOIN patients p ON a.patient_id = p.id
    $where
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Use linked patient name if available, else stored name
        $row['display_name']    = !empty($row['linked_name'])    ? $row['linked_name']    : (!empty($row['patient_name']) ? $row['patient_name'] : 'Unknown');
$row['display_contact'] = !empty($row['linked_contact']) ? $row['linked_contact'] : (!empty($row['contact_number']) ? $row['contact_number'] : '—');
        $appointments[] = $row;
    }
}

// ── STATS ──
$stats = ['Pending' => 0, 'Confirmed' => 0, 'Completed' => 0, 'Cancelled' => 0, 'No Show' => 0, 'Today' => 0];
$today = date('Y-m-d');
$stat_result = $conn->query("SELECT status, appointment_date, COUNT(*) as cnt FROM appointments GROUP BY status, appointment_date");
if ($stat_result) {
    while ($row = $stat_result->fetch_assoc()) {
        $stats[$row['status']] = ($stats[$row['status']] ?? 0) + $row['cnt'];
        if ($row['appointment_date'] === $today) $stats['Today'] += $row['cnt'];
    }
}

// ── PATIENTS LIST for autocomplete ──
$patients_list = [];
$pr = $conn->query("SELECT id, full_name, contact_number FROM patients ORDER BY full_name");
if ($pr) while ($row = $pr->fetch_assoc()) $patients_list[] = $row;

// ── STATUS HELPERS ──
function statusStyle($s) {
    return match($s) {
        'Pending'   => 'background:#fff3cd;color:#856404;border:1px solid #ffc107',
        'Confirmed' => 'background:#d1ecf1;color:#0c5460;border:1px solid #17a2b8',
        'Completed' => 'background:#d4edda;color:#155724;border:1px solid #28a745',
        'Cancelled' => 'background:#f8d7da;color:#721c24;border:1px solid #dc3545',
        'No Show'   => 'background:#e2e3e5;color:#383d41;border:1px solid #6c757d',
        default     => 'background:#eee;color:#333',
    };
}
function statusIcon($s) {
    return match($s) {
        'Pending'   => '⏳',
        'Confirmed' => '✅',
        'Completed' => '✅',
        'Cancelled' => '❌',
        'No Show'   => '👻',
        default     => '•',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments — Milaflor Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --brown-dark:  #2A1500;
            --brown-main:  #3D1F00;
            --brown-mid:   #5C3000;
            --brown-light: #7A4510;
            --gold-main:   #F5C518;
            --gold-light:  #FFD84D;
            --gold-dark:   #C9961A;
            --gold-muted:  rgba(245,197,24,0.12);
            --cream:       #FDF6E3;
            --cream-mid:   #F5EDD5;
            --cream-dark:  #E8D9B0;
            --text-body:   #3D2800;
            --text-light:  #F5EDD5;
            --text-muted:  rgba(245,237,213,0.65);
            --white:       #FFFFFF;
            --green:       #1A6B3C;
            --red:         #C0392B;
            --shadow-gold: 0 4px 24px rgba(245,197,24,0.18);
            --radius:      12px;
            --radius-sm:   8px;
            --sidebar-w:   260px;
            --topbar-h:    68px;
            --transition:  0.3s cubic-bezier(0.4,0,0.2,1);
        }

        html, body { height: 100%; font-family: 'DM Sans', sans-serif; background: var(--cream); color: var(--text-body); }
        .layout { display: flex; min-height: 100vh; }

        /* SIDEBAR */
        .sidebar { width: var(--sidebar-w); min-width: var(--sidebar-w); background: var(--brown-dark); border-right: 2px solid var(--gold-dark); display: flex; flex-direction: column; position: fixed; top: 0; left: 0; bottom: 0; z-index: 200; }
        .sidebar-brand { display: flex; align-items: center; gap: 12px; padding: 22px 20px; border-bottom: 1px solid rgba(245,197,24,0.15); }
        .sidebar-logo { width: 42px; height: 42px; border-radius: 50%; background: var(--gold-main); border: 2px solid var(--gold-dark); display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0; }
        .sidebar-logo img { width: 100%; height: 100%; object-fit: contain; padding: 4px; }
        .sidebar-logo-fallback { font-family: 'Playfair Display', serif; font-weight: 900; font-size: 1.1rem; color: var(--brown-dark); }
        .sidebar-title .t1 { display: block; font-family: 'Playfair Display', serif; font-weight: 900; font-size: .85rem; color: var(--gold-main); letter-spacing: .1em; }
        .sidebar-title .t2 { font-size: .65rem; color: var(--text-muted); letter-spacing: .05em; }
        .sidebar-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }
        .nav-section-label { font-size: .62rem; font-weight: 600; letter-spacing: .15em; text-transform: uppercase; color: rgba(245,197,24,0.4); padding: 16px 10px 8px; }
        .nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: var(--radius-sm); color: var(--text-muted); text-decoration: none; font-size: .875rem; font-weight: 500; transition: var(--transition); margin-bottom: 2px; }
        .nav-item:hover { background: var(--gold-muted); color: var(--gold-main); }
        .nav-item.active { background: var(--gold-main); color: var(--brown-dark); font-weight: 600; }
        .nav-icon { font-size: 1.05rem; width: 20px; text-align: center; }
        .sidebar-footer { padding: 16px 12px; border-top: 1px solid rgba(245,197,24,0.15); }
        .admin-info { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: var(--radius-sm); background: rgba(245,197,24,0.07); margin-bottom: 8px; }
        .admin-avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--gold-main); display: flex; align-items: center; justify-content: center; font-family: 'Playfair Display', serif; font-weight: 700; font-size: .9rem; color: var(--brown-dark); }
        .admin-meta .m1 { display: block; font-size: .8rem; font-weight: 600; color: var(--text-light); }
        .admin-meta .m2 { font-size: .7rem; color: var(--text-muted); }
        .btn-logout { display: flex; align-items: center; gap: 8px; width: 100%; padding: 9px 14px; background: rgba(192,57,43,0.15); border: 1px solid rgba(192,57,43,0.3); border-radius: var(--radius-sm); color: #e07060; font-family: 'DM Sans', sans-serif; font-size: .83rem; font-weight: 500; cursor: pointer; text-decoration: none; transition: var(--transition); }
        .btn-logout:hover { background: rgba(192,57,43,0.3); color: #ff9080; }

        /* MAIN */
        .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .topbar { height: var(--topbar-h); background: var(--white); border-bottom: 2px solid var(--cream-dark); display: flex; align-items: center; justify-content: space-between; padding: 0 32px; position: sticky; top: 0; z-index: 100; box-shadow: 0 2px 12px rgba(42,21,0,0.06); }
        .topbar-left h1 { font-family: 'Playfair Display', serif; font-size: 1.35rem; font-weight: 700; color: var(--brown-dark); }
        .topbar-left p { font-size: .75rem; color: var(--brown-light); margin-top: 1px; }
        .page-content { padding: 28px 32px; flex: 1; }

        /* ALERT */
        .alert { padding: 14px 18px; border-radius: var(--radius); margin-bottom: 20px; display: flex; align-items: center; gap: 12px; font-size: .9rem; }
        .alert.success { background: rgba(26,107,60,0.1); border: 1px solid rgba(26,107,60,0.3); color: var(--green); }

        /* STATS */
        .stats-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 14px; margin-bottom: 24px; }
        .stat-card { background: var(--white); border: 1px solid var(--cream-dark); border-radius: var(--radius); padding: 16px; text-align: center; cursor: pointer; transition: var(--transition); text-decoration: none; }
        .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 16px rgba(42,21,0,0.1); }
        .stat-card.active-filter { border-color: var(--gold-main); background: var(--gold-muted); }
        .stat-number { font-family: 'Playfair Display', serif; font-size: 1.8rem; font-weight: 700; color: var(--brown-dark); line-height: 1; }
        .stat-label { font-size: .7rem; font-weight: 600; color: var(--brown-light); text-transform: uppercase; letter-spacing: .05em; margin-top: 4px; }
        .stat-icon { font-size: 1.2rem; margin-bottom: 6px; }

        /* TOOLBAR */
        .toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; }
        .toolbar-left { display: flex; align-items: center; gap: 10px; flex: 1; flex-wrap: wrap; }
        .search-box { display: flex; align-items: center; gap: 8px; background: var(--white); border: 1px solid var(--cream-dark); border-radius: var(--radius-sm); padding: 8px 14px; min-width: 240px; }
        .search-box input { flex: 1; border: none; background: none; font-family: 'DM Sans', sans-serif; font-size: .9rem; color: var(--text-body); outline: none; }
        .filter-select { padding: 9px 12px; border: 1px solid var(--cream-dark); border-radius: var(--radius-sm); font-family: 'DM Sans', sans-serif; font-size: .85rem; color: var(--text-body); background: var(--white); cursor: pointer; }
        .btn-primary { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: var(--gold-main); color: var(--brown-dark); border: none; border-radius: var(--radius-sm); font-family: 'DM Sans', sans-serif; font-size: .875rem; font-weight: 600; cursor: pointer; transition: var(--transition); text-decoration: none; white-space: nowrap; }
        .btn-primary:hover { background: var(--gold-light); transform: translateY(-2px); box-shadow: var(--shadow-gold); }

        /* TABLE */
        .table-panel { background: var(--white); border: 1px solid var(--cream-dark); border-radius: var(--radius); overflow: hidden; box-shadow: 0 2px 8px rgba(42,21,0,0.04); }
        .table-wrapper { overflow-x: auto; }
        .table { width: 100%; border-collapse: collapse; }
        .table th { background: var(--cream); padding: 12px 16px; font-size: .7rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--brown-light); border-bottom: 1px solid var(--cream-dark); text-align: left; white-space: nowrap; }
        .table td { padding: 13px 16px; border-bottom: 1px solid var(--cream-mid); font-size: .85rem; color: var(--text-body); vertical-align: middle; }
        .table tr:last-child td { border-bottom: none; }
        .table tr:hover { background: var(--cream); }

        .ref-id { font-family: 'Courier New', monospace; font-size: .8rem; color: var(--brown-dark); font-weight: 700; background: var(--gold-muted); padding: 3px 8px; border-radius: 4px; display: inline-block; }
        .patient-name { font-weight: 600; color: var(--brown-dark); }
        .appt-datetime { font-size: .8rem; }
        .appt-date { font-weight: 600; color: var(--brown-dark); }
        .appt-time { color: var(--brown-light); }

        .status-badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: .73rem; font-weight: 600; white-space: nowrap; }

        /* TODAY highlight */
        .today-row { background: rgba(245,197,24,0.06) !important; }
        .today-tag { display: inline-block; background: var(--gold-main); color: var(--brown-dark); font-size: .65rem; font-weight: 700; padding: 2px 7px; border-radius: 10px; margin-left: 6px; vertical-align: middle; }

        /* ACTION BUTTONS */
        .action-group { display: flex; gap: 6px; }
        .btn-action { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 50%; border: 1px solid var(--cream-dark); background: var(--cream); color: var(--brown-dark); cursor: pointer; font-size: .85rem; transition: var(--transition); text-decoration: none; }
        .btn-action:hover { background: var(--gold-main); border-color: var(--gold-main); }
        .btn-action.danger:hover { background: var(--red); border-color: var(--red); color: #fff; }

        /* EMPTY */
        .empty-state { text-align: center; padding: 60px 40px; color: var(--brown-light); }
        .empty-state-icon { font-size: 3.5rem; margin-bottom: 16px; opacity: 0.3; }

        /* MODAL */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.45); z-index: 300; align-items: center; justify-content: center; padding: 20px; }
        .modal-overlay.open { display: flex; }
        .modal { background: var(--white); border-radius: var(--radius); max-width: 520px; width: 100%; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.2); animation: slideUp .3s ease; }
        @keyframes slideUp { from { opacity:0; transform:translateY(30px); } to { opacity:1; transform:translateY(0); } }
        .modal-header { padding: 20px; border-bottom: 1px solid var(--cream-dark); display: flex; align-items: center; justify-content: space-between; background: var(--cream); }
        .modal-header h2 { font-family: 'Playfair Display', serif; font-size: 1.2rem; font-weight: 700; color: var(--brown-dark); }
        .modal-close { background: none; border: none; font-size: 1.4rem; cursor: pointer; color: var(--brown-light); }
        .modal-close:hover { color: var(--brown-dark); }
        .modal-body { padding: 24px; }
        .modal-footer { padding: 16px 24px; border-top: 1px solid var(--cream-dark); display: flex; gap: 8px; justify-content: flex-end; background: var(--cream); }

        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: .75rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--brown-light); margin-bottom: 6px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid var(--cream-dark); border-radius: var(--radius-sm); font-family: 'DM Sans', sans-serif; font-size: .9rem; color: var(--text-body); transition: border-color .2s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: var(--gold-main); box-shadow: 0 0 0 3px var(--gold-muted); }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }

        .btn-secondary { padding: 9px 18px; background: var(--cream); border: 1px solid var(--cream-dark); color: var(--brown-dark); border-radius: var(--radius-sm); font-family: 'DM Sans', sans-serif; font-size: .875rem; font-weight: 500; cursor: pointer; transition: var(--transition); }
        .btn-secondary:hover { background: var(--cream-dark); }
        .btn-danger { padding: 9px 18px; background: rgba(192,57,43,0.1); border: 1px solid rgba(192,57,43,0.3); color: var(--red); border-radius: var(--radius-sm); font-family: 'DM Sans', sans-serif; font-size: .875rem; font-weight: 500; cursor: pointer; transition: var(--transition); }
        .btn-danger:hover { background: var(--red); color: #fff; }

        /* DETAIL PANEL in modal */
        .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 18px; }
        .detail-item { background: var(--cream); padding: 10px 12px; border-radius: var(--radius-sm); }
        .detail-label { font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--brown-light); margin-bottom: 3px; }
        .detail-value { font-size: .88rem; font-weight: 600; color: var(--brown-dark); }

        /* TABS */
        .view-tabs { display: flex; gap: 4px; background: var(--cream-mid); border-radius: var(--radius-sm); padding: 4px; }
        .view-tab { padding: 7px 14px; border-radius: 6px; font-size: .82rem; font-weight: 500; cursor: pointer; text-decoration: none; color: var(--brown-light); transition: var(--transition); border: none; background: none; font-family: 'DM Sans', sans-serif; }
        .view-tab.active { background: var(--white); color: var(--brown-dark); font-weight: 600; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }

        /* UPCOMING BADGE */
        .upcoming-soon { background: rgba(245,197,24,0.15); border: 1px solid var(--gold-dark); border-radius: var(--radius-sm); padding: 10px 16px; margin-bottom: 20px; font-size: .85rem; color: var(--brown-dark); display: flex; align-items: center; gap: 8px; }

        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main { margin-left: 0; }
            .page-content { padding: 20px 16px; }
            .stats-grid { grid-template-columns: repeat(3, 1fr); }
            .toolbar { flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body>
<div class="layout">

    <!-- SIDEBAR -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- MAIN -->
    <div class="main">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Appointments</h1>
                <p>Manage bookings, approvals, and schedules</p>
            </div>
            <div style="display:flex;gap:10px;align-items:center;">
                <div class="view-tabs">
                    <a href="?view=list<?= $filter_status ? '&status='.$filter_status : '' ?>" class="view-tab <?= $view_mode === 'list' ? 'active' : '' ?>">📋 List</a>
                    <a href="?view=today" class="view-tab <?= $view_mode === 'today' ? 'active' : '' ?>">📅 Today</a>
                </div>
                <button class="btn-primary" onclick="openModal('addModal')">➕ Add Appointment</button>
            </div>
        </div>

        <div class="page-content">

            <?php if (isset($_SESSION['message'])): ?>
            <div class="alert success">✓ <?= htmlspecialchars($_SESSION['message']['text']) ?></div>
            <?php unset($_SESSION['message']); endif; ?>

            <!-- STATS -->
            <div class="stats-grid">
                <a href="?status=" class="stat-card <?= !$filter_status ? 'active-filter' : '' ?>">
                    <div class="stat-number"><?= array_sum(array_filter($stats, fn($k) => !in_array($k,['Today']), ARRAY_FILTER_USE_KEY)) ?></div>
                    <div class="stat-label">Total</div>
                </a>
                <a href="?status=Pending" class="stat-card <?= $filter_status === 'Pending' ? 'active-filter' : '' ?>">
                    <div class="stat-number"><?= $stats['Pending'] ?></div>
                    <div class="stat-label">Pending</div>
                </a>
                <a href="?status=Confirmed" class="stat-card <?= $filter_status === 'Confirmed' ? 'active-filter' : '' ?>">
                    <div class="stat-number"><?= $stats['Confirmed'] ?></div>
                    <div class="stat-label">Confirmed</div>
                </a>
                <a href="?status=Completed" class="stat-card <?= $filter_status === 'Completed' ? 'active-filter' : '' ?>">
                    <div class="stat-number"><?= $stats['Completed'] ?></div>
                    <div class="stat-label">Completed</div>
                </a>
                <a href="?status=Cancelled" class="stat-card <?= $filter_status === 'Cancelled' ? 'active-filter' : '' ?>">
                    <div class="stat-number"><?= $stats['Cancelled'] ?></div>
                    <div class="stat-label">Cancelled</div>
                </a>
                <div class="stat-card" style="border-color:var(--gold-dark);background:var(--gold-muted)">
                    <div class="stat-number"><?= $stats['Today'] ?></div>
                    <div class="stat-label">Today</div>
                </div>
            </div>

            <!-- TOOLBAR -->
            <div class="toolbar">
                <div class="toolbar-left">
                    <form method="GET" style="display:contents">
                        <input type="hidden" name="view" value="<?= htmlspecialchars($view_mode) ?>">
                        <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status) ?>">
                        <div class="search-box">
                            <span>🔍</span>
                            <input type="text" name="search" placeholder="Search name, contact, or ref..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                        <input type="date" name="date" class="filter-select" value="<?= htmlspecialchars($filter_date) ?>" title="Filter by date">
                        <button type="submit" class="btn-primary" style="padding:9px 16px;">Filter</button>
                        <?php if ($search || $filter_date || $filter_status): ?>
                        <a href="admin_appointment.php" class="btn-secondary" style="padding:9px 16px;text-decoration:none">Clear</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- TODAY VIEW -->
            <?php if ($view_mode === 'today'):
                $today_appts = array_filter($appointments, fn($a) => $a['appointment_date'] === $today);
            ?>
            <div class="upcoming-soon">
                📅 Showing appointments for <strong><?= date('F j, Y') ?></strong> — <?= count($today_appts) ?> appointment(s)
            </div>
            <?php
                // Reset to today's appointments
                $appointments = array_values($today_appts);
            endif; ?>

            <!-- PENDING NOTICE -->
            <?php
            $pending_count = count(array_filter($appointments, fn($a) => $a['status'] === 'Pending'));
            if ($pending_count > 0 && !$filter_status):
            ?>
            <div class="upcoming-soon">
                ⏳ You have <strong><?= $pending_count ?> pending</strong> appointment(s) waiting for approval.
                <a href="?status=Pending" style="color:var(--gold-dark);font-weight:700;margin-left:8px;">Review now →</a>
            </div>
            <?php endif; ?>

            <!-- TABLE -->
            <div class="table-panel">
                <?php if (!empty($appointments)): ?>
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Ref #</th>
                                <th>Patient</th>
                                <th>Contact</th>
                                <th>Service</th>
                                <th>Date & Time</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appt):
                                $is_today = $appt['appointment_date'] === $today;
                            ?>
                            <tr class="<?= $is_today ? 'today-row' : '' ?>">
                                <td><span class="ref-id"><?= htmlspecialchars($appt['reference_number'] ?? 'N/A') ?></span></td>
                                <td>
                                    <span class="patient-name"><?= htmlspecialchars($appt['display_name']) ?></span>
                                    <?php if ($appt['patient_id']): ?>
                                    <a href="patients.php?view=profile&id=<?= $appt['patient_id'] ?>" style="font-size:.7rem;color:var(--gold-dark);margin-left:4px;">👁</a>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($appt['display_contact']) ?></td>
                                <td style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($appt['reason'] ?? '—') ?></td>
                                <td>
                                    <div class="appt-datetime">
                                        <div class="appt-date">
                                            <?= date('M j, Y', strtotime($appt['appointment_date'])) ?>
                                            <?php if ($is_today): ?><span class="today-tag">TODAY</span><?php endif; ?>
                                        </div>
                                        <div class="appt-time"><?= date('h:i A', strtotime($appt['appointment_time'])) ?></div>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge" style="<?= statusStyle($appt['status']) ?>">
                                        <?= statusIcon($appt['status']) ?> <?= $appt['status'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-group">
                                        <button class="btn-action" title="View / Update" onclick="openDetail(<?= htmlspecialchars(json_encode($appt)) ?>)">👁️</button>
                                        <?php if ($appt['status'] === 'Pending'): ?>
                                        <button class="btn-action" title="Confirm" onclick="quickStatus(<?= $appt['id'] ?>,'Confirmed')" style="background:#d1ecf1;border-color:#17a2b8">✅</button>
                                        <button class="btn-action" title="Cancel" onclick="quickStatus(<?= $appt['id'] ?>,'Cancelled')" style="background:#f8d7da;border-color:#dc3545">❌</button>
                                        <?php endif; ?>
                                        <?php if ($appt['status'] === 'Confirmed'): ?>
                                        <button class="btn-action" title="Mark Completed" onclick="quickStatus(<?= $appt['id'] ?>,'Completed')" style="background:#d4edda;border-color:#28a745">✅</button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📅</div>
                    <p>No appointments found<?= ($search || $filter_status || $filter_date) ? ' for the selected filters' : '' ?></p>
                    <button class="btn-primary" onclick="openModal('addModal')">Add First Appointment</button>
                </div>
                <?php endif; ?>
            </div>

        </div><!-- /page-content -->
    </div><!-- /main -->
</div><!-- /layout -->

<!-- ══════════════════════════════════════ -->
<!-- MODAL: Add Appointment                -->
<!-- ══════════════════════════════════════ -->
<div class="modal-overlay" id="addModal" onclick="if(event.target===this)closeModal('addModal')">
    <div class="modal">
        <div class="modal-header">
            <h2>➕ Add Appointment</h2>
            <button class="modal-close" onclick="closeModal('addModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_appointment">
            <div class="modal-body">
                <div class="form-group">
                    <label>Patient Name *</label>
                    <input type="text" name="patient_name" list="patients-list" required placeholder="Type name or select existing patient">
                    <datalist id="patients-list">
                        <?php foreach ($patients_list as $pl): ?>
                        <option value="<?= htmlspecialchars($pl['full_name']) ?>" data-id="<?= $pl['id'] ?>" data-contact="<?= htmlspecialchars($pl['contact_number']) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="tel" name="contact_number" id="add_contact" placeholder="09XXXXXXXXX">
                    </div>
                    <div class="form-group">
                        <label>Service / Reason</label>
                        <select name="reason">
                            <option value="">Select service...</option>
                            <option>Anti-Rabies Vaccine</option>
                            <option>Anti-Tetanus</option>
                            <option>Booster Dose</option>
                            <option>ERIG Vaccine</option>
                            <option>Pre-Exposure Prophylaxis</option>
                            <option>Consultation / Wound Care</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Date *</label>
                        <input type="date" name="appointment_date" required min="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label>Time *</label>
                        <input type="time" name="appointment_time" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" placeholder="Additional notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Appointment</button>
            </div>
        </form>
    </div>
</div>

<!-- ══════════════════════════════════════ -->
<!-- MODAL: View / Update Appointment      -->
<!-- ══════════════════════════════════════ -->
<div class="modal-overlay" id="detailModal" onclick="if(event.target===this)closeModal('detailModal')">
    <div class="modal">
        <div class="modal-header">
            <h2 id="detail-title">Appointment Details</h2>
            <button class="modal-close" onclick="closeModal('detailModal')">✕</button>
        </div>
        <form method="POST" id="detail-form">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="appt_id" id="detail-id">
            <div class="modal-body">
                <div class="detail-grid" id="detail-grid"></div>

                <div class="form-group">
                    <label>Update Status</label>
                    <select name="status" id="detail-status">
                        <option value="Pending"> Pending</option>
                        <option value="Confirmed"> Confirmed</option>
                        <option value="Completed"> Completed</option>
                        <option value="Cancelled"> Cancelled</option>
                        <option value="No Show"> No Show</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Admin Notes</label>
                    <textarea name="admin_notes" id="detail-admin-notes" placeholder="Internal notes about this appointment..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-danger" id="detail-delete-btn">🗑️ Delete</button>
                <button type="button" class="btn-secondary" onclick="closeModal('detailModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Hidden quick-status form -->
<form method="POST" id="quickForm" style="display:none">
    <input type="hidden" name="action" value="update_status">
    <input type="hidden" name="appt_id"  id="quick-id">
    <input type="hidden" name="status"   id="quick-status">
    <input type="hidden" name="admin_notes" value="">
</form>

<!-- Hidden delete form -->
<form method="POST" id="deleteForm" style="display:none">
    <input type="hidden" name="action" value="delete_appointment">
    <input type="hidden" name="appt_id" id="delete-id">
</form>

<script>
function openModal(id) { document.getElementById(id).classList.add('open'); }
function closeModal(id) { document.getElementById(id).classList.remove('open'); }

function quickStatus(id, status) {
    const labels = { Confirmed: 'confirm', Cancelled: 'cancel', Completed: 'mark as completed' };
    if (!confirm(`Are you sure you want to ${labels[status] || 'update'} this appointment?`)) return;
    document.getElementById('quick-id').value = id;
    document.getElementById('quick-status').value = status;
    document.getElementById('quickForm').submit();
}

function openDetail(appt) {
    document.getElementById('detail-title').textContent = appt.reference_number || 'Appointment Details';
    document.getElementById('detail-id').value = appt.id;
    document.getElementById('detail-status').value = appt.status;
    document.getElementById('detail-admin-notes').value = appt.admin_notes || '';

    const name    = appt.linked_name    || appt.patient_name    || 'Unknown';
    const contact = appt.linked_contact || appt.contact_number  || '—';
    const dateStr = appt.appointment_date ? new Date(appt.appointment_date).toLocaleDateString('en-PH', {year:'numeric',month:'long',day:'numeric'}) : '—';
    const timeStr = appt.appointment_time ? formatTime(appt.appointment_time) : '—';

    const fields = [
        ['Ref #',    appt.reference_number || '—'],
        ['Patient',  name],
        ['Contact',  contact],
        ['Service',  appt.reason || '—'],
        ['Date',     dateStr],
        ['Time',     timeStr],
        ['Status',   appt.status],
        ['Booked',   appt.created_at ? appt.created_at.substring(0,10) : '—'],
        ['Notes',    appt.notes || '—'],
    ];

    document.getElementById('detail-grid').innerHTML = fields.map(([l,v]) =>
        `<div class="detail-item"><div class="detail-label">${l}</div><div class="detail-value">${v}</div></div>`
    ).join('');

    document.getElementById('detail-delete-btn').onclick = () => {
        if (confirm('Delete this appointment permanently?')) {
            document.getElementById('delete-id').value = appt.id;
            document.getElementById('deleteForm').submit();
        }
    };

    openModal('detailModal');
}

function formatTime(t) {
    if (!t) return '—';
    const [h, m] = t.split(':');
    const hour = parseInt(h);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const h12  = hour % 12 || 12;
    return `${h12}:${m} ${ampm}`;
}

// Auto-fill contact when existing patient is selected
document.querySelector('[name="patient_name"]')?.addEventListener('input', function() {
    const val = this.value;
    const opts = document.querySelectorAll('#patients-list option');
    for (const opt of opts) {
        if (opt.value === val) {
            document.getElementById('add_contact').value = opt.dataset.contact || '';
            break;
        }
    }
});

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.open').forEach(m => m.classList.remove('open'));
    }
});
</script>

</body>
</html>