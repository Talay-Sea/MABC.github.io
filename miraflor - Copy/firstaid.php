<?php
$page_title = "First Aid Guide";
require_once 'includes/db.php';
require_once 'includes/header.php';
?>

<!-- PAGE HERO -->
<section class="page-hero">
    <h1>First Aid & Rabies Awareness</h1>
    <p>Essential knowledge to protect yourself and your family</p>
</section>

<!-- CONTENT SECTION -->
<section class="about-section">
    <div class="about-inner">

        <!-- LEFT SIDE -->
        <div class="about-content">

            <div class="section-tag">Important Guide</div>
            <h2 class="section-title">What to Do After an Animal Bite</h2>
            <div class="section-divider"></div>

            <ul class="about-features">
                <li> Wash the wound immediately with soap and running water for at least 15 minutes</li>
                <li> Apply antiseptic (iodine or alcohol if available)</li>
                <li> Do NOT cover the wound tightly or apply unsafe home remedies</li>
                <li> Go immediately to the nearest animal bite treatment center</li>
            </ul>

            <div style="margin-top: 30px;">
                <a href="appointment.php" class="btn btn-primary">Get Treatment Now</a>
            </div>

        </div>

        <!-- RIGHT SIDE -->
        <div class="contact-form-wrap">

            <h3>Rabies Prevention Tips</h3>

            <ul class="contact-info-list">
                <li> Always vaccinate pets regularly</li>
                <li> Avoid stray or unknown animals</li>
                <li> Teach children safe animal handling</li>
                <li> Report animal bites immediately</li>
            </ul>

            <h3 style="margin-top: 20px;">Vaccination Importance</h3>

            <p class="contact-page-note">
                Rabies is 100% fatal once symptoms appear, but 100% preventable through timely vaccination and treatment.
            </p>

        </div>

    </div>
</section>

<!-- PUBLIC HEALTH SECTION -->
<section class="quick-actions">

    <div class="quick-actions-inner">

        <h2 class="section-title">Public Health Awareness</h2>

        <div class="actions-grid">

            <div class="action-card">
                <h3>Why Rabies is Dangerous</h3>
                <p>Rabies affects the brain and nervous system and is almost always fatal once symptoms begin.</p>
            </div>

            <div class="action-card">
                <h3>Post-Exposure Treatment</h3>
                <p>Immediate vaccination after exposure prevents the virus from spreading in the body.</p>
            </div>

            <div class="action-card">
                <h3>Clinic Treatment</h3>
                <p>We provide full rabies post-exposure prophylaxis and wound care services 24/7.</p>
            </div>

        </div>

    </div>

</section>

<?php require_once 'includes/footer.php'; ?>