<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

require_once '../includes/db.php';

// ── CREATE MISSING TABLES IF NEEDED ──
$conn->query("
    CREATE TABLE IF NOT EXISTS bite_incidents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        bite_date DATE,
        bite_time TIME,
        animal_type VARCHAR(100),
        animal_status ENUM('Vaccinated', 'Unknown', 'Dead') DEFAULT 'Unknown',
        bite_location VARCHAR(255),
        bite_severity ENUM('Minor', 'Moderate', 'Severe') DEFAULT 'Moderate',
        provoked BOOLEAN,
        first_aid_given BOOLEAN,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
    )
");

$conn->query("
    CREATE TABLE IF NOT EXISTS vaccination_schedules (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        dose_number INT,
        scheduled_date DATE,
        given_date DATE,
        vaccine_type VARCHAR(100),
        status ENUM('Pending', 'Given', 'Missed', 'Completed') DEFAULT 'Pending',
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
    )
");

$conn->query("
    CREATE TABLE IF NOT EXISTS medical_notes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        patient_id INT NOT NULL,
        note_type VARCHAR(100),
        content TEXT,
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
    )
");

// ── HANDLE ACTIONS ──
$action = $_GET['action'] ?? '';
$patient_id = $_GET['id'] ?? 0;
$view = $_GET['view'] ?? 'list';

// Add Patient
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $age = (int)($_POST['age'] ?? 0);
    $injury_category = $_POST['injury_category'] ?? '';
    $category_type = $_POST['category_type'] ?? '';
    $vaccines = isset($_POST['vaccines']) ? implode(', ', $_POST['vaccines']) : '';
    $gender = $_POST['gender'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $contact = trim($_POST['contact_number'] ?? '');

if ($full_name && $contact) {
    $stmt = $conn->prepare("INSERT INTO patients (full_name, age, injury_category, category_type, vaccines_used, gender, address, contact_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('sissssss', $full_name, $age, $injury_category, $category_type, $vaccines, $gender, $address, $contact);
    if ($stmt->execute()) {
        $new_patient_id = $stmt->insert_id;
        $_SESSION['message'] = ['type' => 'success', 'text' => 'Patient added successfully!'];
        header("Location: patients.php?view=profile&id=" . $new_patient_id);
        exit;
    }
    $stmt->close();
}
    }

    // Add Bite Incident
    if (isset($_POST['action']) && $_POST['action'] === 'add_bite') {
        $patient_id = (int)$_POST['patient_id'];
        $bite_date = $_POST['bite_date'] ?? NULL;
        $bite_time = $_POST['bite_time'] ?? NULL;
        $animal_type = trim($_POST['animal_type'] ?? '');
        $animal_status = $_POST['animal_status'] ?? 'Unknown';
        $bite_location = trim($_POST['bite_location'] ?? '');
        $bite_severity = $_POST['bite_severity'] ?? 'Moderate';
        $provoked = isset($_POST['provoked']) ? 1 : 0;
        $first_aid = isset($_POST['first_aid_given']) ? 1 : 0;
        $notes = trim($_POST['notes'] ?? '');

        $stmt = $conn->prepare("INSERT INTO bite_incidents (patient_id, bite_date, bite_time, animal_type, animal_status, bite_location, bite_severity, provoked, first_aid_given, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('isssssssii', $patient_id, $bite_date, $bite_time, $animal_type, $animal_status, $bite_location, $bite_severity, $provoked, $first_aid, $notes);
        $stmt->execute();
        $stmt->close();
        $_SESSION['message'] = ['type' => 'success', 'text' => 'Bite incident recorded!'];
        header("Location: patients.php?view=profile&id=" . $patient_id);
        exit;
    }

    // Add Medical Note
    if (isset($_POST['action']) && $_POST['action'] === 'add_note') {
    $patient_id = (int)$_POST['patient_id'];
    $note_type  = $_POST['note_type'] ?? 'General';
    $content    = trim($_POST['content'] ?? '');
    $admin_id   = (int)$_SESSION['admin_id'];

    $stmt = $conn->prepare("INSERT INTO medical_notes (patient_id, note_type, content, created_by) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('issi', $patient_id, $note_type, $content, $admin_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['message'] = ['type' => 'success', 'text' => 'Note added!'];
    header("Location: patients.php?view=profile&id=" . $patient_id);
    exit;
}
 

// Get patients list
$search = $_GET['search'] ?? '';
$filter_status = $_GET['status'] ?? '';
$filter_date = $_GET['date'] ?? '';

$query = "SELECT p.* FROM patients p WHERE 1";

if ($search) {
    $search = $conn->real_escape_string($search);
    $query .= " AND (p.full_name LIKE '%$search%' OR p.contact_number LIKE '%$search%' OR p.id = $search)";
}

$query .= " ORDER BY p.created_at DESC";
$result = $conn->query($query);
$patients = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $patients[] = $row;
    }
}

// Get patient details
$patient_detail = null;
$bite_records = [];
$vax_records = [];
$medical_notes = [];

if ($patient_id && $view === 'profile') {
    $stmt = $conn->prepare("SELECT * FROM patients WHERE id = ?");
    $stmt->bind_param('i', $patient_id);
    $stmt->execute();
    $patient_detail = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($patient_detail) {
        $stmt = $conn->prepare("SELECT * FROM bite_incidents WHERE patient_id = ? ORDER BY bite_date DESC");
        $stmt->bind_param('i', $patient_id);
        $stmt->execute();
        while ($row = $stmt->get_result()->fetch_assoc()) {
            $bite_records[] = $row;
        }
        $stmt->close();

        $stmt = $conn->prepare("SELECT * FROM vaccination_schedules WHERE patient_id = ? ORDER BY scheduled_date");
        $stmt->bind_param('i', $patient_id);
        $stmt->execute();
        while ($row = $stmt->get_result()->fetch_assoc()) {
            $vax_records[] = $row;
        }
        $stmt->close();

        $stmt = $conn->prepare("SELECT * FROM medical_notes WHERE patient_id = ? ORDER BY created_at DESC");
        $stmt->bind_param('i', $patient_id);
        $stmt->execute();
        while ($row = $stmt->get_result()->fetch_assoc()) {
            $medical_notes[] = $row;
        }
        $stmt->close();
    }
}



function statusBadge($status) {
    $map = [
        'Active Treatment' => ['background:#1a6b3c;color:#fff', '🔄'],
        'Completed' => ['background:#3D1F00;color:#F5C518', '✅'],
        'Missed Schedule' => ['background:#C0392B;color:#fff', '⚠️'],
        'Emergency Case' => ['background:#e67e22;color:#fff', '🚨'],
    ];
    $style = $map[$status][0] ?? 'background:#888;color:#fff';
    $icon = $map[$status][1] ?? '';
    return "<span class='status-badge' style='{$style}'>$icon $status</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients — Milaflor Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Source+Serif+4:ital,wght@0,400;0,600;1,400&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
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

        html, body {
            height: 100%;
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--text-body);
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* ── SIDEBAR (from dashboard) ── */
        .sidebar {
            width: var(--sidebar-w);
            min-width: var(--sidebar-w);
            background: var(--brown-dark);
            border-right: 2px solid var(--gold-dark);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; left: 0; bottom: 0;
            z-index: 200;
            transition: transform var(--transition);
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 22px 20px;
            border-bottom: 1px solid rgba(245,197,24,0.15);
            flex-shrink: 0;
        }

        .sidebar-logo {
            width: 42px; height: 42px;
            border-radius: 50%;
            background: var(--gold-main);
            border: 2px solid var(--gold-dark);
            display: flex; align-items: center; justify-content: center;
            overflow: hidden; flex-shrink: 0;
        }
        .sidebar-logo img { width: 100%; height: 100%; object-fit: contain; padding: 4px; }
        .sidebar-logo-fallback {
            font-family: 'Playfair Display', serif;
            font-weight: 900; font-size: 1.1rem;
            color: var(--brown-dark);
        }

        .sidebar-title { line-height: 1.2; }
        .sidebar-title .t1 {
            display: block;
            font-family: 'Playfair Display', serif;
            font-weight: 900; font-size: .85rem;
            color: var(--gold-main); letter-spacing: .1em;
        }
        .sidebar-title .t2 { font-size: .65rem; color: var(--text-muted); letter-spacing: .05em; }

        .sidebar-nav { flex: 1; padding: 16px 12px; overflow-y: auto; }

        .nav-section-label {
            font-size: .62rem; font-weight: 600;
            letter-spacing: .15em; text-transform: uppercase;
            color: rgba(245,197,24,0.4);
            padding: 16px 10px 8px;
        }

        .nav-item {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; border-radius: var(--radius-sm);
            color: var(--text-muted); text-decoration: none;
            font-size: .875rem; font-weight: 500;
            transition: var(--transition); margin-bottom: 2px;
        }
        .nav-item:hover { background: var(--gold-muted); color: var(--gold-main); }
        .nav-item.active { background: var(--gold-main); color: var(--brown-dark); font-weight: 600; }
        .nav-icon { font-size: 1.05rem; width: 20px; text-align: center; }

        .sidebar-footer {
            padding: 16px 12px;
            border-top: 1px solid rgba(245,197,24,0.15);
            flex-shrink: 0;
        }

        .admin-info {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 12px; border-radius: var(--radius-sm);
            background: rgba(245,197,24,0.07); margin-bottom: 8px;
        }
        .admin-avatar {
            width: 34px; height: 34px; border-radius: 50%;
            background: var(--gold-main);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Playfair Display', serif;
            font-weight: 700; font-size: .9rem;
            color: var(--brown-dark); flex-shrink: 0;
        }
        .admin-meta .m1 { display: block; font-size: .8rem; font-weight: 600; color: var(--text-light); }
        .admin-meta .m2 { font-size: .7rem; color: var(--text-muted); }

        .btn-logout {
            display: flex; align-items: center; gap: 8px;
            width: 100%; padding: 9px 14px;
            background: rgba(192,57,43,0.15);
            border: 1px solid rgba(192,57,43,0.3);
            border-radius: var(--radius-sm);
            color: #e07060; font-family: 'DM Sans', sans-serif;
            font-size: .83rem; font-weight: 500;
            cursor: pointer; text-decoration: none;
            transition: var(--transition);
        }
        .btn-logout:hover { background: rgba(192,57,43,0.3); color: #ff9080; }

        /* ── MAIN ── */
        .main {
            margin-left: var(--sidebar-w);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        /* ── TOPBAR ── */
        .topbar {
            height: var(--topbar-h);
            background: var(--white);
            border-bottom: 2px solid var(--cream-dark);
            display: flex; align-items: center;
            justify-content: space-between;
            padding: 0 32px;
            position: sticky; top: 0; z-index: 100;
            box-shadow: 0 2px 12px rgba(42,21,0,0.06);
            flex-shrink: 0;
        }

        .topbar-left h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.35rem; font-weight: 700; color: var(--brown-dark);
        }
        .topbar-left p { font-size: .75rem; color: var(--brown-light); margin-top: 1px; }

        .topbar-right { display: flex; align-items: center; gap: 12px; }

        /* ── PAGE CONTENT ── */
        .page-content {
            padding: 28px 32px;
            flex: 1;
            overflow-y: auto;
            min-width: 0;
        }

        /* ── ALERT ── */
        .alert {
            padding: 14px 18px;
            border-radius: var(--radius);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: .9rem;
        }
        .alert.success {
            background: rgba(26,107,60,0.1);
            border: 1px solid rgba(26,107,60,0.3);
            color: var(--green);
        }

        /* ── TOOLBAR ── */
        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
            min-width: 280px;
            background: var(--white);
            border: 1px solid var(--cream-dark);
            border-radius: var(--radius-sm);
            padding: 8px 14px;
        }
        .search-box input {
            flex: 1;
            border: none;
            background: none;
            font-family: 'DM Sans', sans-serif;
            font-size: .9rem;
            color: var(--text-body);
            outline: none;
        }
        .search-box input::placeholder {
            color: var(--brown-light);
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            background: var(--gold-main);
            color: var(--brown-dark);
            border: none;
            border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif;
            font-size: .875rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
        }
        .btn-primary:hover {
            background: var(--gold-light);
            transform: translateY(-2px);
            box-shadow: var(--shadow-gold);
        }

        /* ── PATIENT TABLE ── */
        .patients-table {
            background: var(--white);
            border: 1px solid var(--cream-dark);
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(42,21,0,0.04);
        }

        .table-wrapper {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: var(--cream);
            padding: 13px 16px;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: var(--brown-light);
            border-bottom: 1px solid var(--cream-dark);
            text-align: left;
        }

        .table td {
            padding: 13px 16px;
            border-bottom: 1px solid var(--cream-mid);
            font-size: .85rem;
            color: var(--text-body);
            vertical-align: middle;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .table tr:hover {
            background: var(--cream);
        }

        .patient-cell-name {
            font-weight: 600;
            color: var(--brown-dark);
        }

        .patient-cell-id {
            font-family: 'Courier New', monospace;
            font-size: .8rem;
            color: var(--brown-light);
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: .75rem;
            font-weight: 600;
            white-space: nowrap;
        }

        /* ── DROPDOWN MENU ── */
        .action-dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--gold-muted);
            border: 1px solid rgba(245,197,24,0.25);
            color: var(--brown-dark);
            cursor: pointer;
            font-size: .9rem;
            transition: var(--transition);
        }

        .dropdown-toggle:hover {
            background: var(--gold-main);
            transform: scale(1.1);
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--white);
            border: 1px solid var(--cream-dark);
            border-radius: var(--radius-sm);
            box-shadow: 0 4px 12px rgba(42,21,0,0.15);
            z-index: 10;
            min-width: 120px;
            margin-top: 6px;
        }

        .dropdown-menu.open {
            display: block;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            color: var(--text-body);
            text-decoration: none;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            font-family: 'DM Sans', sans-serif;
            font-size: .85rem;
        }

        .dropdown-item:hover {
            background: var(--cream);
            color: var(--brown-dark);
        }

        .dropdown-item.delete {
            color: var(--red);
        }

        .dropdown-item.delete:hover {
            background: rgba(192,57,43,0.1);
        }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 60px 40px;
            color: var(--brown-light);
        }
        .empty-state-icon {
            font-size: 3.5rem;
            margin-bottom: 16px;
            opacity: 0.3;
        }
        .empty-state p {
            font-size: .95rem;
            margin-bottom: 24px;
        }

        /* ── MODAL ── */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.4);
            z-index: 300;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-overlay.open {
            display: flex;
        }

        .modal {
            background: var(--white);
            border-radius: var(--radius);
            max-width: 500px;
            width: 100%;
            max-height: 85vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid var(--cream-dark);
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--cream);
        }
        .modal-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--brown-dark);
        }
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--brown-light);
            transition: color .2s;
        }
        .modal-close:hover {
            color: var(--brown-dark);
        }

        .modal-body {
            padding: 24px;
        }

        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-size: .8rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: var(--brown-light);
            margin-bottom: 6px;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--cream-dark);
            border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif;
            font-size: .9rem;
            color: var(--text-body);
            transition: border-color .2s;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--gold-main);
            box-shadow: 0 0 0 3px var(--gold-muted);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .checkbox-group input[type="checkbox"] {
            width: auto;
            margin: 0;
        }

        .modal-footer {
            padding: 16px 24px;
            border-top: 1px solid var(--cream-dark);
            display: flex;
            gap: 8px;
            justify-content: flex-end;
            background: var(--cream);
        }

        .btn-secondary {
            padding: 9px 18px;
            background: var(--cream);
            border: 1px solid var(--cream-dark);
            color: var(--brown-dark);
            border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif;
            font-size: .875rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }
        .btn-secondary:hover {
            background: var(--cream-dark);
        }

        /* ── PROFILE VIEW ── */
        .profile-header {
            display: flex;
            align-items: flex-start;
            gap: 24px;
            padding: 24px;
            background: var(--white);
            border-radius: var(--radius);
            margin-bottom: 24px;
            border: 1px solid var(--cream-dark);
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: var(--gold-main);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--brown-dark);
            flex-shrink: 0;
        }

        .profile-info {
            flex: 1;
        }
        .profile-info h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--brown-dark);
            margin-bottom: 8px;
        }

        .profile-meta {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-top: 16px;
        }

        .meta-item {
            background: var(--cream);
            padding: 12px;
            border-radius: var(--radius-sm);
        }
        .meta-label {
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: var(--brown-light);
            margin-bottom: 4px;
        }
        .meta-value {
            font-size: .95rem;
            font-weight: 600;
            color: var(--brown-dark);
        }

        .section-panel {
            background: var(--white);
            border: 1px solid var(--cream-dark);
            border-radius: var(--radius);
            margin-bottom: 24px;
            overflow: hidden;
        }

        .section-header {
            padding: 16px 20px;
            background: var(--cream);
            border-bottom: 1px solid var(--cream-dark);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .section-header h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--brown-dark);
        }

        .section-body {
            padding: 20px;
        }

        .empty-section {
            text-align: center;
            padding: 40px 20px;
            color: var(--brown-light);
            font-style: italic;
        }

        .record-item {
            padding: 12px 0;
            border-bottom: 1px solid var(--cream-mid);
        }
        .record-item:last-child {
            border-bottom: none;
        }

        .record-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        .record-header strong {
            color: var(--brown-dark);
            font-weight: 600;
        }
        .record-header .date {
            font-size: .8rem;
            color: var(--brown-light);
        }

        .record-detail {
            font-size: .85rem;
            color: var(--text-body);
            line-height: 1.4;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--gold-dark);
            text-decoration: none;
            font-weight: 600;
            font-size: .9rem;
            margin-bottom: 20px;
            transition: color .2s;
        }
        .back-link:hover {
            color: var(--brown-dark);
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .main { margin-left: 0; }
            .page-content { padding: 20px 16px; }
            .toolbar { flex-direction: column; align-items: stretch; }
            .search-box { min-width: 100%; }
            .profile-meta { grid-template-columns: repeat(2, 1fr); }
            .modal { max-width: 90%; }
        }

        @media (max-width: 480px) {
            .form-row { grid-template-columns: 1fr; }
            .profile-header { flex-direction: column; text-align: center; }
            .profile-meta { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="layout">

    <!-- SIDEBAR -->
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <!-- MAIN -->
    <div class="main">

        <!-- TOPBAR -->
        <div class="topbar">
            <div class="topbar-left">
                <h1><?= $view === 'profile' ? 'Patient Profile' : 'Patients Management' ?></h1>
                <p><?= $view === 'profile' ? 'View and manage patient details' : 'Manage all patient records and medical history' ?></p>
            </div>
        </div>

        <!-- CONTENT -->
        <div class="page-content">

            <?php if (isset($_SESSION['message'])): ?>
            <div class="alert success">
                <span>✓</span>
                <?= htmlspecialchars($_SESSION['message']['text']) ?>
            </div>
            <?php unset($_SESSION['message']); endif; ?>

            <?php if ($view === 'list'): ?>

                <!-- LIST VIEW -->
                <div class="toolbar">
                    <form method="GET" class="search-box" style="flex:1;max-width:400px">
                        <span>🔍</span>
                        <input type="text" name="search" placeholder="Search by name, ID, or contact..."
                            value="<?= htmlspecialchars($search) ?>">
                    </form>
                    <button class="btn-primary" onclick="openModal('addPatientModal')">➕ Add Patient</button>
                </div>

                <?php if (!empty($patients)): ?>
                    <div class="patients-table">
                        <div class="table-wrapper">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Full Name</th>
                                        <th>Age</th>
                                        <th>Gender</th>
                                        <th>Contact</th>
                                        <th>Address</th>
                                        <th>Category Type</th>
                                        <th>Type of Injury</th>
                                        <th>Vaccine Used</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($patients as $p): ?>
                                    <tr>
                                        <td><span class="patient-cell-id">#<?= $p['id'] ?></span></td>
                                        <td><span class="patient-cell-name"><?= htmlspecialchars($p['full_name']) ?></span></td>
                                        <td><?= $p['age'] ? $p['age'] . ' yrs' : '—' ?></td>
                                        <td><?= htmlspecialchars($p['gender'] ?? '—') ?></td>
                                        <td><?= htmlspecialchars($p['contact_number']) ?></td>
                                        <td><?= htmlspecialchars($p['address'] ?? '—') ?></td>
                                        <td><?= htmlspecialchars($p['category_type'] ?? '—') ?></td>
                                        <td><?= htmlspecialchars($p['injury_category'] ?? '—') ?></td>
                                        <td><?= htmlspecialchars($p['vaccines_used'] ?? '—') ?></td>
                                        <td>
                                            <div class="action-dropdown">
                                                <button class="dropdown-toggle" onclick="toggleDropdown(this)">⋮</button>
                                                <div class="dropdown-menu">
                                                    <a href="patients.php?view=profile&id=<?= $p['id'] ?>" class="dropdown-item">👁️ View</a>
                                                    <a href="#" onclick="editPatient(<?= $p['id'] ?>)" class="dropdown-item">✏️ Edit</a>
                                                    <a href="#" onclick="if(confirm('Delete patient?')) location.href='patients.php?action=delete&id=<?= $p['id'] ?>';" class="dropdown-item delete">🗑️ Delete</a>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="patients-table">
                        <div class="empty-state">
                            <div class="empty-state-icon">🧑‍⚕️</div>
                            <p>No patients found<?= $search ? ' for "' . htmlspecialchars($search) . '"' : '' ?></p>
                            <button class="btn-primary" onclick="openModal('addPatientModal')">Add Your First Patient</button>
                        </div>
                    </div>
                <?php endif; ?>

            <?php elseif ($view === 'profile' && $patient_detail): ?>

                <!-- PROFILE VIEW -->
                <a href="patients.php" class="back-link">← Back to Patients</a>

                <div class="profile-header">
                    <div >
                    </div>
                    <div class="profile-info">
                        <h1><?= htmlspecialchars($patient_detail['full_name']) ?></h1>
                        <div class="profile-meta">
                            <div class="meta-item">
                                <div class="meta-label">Patient ID</div>
                                <div class="meta-value">#<?= $patient_detail['id'] ?></div>
                            </div>
                            <div class="meta-item">
                                <div class="meta-label">Gender</div>
                                <div class="meta-value"><?= htmlspecialchars($patient_detail['gender'] ?? '—') ?></div>
                            </div>
                            <div class="meta-item">
                                <div class="meta-label">Category Type</div>
                                <div class="meta-value"><?= htmlspecialchars($patient_detail['category_type'] ?? '—') ?></div>
                            </div>
                            <div class="meta-item">
                                <div class="meta-label">Registered</div>
                                <div class="meta-value"><?= date('M j, Y', strtotime($patient_detail['created_at'])) ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="section-panel">
                    <div class="section-header">
                        <h3>Contact Information</h3>
                    </div>
                    <div class="section-body">
                        <div class="record-item">
                            <div class="record-detail">
                                <strong>Phone:</strong> <?= htmlspecialchars($patient_detail['contact_number']) ?>
                            </div>
                        </div>
                        <div class="record-item">
                            <div class="record-detail">
                                <strong>Address:</strong> <?= htmlspecialchars($patient_detail['address'] ?? '—') ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bite Incidents -->
                <div class="section-panel">
                    <div class="section-header">
                        <h3>🐾 Bite Incidents</h3>
                        <button class="btn-primary" style="padding:6px 12px;font-size:.8rem" onclick="openModal('biteModal')">+ Add Incident</button>
                    </div>
                    <div class="section-body">
                        <?php if (!empty($bite_records)): ?>
                            <?php foreach ($bite_records as $bite): ?>
                            <div class="record-item">
                                <div class="record-header">
                                    <strong><?= htmlspecialchars($bite['animal_type']) ?></strong>
                                    <span class="date"><?= date('M j, Y', strtotime($bite['bite_date'])) ?></span>
                                </div>
                                <div class="record-detail">
                                    <div><strong>Location:</strong> <?= htmlspecialchars($bite['bite_location']) ?></div>
                                    <div><strong>Severity:</strong> <?= htmlspecialchars($bite['bite_severity']) ?></div>
                                    <div><strong>Animal Status:</strong> <?= htmlspecialchars($bite['animal_status']) ?></div>
                                    <?php if ($bite['notes']): ?>
                                    <div><strong>Notes:</strong> <?= htmlspecialchars($bite['notes']) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-section">No bite incidents recorded</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Vaccination Schedule -->
                <div class="section-panel">
                    <div class="section-header">
                        <h3>Vaccination Schedule</h3>
                    </div>
                    <div class="section-body">
                        <?php if (!empty($vax_records)): ?>
                            <table class="table" style="margin:-20px 0 0 0">
                                <thead style="display:none"></thead>
                                <tbody>
                                    <?php foreach ($vax_records as $vax): ?>
                                    <tr>
                                        <td><strong>Dose <?= $vax['dose_number'] ?></strong></td>
                                        <td><?= htmlspecialchars($vax['vaccine_type']) ?></td>
                                        <td><?= $vax['given_date'] ? date('M j, Y', strtotime($vax['given_date'])) : 'Pending' ?></td>
                                        <td><?= statusBadge($vax['status']) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="empty-section">No vaccination schedule set</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Medical Notes -->
                <div class="section-panel">
                    <div class="section-header">
                        <h3>Medical Notes</h3>
                        <button class="btn-primary" style="padding:6px 12px;font-size:.8rem" onclick="openModal('noteModal')">+ Add Note</button>
                    </div>
                    <div class="section-body">
                        <?php if (!empty($medical_notes)): ?>
                            <?php foreach ($medical_notes as $note): ?>
                            <div class="record-item">
                                <div class="record-header">
                                    <strong><?= htmlspecialchars($note['note_type']) ?></strong>
                                    <span class="date"><?= date('M j, g:i A', strtotime($note['created_at'])) ?></span>
                                </div>
                                <div class="record-detail">
                                    <?= nl2br(htmlspecialchars($note['content'])) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-section">No medical notes recorded</div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">❌</div>
                    <p>Patient not found</p>
                    <a href="patients.php" class="btn-primary">Go Back</a>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- ── MODALS ── -->

<!-- Add Patient Modal -->
<div class="modal-overlay" id="addPatientModal" onclick="if(event.target === this) closeModal('addPatientModal')">
    <div class="modal">
        <div class="modal-header">
            <h2>Add New Patient</h2>
            <button class="modal-close" onclick="closeModal('addPatientModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_patient">
            <div class="modal-body">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Age</label>
                        <input type="number" name="age" min="0" max="120">
                    </div>
                    <div class="form-group">
                        <label>Gender</label>
                        <select name="gender">
                            <option value="">Select</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Contact Number *</label>
                    <input type="tel" name="contact_number" required>
                </div>

                <div class="form-group">
                    <label>Address</label>
                    <input type="text" name="address">
                </div>

                <div class="form-row">

    <div class="form-group">
        <label>Category Type</label>
        <select name="category_type">
            <option value="">Select</option>
            <option value="CI">CI (Category 1)</option>
            <option value="CII">CII (Category 2)</option>
            <option value="CIII">CIII (Category 3)</option>
        </select>
    </div>

    <div class="form-group">
        <label>Type of Injury</label>
        <select name="injury_category">
            <option value="">Select</option>
            <option value="Scratch">Scratch</option>
            <option value="Bite">Bite</option>
        </select>
    </div>

</div>

                <div class="form-group">
                    <label>Vaccines Used</label>
                    <div style="display:flex;flex-direction:column;gap:8px;padding:10px 12px;border:1px solid var(--cream-dark);border-radius:var(--radius-sm);">
                        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:.9rem;font-weight:400;width:100%;text-align:left;">
                        <input type="checkbox" name="vaccines[]" value="Anti-Rabies" style="width:auto;flex-shrink:0;"> Anti-Rabies
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:.9rem;font-weight:400;width:100%;text-align:left;">
                        <input type="checkbox" name="vaccines[]" value="RIG" style="width:auto;flex-shrink:0;"> RIG (Rabies Immunoglobulin)
                        </label>
                        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:.9rem;font-weight:400;width:100%;text-align:left;">
                        <input type="checkbox" name="vaccines[]" value="Anti-Tetanus" style="width:auto;flex-shrink:0;"> Anti-Tetanus
                        </label>
                    </div>
                </div>
            </div>
                
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('addPatientModal')">Cancel</button>
                <button type="submit" class="btn-primary">Add Patient</button>
            </div>
        </form>
    </div>
</div>

<!-- Bite Incident Modal -->
<div class="modal-overlay" id="biteModal" onclick="if(event.target === this) closeModal('biteModal')">
    <div class="modal">
        <div class="modal-header">
            <h2>🐾 Record Bite Incident</h2>
            <button class="modal-close" onclick="closeModal('biteModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_bite">
            <input type="hidden" name="patient_id" value="<?= $patient_id ?>">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label>Bite Date</label>
                        <input type="date" name="bite_date">
                    </div>
                    <div class="form-group">
                        <label>Time</label>
                        <input type="time" name="bite_time">
                    </div>
                </div>

                <div class="form-group">
                    <label>Animal Type</label>
                    <input type="text" name="animal_type" placeholder="Dog, Cat, etc.">
                </div>

                <div class="form-group">
                    <label>Animal Status</label>
                    <select name="animal_status">
                        <option value="Unknown">Unknown</option>
                        <option value="Vaccinated">Vaccinated</option>
                        <option value="Dead">Dead</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Bite Location on Body</label>
                    <input type="text" name="bite_location">
                </div>

                <div class="form-group">
                    <label>Severity</label>
                    <select name="bite_severity">
                        <option value="Minor">Minor</option>
                        <option value="Moderate" selected>Moderate</option>
                        <option value="Severe">Severe</option>
                    </select>
                </div>

                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="provoked" name="provoked">
                        <label for="provoked" style="margin:0;text-transform:none;">Bite was provoked</label>
                    </div>
                </div>

                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="firstaid" name="first_aid_given">
                        <label for="firstaid" style="margin:0;text-transform:none;">First aid was given</label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Additional Notes</label>
                    <textarea name="notes"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('biteModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Incident</button>
            </div>
        </form>
    </div>
</div>

<!-- Medical Note Modal -->
<div class="modal-overlay" id="noteModal" onclick="if(event.target === this) closeModal('noteModal')">
    <div class="modal">
        <div class="modal-header">
            <h2>Add Medical Note</h2>
            <button class="modal-close" onclick="closeModal('noteModal')">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_note">
            <input type="hidden" name="patient_id" value="<?= $patient_id ?>">
            <div class="modal-body">
                <div class="form-group">
                    <label>Note Type</label>
                    <select name="note_type">
                        <option value="General">General</option>
                        <option value="Observation">Observation</option>
                        <option value="Symptom">Symptom</option>
                        <option value="Treatment">Treatment</option>
                        <option value="Follow-up">Follow-up</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Content</label>
                    <textarea name="content" required placeholder="Enter your medical note here..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeModal('noteModal')">Cancel</button>
                <button type="submit" class="btn-primary">Save Note</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal(modalId) {
    document.getElementById(modalId).classList.add('open');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('open');
}

function toggleDropdown(button) {
    const dropdown = button.nextElementSibling;
    dropdown.classList.toggle('open');
    
    // Close other dropdowns
    document.querySelectorAll('.dropdown-menu.open').forEach(menu => {
        if (menu !== dropdown) {
            menu.classList.remove('open');
        }
    });
}

function editPatient(patientId) {
    alert('Edit functionality coming soon!');
}

// Close dropdowns when clicking outside
document.addEventListener('click', (e) => {
    if (!e.target.closest('.action-dropdown')) {
        document.querySelectorAll('.dropdown-menu.open').forEach(menu => {
            menu.classList.remove('open');
        });
    }
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.open').forEach(m => {
            m.classList.remove('open');
        });
        document.querySelectorAll('.dropdown-menu.open').forEach(menu => {
            menu.classList.remove('open');
        });
    }
});
</script>

</body>
</html>