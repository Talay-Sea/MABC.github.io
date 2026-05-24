<?php
require_once 'includes/db.php';
$page_title = "Home";

/* Fetch announcements */
$announcements = [];

$result = $conn->query("
    SELECT * 
    FROM announcements 
    WHERE is_active = 1 
    ORDER BY is_urgent DESC, created_at DESC 
    LIMIT 3
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $announcements[] = $row;
    }
}

require_once 'includes/header.php';
?>

<!-- HERO -->
<section class="hero">

    <div class="hero-logo-wrap">
        <img src="/miraflor/images/logo.png" alt="Milaflor Logo" class="hero-logo-img">
    </div>

    <h1>Milaflor Animal Bite Clinic</h1>
    <p class="hero-sub">"Keeping families safe with gentle, reliable care."</p>

</section>

<!-- ANNOUNCEMENTS -->
<section class="announcements-section">
    <div class="announcements-inner">

        <div class="announcements-header">
            <h2 class="section-title">Announcements</h2>
        </div>

        <div class="announcements-grid">

            <?php if (!empty($announcements)): ?>
                <?php foreach ($announcements as $ann): ?>
                    <div class="announcement-card <?= $ann['is_urgent'] ? 'urgent' : '' ?>">
                        <h3><?= htmlspecialchars($ann['title']) ?></h3>
                        <p><?= htmlspecialchars($ann['content']) ?></p>
                        <div class="announcement-date">
                            <?= date('F j, Y', strtotime($ann['created_at'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="announcement-card">
                    <h3>No Announcements</h3>
                    <p>There are currently no updates available.</p>
                </div>
            <?php endif; ?>

        </div>
    </div>
</section>

<!-- QUICK ACTIONS -->
<section class="quick-actions">
    <div class="quick-actions-inner">

        <h2 class="section-title">Quick Actions</h2>

        <div class="actions-grid">

            <a href="appointment.php" class="action-card">
                <h3>Book Appointment</h3>
                <p>Schedule your visit for treatment or consultation.</p>
            </a>

            <a href="track.php" class="action-card">
                <h3>Track Vaccination</h3>
                <p>Check your vaccination schedule and records.</p>
            </a>

            <a href="contact.php" class="action-card">
                <h3>Contact Us</h3>
                <p>Reach our clinic for assistance anytime.</p>
            </a>

        </div>

    </div>
</section>

<?php require_once 'includes/footer.php'; ?>