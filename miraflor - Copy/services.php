<?php
$page_title = "Our Services";
require_once 'includes/db.php';
require_once 'includes/header.php';
?>

<!-- PAGE HERO -->
<section class="page-hero">
    <h1>Our Services</h1>
    <p>Comprehensive animal bite treatment and rabies prevention care</p>
</section>

<!-- SERVICES INTRO -->
<section class="about-section">
    <div class="about-inner">

        <div class="about-content">

            <div class="section-tag">What We Offer</div>
            <h2 class="section-title">Complete Rabies Prevention Services</h2>
            <div class="section-divider"></div>

            <p style="color: var(--text-body); line-height: 1.8; font-size: 0.95rem;">
                Milaflor Animal Bite Clinic provides immediate, evidence-based treatment for animal bite cases.
                Our goal is to prevent rabies infection through fast response and complete vaccination care.
            </p>

            <ul class="about-features">
                <li> Immediate wound cleaning and assessment</li>
                <li> Pre-Exposure Prophylaxis (PrEP)</li>
                <li> Post-Exposure Prophylaxis (PEP)</li>
                <li> RIG (EQUINE RIG)</li>
                <li> Tetanus immunization</li>
                <li> Booster Shots</li>
                
            </ul>

        </div>

        <div class="about-logo-wrap">
    <img src="/miraflor/images/logo.png" alt="Milaflor Logo">
</div>

    </div>
</section>

<!-- SERVICES CARDS -->
<section class="quick-actions">

    <div class="quick-actions-inner">

        <h2 class="section-title">Medical Services</h2>

        <div class="actions-grid">

            <div class="action-card">
                <h3>Wound Cleaning</h3>
                <p>Proper cleaning and disinfection of animal bite wounds to prevent infection.</p>
            </div>

            <div class="action-card">
                <h3>Rabies Vaccination</h3>
                <p>Complete pre or post-exposure rabies vaccine series for full protection.</p>
            </div>

            <div class="action-card">
                <h3>Tetanus Shot</h3>
                <p>Protection against tetanus infection when required by assessment.</p>
            </div>

            <div class="action-card">
                <h3>Medical Assessment</h3>
                <p>Evaluation of bite severity and proper treatment planning.</p>
            </div>

            <div class="action-card">
                <h3>24/7 Emergency Care</h3>
                <p>Immediate treatment available any time of the day, including holidays.</p>
            </div>

            <div class="action-card">
                <h3>ERIG Vaccination</h3>
                <p>Neutralize the virus withing 2 hours.</p>
            </div>

        </div>

    </div>

</section>

<!-- IMPORTANT REMINDER -->
<section class="announcements-section">

    <div class="announcements-inner">

        <div class="announcements-header">
            <h2 class="section-title">Important Reminder</h2>
        </div>

        <div class="announcement-card urgent">
            <h3>Do Not Delay Treatment</h3>
            <p>
                Animal bite cases should be treated immediately.
                Rabies is preventable but can be fatal once symptoms appear.
                Always seek medical attention right away.
            </p>
        </div>

    </div>

</section>

<?php require_once 'includes/footer.php'; ?>