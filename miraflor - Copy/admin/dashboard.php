    <?php
    session_start();

    if (!isset($_SESSION['admin_id'])) {
        header('Location: admin_login.php');
        exit;
    }

    require_once '../includes/db.php';



    // Auto-create activity_logs if missing
    $conn->query("
        CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_id INT DEFAULT NULL,
            action VARCHAR(255) NOT NULL,
            description TEXT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // ── STATS ──
    $stats = [];

    $r = $conn->query("SELECT COUNT(*) AS cnt FROM patients");
    $stats['total_patients'] = $r ? (int)$r->fetch_assoc()['cnt'] : 0;

    $r = $conn->query("SELECT COUNT(*) AS cnt FROM appointments");
    $stats['total_appointments'] = $r ? (int)$r->fetch_assoc()['cnt'] : 0;

    $r = $conn->query("SELECT COUNT(*) AS cnt FROM appointments WHERE DATE(appointment_date) = CURDATE()");
    $stats['today_appointments'] = $r ? (int)$r->fetch_assoc()['cnt'] : 0;

    $r = $conn->query("SELECT COUNT(*) AS cnt FROM appointments WHERE status = 'Pending'");
    $stats['pending_appointments'] = $r ? (int)$r->fetch_assoc()['cnt'] : 0;

    $r = $conn->query("SELECT COUNT(*) AS cnt FROM appointments WHERE status = 'Completed'");
    $stats['completed_treatments'] = $r ? (int)$r->fetch_assoc()['cnt'] : 0;

    $r = $conn->query("SELECT COUNT(*) AS cnt FROM vaccinations");
    $stats['vaccine_records'] = $r ? (int)$r->fetch_assoc()['cnt'] : 0;

    $r = $conn->query("SELECT COUNT(*) AS cnt FROM vaccinations WHERE next_due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND next_due_date >= CURDATE()");
    $stats['vaccine_due_soon'] = $r ? (int)$r->fetch_assoc()['cnt'] : 0;

    $r = $conn->query("SELECT COUNT(*) AS cnt FROM contact_messages");
    $stats['contact_messages'] = $r ? (int)$r->fetch_assoc()['cnt'] : 0;

    // ── RECENT APPOINTMENTS ──
    $recent_appointments = [];
    $r = $conn->query("
        SELECT a.id, a.appointment_date, a.appointment_time, a.reason, a.status,
            p.full_name AS patient_name
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.id
        ORDER BY a.created_at DESC
        LIMIT 7
    ");
    if ($r) while ($row = $r->fetch_assoc()) $recent_appointments[] = $row;

    // ── ACTIVITY LOGS ──
    $activity_logs = [];
    $r = $conn->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 8");
    if ($r) while ($row = $r->fetch_assoc()) $activity_logs[] = $row;

    // Log visit
    $admin_id   = (int)$_SESSION['admin_id'];
    $admin_name = $_SESSION['admin_full_name'] ?? 'Admin';
    $desc = $admin_name . ' viewed the dashboard';
    $stmt = $conn->prepare("INSERT INTO activity_logs (admin_id, action, description) VALUES (?, 'Dashboard View', ?)");
    $stmt->bind_param('is', $admin_id, $desc);
    $stmt->execute();
    $stmt->close();

    $today = date('l, F j, Y');

    function statusBadge($status) {
        $map = [
            'Pending'   => ['background:#F5C518;color:#2A1500'],
            'Confirmed' => ['background:#1a6b3c;color:#fff'],
            'Completed' => ['background:#3D1F00;color:#F5C518'],
            'Cancelled' => ['background:#C0392B;color:#fff'],
        ];
        $style = $map[$status][0] ?? 'background:#888;color:#fff';
        return "<span class='badge' style='{$style}'>{$status}</span>";
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dashboard — Milaflor Admin</title>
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

            /* ── LAYOUT ── */
            .layout { display: flex; min-height: 100vh; }

            /* ── SIDEBAR ── */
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

            .topbar-date {
                font-size: .78rem; color: var(--brown-light);
                background: var(--cream); padding: 6px 14px;
                border-radius: 30px; border: 1px solid var(--cream-dark);
                white-space: nowrap;
            }

            .notif-btn {
                position: relative; width: 38px; height: 38px;
                border-radius: 50%; background: var(--cream);
                border: 1px solid var(--cream-dark);
                display: flex; align-items: center; justify-content: center;
                cursor: pointer; font-size: 1rem; transition: var(--transition);
            }
            .notif-btn:hover { border-color: var(--gold-main); }
            .notif-dot {
                position: absolute; top: 6px; right: 6px;
                width: 8px; height: 8px;
                background: var(--red); border-radius: 50%;
                border: 2px solid white;
            }

            .hamburger-btn {
                display: none; background: none; border: none;
                cursor: pointer; font-size: 1.3rem; color: var(--brown-dark);
            }

            /* ── PAGE CONTENT ── */
            .page-content {
                padding: 28px 32px;
                flex: 1;
                min-width: 0;
            }

            /* ── VACCINE ALERT ── */
            .vaccine-alert {
                background: linear-gradient(135deg, var(--brown-dark), var(--brown-main));
                border: 1px solid var(--gold-dark);
                border-radius: var(--radius);
                padding: 18px 22px;
                margin-bottom: 24px;
                display: flex; align-items: center; gap: 16px;
            }
            .vaccine-alert-icon { font-size: 2rem; flex-shrink: 0; }
            .vaccine-alert-text strong { display: block; font-size: .9rem; font-weight: 600; color: var(--gold-main); margin-bottom: 3px; }
            .vaccine-alert-text span  { font-size: .8rem; color: var(--text-muted); }

            /* ── STATS GRID ── */
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 16px;
                margin-bottom: 24px;
            }

            .stat-card {
                background: var(--white);
                border: 1px solid var(--cream-dark);
                border-radius: var(--radius);
                padding: 20px 18px;
                transition: var(--transition);
                position: relative;
                overflow: hidden;
            }

            .stat-card::after {
                content: '';
                position: absolute;
                top: 0; left: 0; right: 0;
                height: 3px;
                background: var(--gold-main);
                transform: scaleX(0);
                transform-origin: left;
                transition: transform var(--transition);
            }
            .stat-card:hover { border-color: var(--gold-main); transform: translateY(-3px); box-shadow: var(--shadow-gold); }
            .stat-card:hover::after { transform: scaleX(1); }
            .stat-card.warning { border-left: 3px solid #e67e22; }
            .stat-card.warning .stat-value { color: #a04000; }

            .stat-header {
                display: flex; align-items: center;
                justify-content: space-between; margin-bottom: 12px;
            }
            .stat-label {
                font-size: .7rem; font-weight: 700;
                letter-spacing: .08em; text-transform: uppercase;
                color: var(--brown-light);
            }
            .stat-icon {
                width: 36px; height: 36px; border-radius: var(--radius-sm);
                background: var(--gold-muted);
                border: 1px solid rgba(245,197,24,0.25);
                display: flex; align-items: center; justify-content: center;
                font-size: 1rem;
            }
            .stat-value {
                font-family: 'Playfair Display', serif;
                font-size: 2.2rem; font-weight: 700;
                color: var(--brown-dark); line-height: 1;
                margin-bottom: 6px;
            }
            .stat-sub { font-size: .72rem; color: var(--brown-light); }

            /* ── BOTTOM GRID ── */
            .bottom-grid {
                display: grid;
                grid-template-columns: 1.6fr 1fr;
                gap: 20px;
                align-items: start;
            }

            .panel {
                background: var(--white);
                border: 1px solid var(--cream-dark);
                border-radius: var(--radius);
                overflow: hidden;
            }

            .panel-header {
                display: flex; align-items: center; justify-content: space-between;
                padding: 16px 20px;
                border-bottom: 1px solid var(--cream-dark);
                background: var(--cream);
            }
            .panel-header h3 {
                font-family: 'Playfair Display', serif;
                font-size: 1rem; font-weight: 700; color: var(--brown-dark);
            }
            .panel-header a {
                font-size: .75rem; color: var(--gold-dark);
                text-decoration: none; font-weight: 600; transition: color .2s;
            }
            .panel-header a:hover { color: var(--brown-dark); }

            /* ── TABLE ── */
            .appt-table { width: 100%; border-collapse: collapse; }
            .appt-table th {
                font-size: .68rem; font-weight: 700;
                letter-spacing: .08em; text-transform: uppercase;
                color: var(--brown-light); padding: 11px 16px;
                text-align: left; background: var(--cream);
                border-bottom: 1px solid var(--cream-dark);
            }
            .appt-table td {
                padding: 11px 16px; font-size: .84rem;
                color: var(--text-body); border-bottom: 1px solid var(--cream-mid);
                vertical-align: middle;
            }
            .appt-table tr:last-child td { border-bottom: none; }
            .appt-table tr:hover td { background: var(--cream); }
            .patient-name { font-weight: 600; color: var(--brown-dark); }

            .badge {
                display: inline-block; font-size: .68rem; font-weight: 700;
                letter-spacing: .04em; padding: 3px 10px; border-radius: 30px;
            }

            .empty-state {
                text-align: center; padding: 36px 20px;
                color: var(--brown-light); font-size: .875rem; font-style: italic;
            }

            /* ── ACTIVITY LOG ── */
            .activity-item {
                display: flex; align-items: flex-start; gap: 12px;
                padding: 12px 20px; border-bottom: 1px solid var(--cream-mid);
                transition: background .2s;
            }
            .activity-item:last-child { border-bottom: none; }
            .activity-item:hover { background: var(--cream); }
            .activity-dot {
                width: 8px; height: 8px; border-radius: 50%;
                background: var(--gold-main); flex-shrink: 0; margin-top: 5px;
            }
            .activity-text { flex: 1; min-width: 0; }
            .activity-text strong { display: block; font-size: .82rem; font-weight: 600; color: var(--brown-dark); }
            .activity-text span { font-size: .75rem; color: var(--brown-light); }
            .activity-time { font-size: .7rem; color: var(--brown-light); white-space: nowrap; flex-shrink: 0; }

            /* ── RESPONSIVE ── */
            @media (max-width: 1200px) {
                .stats-grid { grid-template-columns: repeat(4, 1fr); }
            }
            @media (max-width: 1024px) {
                .stats-grid { grid-template-columns: repeat(2, 1fr); }
                .bottom-grid { grid-template-columns: 1fr; }
            }
            @media (max-width: 768px) {
                .sidebar { transform: translateX(-100%); }
                .sidebar.open { transform: translateX(0); }
                .main { margin-left: 0; }
                .hamburger-btn { display: block; }
                .page-content { padding: 20px 16px; }
                .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
                .topbar { padding: 0 16px; }
            }
            @media (max-width: 480px) {
                .topbar-date { display: none; }
            }

            .overlay {
                display: none; position: fixed; inset: 0;
                background: rgba(0,0,0,0.5); z-index: 150;
            }
            .overlay.open { display: block; }

            /* stagger animation */
            .stat-card { animation: fadeUp .45s ease both; }
            .stat-card:nth-child(1){animation-delay:.05s}
            .stat-card:nth-child(2){animation-delay:.10s}
            .stat-card:nth-child(3){animation-delay:.15s}
            .stat-card:nth-child(4){animation-delay:.20s}
            .stat-card:nth-child(5){animation-delay:.25s}
            .stat-card:nth-child(6){animation-delay:.30s}
            .stat-card:nth-child(7){animation-delay:.35s}
            .stat-card:nth-child(8){animation-delay:.40s}
            .panel { animation: fadeUp .45s ease .45s both; }

            @keyframes fadeUp {
                from { opacity:0; transform:translateY(14px); }
                to   { opacity:1; transform:translateY(0); }
            }
        </style>
    </head>
    <body>

    <div class="overlay" id="overlay" onclick="toggleSidebar()"></div>

    <div class="layout">

        <!-- SIDEBAR -->
       <?php include __DIR__ . '/includes/sidebar.php'; ?>
        <!-- MAIN -->
        <div class="main">

            <!-- TOPBAR -->
            <div class="topbar">
                <div style="display:flex;align-items:center;gap:12px;">
                    <button class="hamburger-btn" onclick="toggleSidebar()">☰</button>
                    <div class="topbar-left">
                        <h1>Dashboard Overview</h1>
                        <p>Welcome back, <?= htmlspecialchars($admin_name) ?></p>
                    </div>
                </div>
                <div class="topbar-right">
                    <?php if ($stats['pending_appointments'] > 0): ?>
                    <div class="notif-btn" title="<?= $stats['pending_appointments'] ?> pending appointments">
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- CONTENT -->
            <div class="page-content">

                <?php if ($stats['vaccine_due_soon'] > 0): ?>
                <div class="vaccine-alert">
                    <div class="vaccine-alert-text">
                        <strong><?= $stats['vaccine_due_soon'] ?> vaccine dose<?= $stats['vaccine_due_soon'] > 1 ? 's' : '' ?> due within 7 days</strong>
                        <span>Review vaccination records and remind patients of upcoming schedules.</span>
                    </div>
                </div>
                <?php endif; ?>

                <!-- STATS -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">Total Patients</span>
                        </div>
                        <div class="stat-value"><?= number_format($stats['total_patients']) ?></div>
                        <div class="stat-sub">Registered in system</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">Total Appointments</span>
                        </div>
                        <div class="stat-value"><?= number_format($stats['total_appointments']) ?></div>
                        <div class="stat-sub">All time</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">Today's Appointments</span>
                        </div>
                        <div class="stat-value"><?= $stats['today_appointments'] ?></div>
                        <div class="stat-sub"><?= date('F j, Y') ?></div>
                    </div>

                    <div class="stat-card <?= $stats['pending_appointments'] > 0 ? 'warning' : '' ?>">
                        <div class="stat-header">
                            <span class="stat-label">Pending</span>
                        </div>
                        <div class="stat-value"><?= $stats['pending_appointments'] ?></div>
                        <div class="stat-sub">Awaiting confirmation</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">Completed Treatments</span>
                        </div>
                        <div class="stat-value"><?= number_format($stats['completed_treatments']) ?></div>
                        <div class="stat-sub">Marked as completed</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">Vaccine Records</span>
                        </div>
                        <div class="stat-value"><?= number_format($stats['vaccine_records']) ?></div>
                        <div class="stat-sub">Total doses logged</div>
                    </div>

                    <div class="stat-card <?= $stats['vaccine_due_soon'] > 0 ? 'warning' : '' ?>">
                        <div class="stat-header">
                            <span class="stat-label">Due This Week</span>
                        </div>
                        <div class="stat-value"><?= $stats['vaccine_due_soon'] ?></div>
                        <div class="stat-sub">Next doses due in 7 days</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <span class="stat-label">Messages</span>
                        </div>
                        <div class="stat-value"><?= $stats['contact_messages'] ?></div>
                        <div class="stat-sub">Contact form submissions</div>
                    </div>
                </div>

                <!-- BOTTOM -->
                <div class="bottom-grid">

                    <!-- Recent Appointments -->
                    <div class="panel">
                        <div class="panel-header">
                            <h3>Recent Appointments</h3>
                            <a href="admin_appointment.php">View all →</a>
                        </div>
                        <?php if (!empty($recent_appointments)): ?>
                        <table class="appt-table">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($recent_appointments as $a): ?>
                                <tr>
                                    <td>
                                        <span class="patient-name"><?= htmlspecialchars($a['patient_name'] ?? 'Unknown') ?></span>
                                        <?php if (!empty($a['reason'])): ?>
                                        <br><small style="color:var(--brown-light);font-size:.72rem"><?= htmlspecialchars(substr($a['reason'],0,32)) ?><?= strlen($a['reason'])>32?'…':'' ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $a['appointment_date'] ? date('M j, Y', strtotime($a['appointment_date'])) : '—' ?></td>
                                    <td><?= $a['appointment_time'] ? date('g:i A', strtotime($a['appointment_time'])) : '—' ?></td>
                                    <td><?= statusBadge($a['status'] ?? 'Pending') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                            <div class="empty-state">No appointments found.</div>
                        <?php endif; ?>
                    </div>

                    <!-- Activity Log -->
                    <div class="panel">
                        <div class="panel-header">
                            <h3>Recent Activity</h3>
                            <a href="activity.php">View all →</a>
                        </div>
                        <?php if (!empty($activity_logs)): ?>
                            <?php foreach ($activity_logs as $log): ?>
                            <div class="activity-item">
                                <div class="activity-dot"></div>
                                <div class="activity-text">
                                    <strong><?= htmlspecialchars($log['action']) ?></strong>
                                    <span><?= htmlspecialchars($log['description'] ?? '') ?></span>
                                </div>
                                <div class="activity-time"><?= date('M j, g:i A', strtotime($log['created_at'])) ?></div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">No activity recorded yet.</div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('open');
        document.getElementById('overlay').classList.toggle('open');
    }
    </script>
    </body>
    </html>