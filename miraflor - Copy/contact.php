<?php
$page_title = "Contact Us";
require_once 'includes/db.php';
require_once 'includes/header.php';
?>

<!-- PAGE HERO -->
<section class="page-hero">
    <h1>Contact Us</h1>
    <p>We are available 24/7 for emergency animal bite cases</p>
</section>

<!-- CONTACT SECTION -->
<section class="about-section">
    <div class="about-inner">

        <!-- LEFT INFO -->
        <div class="about-content">

            <div class="section-tag">Get in Touch</div>
            <h2 class="section-title">We’re Always Ready to Help</h2>
            <div class="section-divider"></div>

            <p style="margin-bottom: 20px;">
                For emergencies, walk-ins, or inquiries, you may reach us anytime.
            </p>

            <ul class="about-features">
                <li>Phone: +63 998 329 5912</li>
                <li>Location: C 912 Milaflor, Bulacan, Philippines, 3016</li>
                <li>Open 24/7 including holidays</li>
            </ul>

            <a href="tel:+639983295912" class="btn btn-primary" style="margin-top: 20px;">
                Call Now
            </a>

        </div>

        <!-- RIGHT SOCIAL / MAP -->
        <div class="contact-form-wrap">

            <h3 style="margin-bottom: 16px;">Find Us on Map</h3>

            <iframe
    src="https://www.google.com/maps?q=C%20912%20Milaflor%20Bulacan%203016&output=embed"
    width="100%"
    height="250"
    style="border:0; border-radius: 12px;"
    allowfullscreen=""
    loading="lazy">
</iframe>

            <h3 style="margin-top: 20px;">Social Media</h3>

            <a href="https://web.facebook.com/profile.php?id=61583842052276"
               target="_blank"
               class="btn btn-outline"
               style="margin-top: 10px; display: inline-block;">
                Visit Our Facebook Page
            </a>

        </div>

    </div>
</section>

<?php require_once 'includes/footer.php'; ?>