<?php
// Determine which page is active based on current filename
$current_page = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-logo">
            <img src="/miraflor/images/logo.png" alt="logo" style="width:48px; height:48px; object-fit:contain;">
            <span class="sidebar-logo-fallback" style="display:none">M</span>
        </div>
        <div class="sidebar-title">
            <span class="t1">MILAFLOR</span>
            <span class="t2">Admin Panel</span>
        </div>  
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <a href="dashboard.php"    class="nav-item <?= $current_page === 'dashboard.php'    ? 'active' : '' ?>"><span class="nav-icon">🏠</span> Dashboard</a>
        <a href="patients.php"     class="nav-item <?= $current_page === 'patients.php'     ? 'active' : '' ?>"><span class="nav-icon">🧑‍⚕️</span> Patients</a>
        <a href="admin_appointment.php" class="nav-item <?= $current_page === 'admin_appointment.php' ? 'active' : '' ?>"><span class="nav-icon">📅</span> Appointments</a>
        <a href="admin_inventory.php" class="nav-item <?= $current_page === 'admin_inventory.php' ? 'active' : '' ?>"><span class="nav-icon">💉</span> Inventory</a>

        <div class="nav-section-label">Content</div>
        <a href="admin_announcements.php" class="nav-item <?= $current_page === 'admin_announcements.php' ? 'active' : '' ?>"><span class="nav-icon">📢</span> Announcements</a>

        <div class="nav-section-label">System</div>
        <a href="admin_activity_log.php" class="nav-item <?= $current_page === 'admin_activity_log.php' ? 'active' : '' ?>"><span class="nav-icon">🕐</span> Activity Logs</a>
    </nav>

    <div class="sidebar-footer">
        
        <a href="admin_logout.php" class="btn-logout">Sign Out</a>
    </div>
</aside>