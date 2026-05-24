<?php
$current_page = basename($_SERVER['PHP_SELF'] ?? '', '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? $page_title . ' — Milaflor Animal Bite Clinic' : 'Milaflor Animal Bite Clinic' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=Source+Serif+4:ital,wght@0,300;0,400;0,600;1,400&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/miraflor/css/header.css">
</head>
<body>

<nav class="navbar">
    <div class="nav-brand">
        <div class="nav-logo">
            <div class="nav-logo">
                <img src="/miraflor/images/logo.png" alt="Milaflor Logo">
    </div>
        </div>
        <div class="nav-text">
            <span class="nav-name">MILAFLOR</span>
            <span class="nav-sub">Animal Bite Clinic</span>
        </div>
    </div>
    <ul class="nav-links">
        <li><a href="index.php" class="<?= $current_page === 'index' ? 'active' : '' ?>">Home</a></li>
        <li><a href="about.php" class="<?= $current_page === 'about' ? 'active' : '' ?>">About</a></li>
        <li><a href="services.php" class="<?= $current_page === 'services' ? 'active' : '' ?>">Services</a></li>
        <li><a href="firstaid.php" class="<?= $current_page === 'firstaid' ? 'active' : '' ?>">First Aid</a></li>
        <li><a href="contact.php" class="<?= $current_page === 'contact' ? 'active' : '' ?>">Contact</a></li>
        <li><a href="appointment.php" class="<?= $current_page === 'appointment' ? 'active' : '' ?>">Book Appointment</a></li>
        <li><a href="trackvaccination.php" class="<?= $current_page === 'trackvaccination' ? 'active' : '' ?>">Track Vaccination</a></li>
        <li><a href="faqs.php" class="<?= $current_page === 'faqs' ? 'active' : '' ?>">FAQs</a></li>

    </ul>
    <button class="hamburger" id="hamburger" aria-label="Toggle menu">
        <span></span><span></span><span></span>
    </button>
</nav>