<?php
// Determine which page is active based on current filename
$current_page = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<aside class="staff_sidebar" id="staff_sidebar">
    <div class="staff_sidebar-brand">
        <div class="staff_sidebar-logo">
            <img src="/miraflor/images/logo.png" alt="logo" style="width:48px; height:48px; object-fit:contain;">
            <span class="staff_sidebar-logo-fallback" style="display:none">M</span>
        </div>
        <div class="sidebar-title">
            <span class="t1">MILAFLOR</span>
            <span class="t2">Admin Panel</span>
        </div>  
    </div>

    <nav class="staff_sidebar-nav">
        <div class="nav-section-label">Main</div>
        <a href="staff_dashboard.php"    class="nav-item <?= $current_page === 'staff_dashboard.php'    ? 'active' : '' ?>"><span class="nav-icon">🏠</span> Dashboard</a>
        <a href="staff_patients.php"     class="nav-item <?= $current_page === 'staff_patients.php'     ? 'active' : '' ?>"><span class="nav-icon">🧑‍⚕️</span> Patients</a>
        <a href="staff_appointment.php" class="nav-item <?= $current_page === 'staff_appointment.php' ? 'active' : '' ?>"><span class="nav-icon">📅</span> Appointments</a>
        <a href="staff_inventory.php" class="nav-item <?= $current_page === 'staff_inventory.php' ? 'active' : '' ?>"><span class="nav-icon">💉</span> Inventory</a>

        <div class="nav-section-label">Content</div>
        <a href="staff_announcements.php" class="nav-item <?= $current_page === 'staff_announcements.php' ? 'active' : '' ?>"><span class="nav-icon">📢</span> Announcements</a>

        <div class="nav-section-label">System</div>
        <a href="staff_activity_log.php" class="nav-item <?= $current_page === 'staff_activity_log.php' ? 'active' : '' ?>"><span class="nav-icon">🕐</span> Activity Logs</a>
    </nav>

    <div class="staff_sidebar-footer">
        
        <a href="staff_logout.php" class="btn-logout">Sign Out</a>
    </div>
</aside>