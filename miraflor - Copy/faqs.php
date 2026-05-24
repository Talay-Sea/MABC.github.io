<?php
$page_title = "Frequently Asked Questions";
require_once 'includes/header.php';
?>

<!-- PAGE HERO -->
<section class="faq-hero">
    <div class="hero-content">
        <h1>Frequently Asked Questions</h1>
        <p>Find answers to common questions about booking appointments and our services</p>
    </div>
</section>

<!-- FAQ SECTION -->
<section class="faq-section">
    <div class="faq-container">
        
        <!-- SEARCH BAR -->
        <div class="faq-search">
            <input 
                type="text" 
                id="faqSearch" 
                class="search-input" 
                placeholder="Search FAQs... (e.g., 'how to book', 'payment', 'hours')"
            >
            <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <path d="m21 21-4.35-4.35"></path>
            </svg>
        </div>

        <!-- FAQ CATEGORIES -->
        <div class="faq-content">

            <!-- BOOKING & APPOINTMENTS -->
            <div class="faq-category">
                <h2 class="category-title">Booking & Appointments</h2>
                
                <div class="faq-item">
                    <button class="faq-question">
                        <span>How do I book an appointment?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Booking an appointment is easy and takes just a few minutes:</p>
                        <ol>
                            <li>Click on the <strong>"Book Appointment"</strong> button in the navigation</li>
                            <li>Fill in your personal information (name, phone, email, address)</li>
                            <li>Select your reason for visit</li>
                            <li>Choose your preferred date and time</li>
                            <li>Review and submit your booking</li>
                            <li>You'll receive a confirmation email with your appointment details</li>
                        </ol>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>Can I book an appointment for a specific time?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Yes! Since our clinic operates <strong>24/7</strong>, you can book an appointment at any time that works for you. Simply:</p>
                        <ul>
                            <li>Select your preferred date (today through 30 days in advance)</li>
                            <li>Choose your time from the available slots (displayed in 30-minute intervals)</li>
                            <li>If a time is unavailable, it means another patient has already booked that slot</li>
                        </ul>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>How far in advance can I book an appointment?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>You can book appointments up to <strong>30 days in advance</strong>. This allows you to plan ahead while ensuring optimal scheduling flexibility for our clinic.</p>
                        <p>If you need to book beyond 30 days, please <a href="#contact">contact us directly</a>.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>Can I reschedule or cancel my appointment?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Yes, you can reschedule or cancel your appointment. Please contact us as soon as possible:</p>
                        <div class="contact-box">
                            <p><strong>Phone:</strong> (02) 1234-5678</p>
                            <p><strong>Email:</strong> appointments@clinic.ph</p>
                            <p><strong>Hours:</strong> 24/7 - Always available!</p>
                        </div>
                        <p>To minimize inconvenience, we request at least <strong>2 hours notice</strong> for cancellations or rescheduling.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>What if I miss my appointment?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>If you cannot make your scheduled appointment:</p>
                        <ul>
                            <li>Please call or email us immediately to reschedule</li>
                            <li>Frequent no-shows may affect your ability to book future appointments</li>
                            <li>If you have an emergency, we can usually accommodate walk-ins at any time</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- CLINIC OPERATIONS -->
            <div class="faq-category">
                <h2 class="category-title">Clinic Operations</h2>
                
                <div class="faq-item">
                    <button class="faq-question">
                        <span>What are your clinic hours?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Our clinic is <strong>open 24 hours a day, 7 days a week, with no holidays</strong>.</p>
                        <div class="highlight-box">
                            <p>✓ Open on weekends (Saturday & Sunday)</p>
                            <p>✓ Open on holidays (New Year's, Christmas, etc.)</p>
                            <p>✓ Available anytime for emergencies</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>Do you have walk-in appointments?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Yes! Since we're open 24/7, walk-ins are always welcome. However, <strong>booking in advance is recommended</strong> to minimize wait times.</p>
                        <p>For urgent cases, we prioritize walk-in patients and can usually see you immediately.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>How long will my appointment take?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Typical appointment durations:</p>
                        <ul>
                            <li><strong>Initial Consultation:</strong> 30-45 minutes</li>
                            <li><strong>Wound Treatment:</strong> 20-30 minutes</li>
                            <li><strong>Vaccine Administration:</strong> 15-20 minutes</li>
                            <li><strong>Follow-up Appointment:</strong> 15-30 minutes</li>
                        </ul>
                        <p><em>Wait times may vary depending on clinic capacity. Please arrive 10 minutes early.</em></p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>Where is your clinic located?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Our clinic is located in Quezon City, Philippines. For specific directions and parking information, please <a href="#contact">contact us</a>.</p>
                    </div>
                </div>
            </div>

            <!-- MEDICAL QUESTIONS -->
            <div class="faq-category">
                <h2 class="category-title">Medical Questions</h2>
                
                <div class="faq-item">
                    <button class="faq-question">
                        <span>What should I do if bitten or scratched by an animal?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p><strong>Immediate first aid:</strong></p>
                        <ol>
                            <li>Wash the wound thoroughly with soap and clean water for at least 5 minutes</li>
                            <li>Apply an antiseptic (alcohol, iodine, or hydrogen peroxide)</li>
                            <li>Cover the wound with a clean bandage</li>
                            <li>Seek medical attention as soon as possible</li>
                        </ol>
                        <p><strong>Important:</strong> Even minor bites and scratches should be evaluated by a medical professional to assess rabies risk.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>Do I need a rabies vaccine after an animal bite?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Whether you need a rabies vaccine depends on several factors:</p>
                        <ul>
                            <li><strong>Type of animal:</strong> Dogs, cats, bats, and wild animals pose highest risk</li>
                            <li><strong>Wound type:</strong> Deep wounds require vaccination more urgently than minor scratches</li>
                            <li><strong>Vaccination status of the animal:</strong> If known</li>
                            <li><strong>Your prior rabies vaccination:</strong> Affects the treatment protocol</li>
                        </ul>
                        <p>Our medical team will assess your specific situation and recommend the appropriate treatment during your appointment.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>What is the rabies vaccine schedule?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>The standard rabies post-exposure prophylaxis (PEP) schedule is:</p>
                        <ul>
                            <li><strong>Day 0:</strong> First dose</li>
                            <li><strong>Day 3:</strong> Second dose</li>
                            <li><strong>Day 7:</strong> Third dose</li>
                            <li><strong>Day 14:</strong> Fourth dose (if needed)</li>
                            <li><strong>Day 28:</strong> Fifth dose (if needed)</li>
                        </ul>
                        <p>The exact schedule depends on the wound severity and your vaccination history. Our doctors will create a personalized schedule for you.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>Are there side effects from the rabies vaccine?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Most people tolerate the rabies vaccine well. Common mild side effects include:</p>
                        <ul>
                            <li>Soreness at the injection site</li>
                            <li>Mild fever</li>
                            <li>Muscle aches</li>
                            <li>Fatigue</li>
                        </ul>
                        <p>Serious side effects are rare. Our medical team will discuss all risks and benefits with you before vaccination.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>What should I bring to my appointment?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Please bring the following items to your appointment:</p>
                        <ul>
                            <li>Valid government ID</li>
                            <li>Medical history or records (if available)</li>
                            <li>Insurance card (if applicable)</li>
                            <li>List of current medications or allergies</li>
                            <li>Any relevant medical documents related to your condition</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- PAYMENT & INSURANCE -->
            <div class="faq-category">
                <h2 class="category-title">Payment & Insurance</h2>
                
                <div class="faq-item">
                    <button class="faq-question">
                        <span>What payment methods do you accept?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>We accept multiple payment methods for your convenience:</p>
                        <ul>
                            <li>Cash</li>
                            <li>Credit/Debit Cards (Visa, Mastercard, American Express)</li>
                            <li>Bank Transfers</li>
                            <li>E-wallets (GCash, PayMaya)</li>
                            <li>Health Insurance (coverage dependent on plan)</li>
                        </ul>
                        <p>Please ask our billing staff about available options during your visit.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>Do you accept insurance?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Yes, we accept most major health insurance plans. To find out if your insurance is accepted:</p>
                        <ol>
                            <li>Check your insurance card for accepted providers</li>
                            <li>Call your insurance company to verify coverage</li>
                            <li>Contact us to confirm your specific plan</li>
                        </ol>
                        <p>Coverage varies by plan and condition. We recommend verifying your benefits before your appointment.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>How much does an appointment cost?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Appointment costs vary based on the type of service:</p>
                        <ul>
                            <li><strong>Consultation:</strong> Contact us for pricing</li>
                            <li><strong>Wound Treatment:</strong> Dependent on severity</li>
                            <li><strong>Vaccine Administration:</strong> Varies by vaccine type</li>
                            <li><strong>Follow-up Visits:</strong> Usually lower than initial consultation</li>
                        </ul>
                        <p>For specific pricing, please <a href="#contact">contact us directly</a>. Insurance may cover part or all costs.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>Do you offer payment plans?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>We understand that medical costs can be substantial. Please discuss your situation with our billing department. We may be able to arrange a payment plan that works for your circumstances.</p>
                    </div>
                </div>
            </div>

            <!-- TECHNICAL & ACCOUNT -->
            <div class="faq-category">
                <h2 class="category-title">Technical & Account</h2>
                
                <div class="faq-item">
                    <button class="faq-question">
                        <span>I didn't receive my confirmation email. What should I do?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>If you don't receive a confirmation email:</p>
                        <ol>
                            <li>Check your spam or junk folder</li>
                            <li>Verify that the email address you entered is correct</li>
                            <li>Wait 10-15 minutes (emails can take time to deliver)</li>
                            <li>Contact us to confirm your booking was saved</li>
                        </ol>
                        <div class="contact-box">
                            <p><strong>Phone:</strong> (02) 1234-5678</p>
                            <p><strong>Email:</strong> appointments@clinic.ph</p>
                        </div>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>Can I view my appointment history?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>Your confirmation email contains your appointment details, including your reference ID. To access your appointment history:</p>
                        <ol>
                            <li>Keep your confirmation emails</li>
                            <li>Contact us with your name and contact number</li>
                            <li>Our staff can look up your appointment history</li>
                        </ol>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        <span>How is my personal information protected?</span>
                        <svg class="toggle-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="faq-answer">
                        <p>We take your privacy seriously. Your personal information is:</p>
                        <ul>
                            <li>Encrypted and securely stored</li>
                            <li>Protected by HIPAA and local privacy laws</li>
                            <li>Only accessible to authorized clinic staff</li>
                            <li>Never shared with third parties without your consent</li>
                        </ul>
                        <p>For more details, please review our privacy policy.</p>
                    </div>
                </div>
            </div>

            <!-- CONTACT SECTION -->
            <div class="faq-category" id="contact">
                <h2 class="category-title">Still Have Questions?</h2>
                <div class="contact-section">
                    <p>If you can't find the answer you're looking for, please don't hesitate to contact us directly:</p>
                    <div class="contact-options">
                        <div class="contact-card">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                            </svg>
                            <h3>Phone</h3>
                            <p><strong>(02) 1234-5678</strong></p>
                            <p class="small">Available 24/7</p>
                        </div>
                        <div class="contact-card">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="4" width="20" height="16" rx="2"></rect>
                                <path d="m22 7-10 5L2 7"></path>
                            </svg>
                            <h3>Email</h3>
                            <p><strong>appointments@clinic.ph</strong></p>
                            <p class="small">We'll respond within 2 hours</p>
                        </div>
                        <div class="contact-card">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                            <h3>Visit Us</h3>
                            <p><strong>Quezon City</strong></p>
                            <p class="small">24/7 - Always open</p>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<style>
/* ===== FAQ PAGE STYLES ===== */

:root {
    /* Primary Brand (Gold Clinic Theme) */
    --primary: #d4af37;
    --primary-dark: #b8902e;
    --primary-light: #f7e7b3;

    /* Secondary / Accent (Soft Cream) */
    --secondary: #f5f1e6;
    --secondary-dark: #e6dcc7;

    /* Status Colors */
    --success: #2e8b57;
    --warning: #d97706;
    --error: #dc2626;

    /* Background Colors */
    --bg-main: #faf8f3;
    --bg-card: #ffffff;
    --bg-soft: #f5f1e6;

    /* Neutral Grays (warm tone, not blue-gray) */
    --gray-50: #fafaf9;
    --gray-100: #f5f5f4;
    --gray-200: #e7e5e4;
    --gray-300: #d6d3d1;
    --gray-600: #57534e;
    --gray-700: #44403c;
    --gray-800: #292524;
    --gray-900: #1c1917;

    /* Text */
    --text-primary: #2c2a28;
    --text-secondary: #6b625a;

    /* UI */
    --border-radius: 10px;

    /* Shadows (soft clinic feel) */
    --shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.05);
    --shadow-md: 0 6px 16px rgba(0, 0, 0, 0.08);
}

/* HERO SECTION */
.faq-hero {
    background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
    color: white;
    padding: 80px 20px;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.faq-hero::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 400px;
    height: 400px;
    background: rgba(255, 255, 255, 0.1);
    border-radius: 50%;
    transform: translate(100px, -100px);
}

.hero-content {
    position: relative;
    z-index: 1;
    max-width: 700px;
    margin: 0 auto;
}

.faq-hero h1 {
    font-size: 3rem;
    font-weight: 700;
    margin-bottom: 16px;
    letter-spacing: -0.5px;
}

.faq-hero p {
    font-size: 1.2rem;
    opacity: 0.95;
    font-weight: 500;
}

/* MAIN SECTION */
.faq-section {
    padding: 60px 20px;
    background: var(--gray-50);
    min-height: calc(100vh - 200px);
}

.faq-container {
    max-width: 900px;
    margin: 0 auto;
}

/* SEARCH BAR */
.faq-search {
    position: relative;
    margin-bottom: 50px;
    display: flex;
    align-items: center;
}

.search-input {
    width: 100%;
    padding: 16px 20px 16px 50px;
    border: 2px solid var(--gray-200);
    border-radius: var(--border-radius);
    font-size: 1rem;
    transition: all 0.3s ease;
    background: white;
    box-shadow: var(--shadow-md);
}

.search-input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1), var(--shadow-md);
}

.search-icon {
    position: absolute;
    left: 18px;
    color: var(--text-secondary);
    pointer-events: none;
}

/* FAQ CATEGORIES */
.faq-category {
    margin-bottom: 60px;
}

.category-title {
    font-size: 1.8rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 30px;
    padding-bottom: 16px;
    border-bottom: 3px solid var(--primary);
    display: inline-block;
}

/* FAQ ITEMS */
.faq-item {
    background: white;
    border-radius: var(--border-radius);
    margin-bottom: 16px;
    box-shadow: var(--shadow-sm);
    overflow: hidden;
    transition: box-shadow 0.3s ease;
}

.faq-item:hover {
    box-shadow: var(--shadow-md);
}

.faq-question {
    width: 100%;
    padding: 20px;
    background: white;
    border: none;
    cursor: pointer;
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-primary);
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    transition: all 0.3s ease;
}

.faq-question:hover {
    background: var(--primary-light);
    color: var(--primary-dark);
}

.faq-question span {
    text-align: left;
    flex: 1;
}

.toggle-icon {
    color: var(--primary);
    flex-shrink: 0;
    transition: transform 0.3s ease;
}

.faq-item.active .toggle-icon {
    transform: rotate(180deg);
}

.faq-answer {
    max-height: 0;
    overflow: hidden;
    transition: max-height 0.3s ease;
}

.faq-item.active .faq-answer {
    max-height: 2000px;
}

.faq-answer {
    padding: 0 20px;
    color: var(--text-secondary);
    line-height: 1.8;
}

.faq-answer p {
    margin: 0 0 16px 0;
}

.faq-answer ol,
.faq-answer ul {
    margin: 0 0 16px 20px;
    padding: 0;
}

.faq-answer li {
    margin-bottom: 8px;
}

.faq-answer a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
}

.faq-answer a:hover {
    text-decoration: underline;
}

/* HIGHLIGHT BOXES */
.highlight-box {
    background: #ecfdf5;
    border-left: 4px solid var(--success);
    padding: 16px;
    border-radius: 4px;
    margin: 16px 0;
}

.highlight-box p {
    margin: 8px 0;
    color: #065f46;
    font-weight: 500;
}

.contact-box {
    background: #eff6ff;
    border-left: 4px solid var(--primary);
    padding: 16px;
    border-radius: 4px;
    margin: 16px 0;
}

.contact-box p {
    margin: 8px 0;
    color: var(--primary-dark);
}

/* CONTACT SECTION */
.contact-section {
    background: white;
    padding: 40px;
    border-radius: var(--border-radius);
    box-shadow: var(--shadow-md);
    text-align: center;
}

.contact-section p {
    font-size: 1.1rem;
    color: var(--text-secondary);
    margin-bottom: 32px;
}

.contact-options {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 24px;
}

.contact-card {
    padding: 24px;
    background: var(--gray-50);
    border-radius: var(--border-radius);
    border: 2px solid var(--gray-200);
    transition: all 0.3s ease;
}

.contact-card:hover {
    border-color: var(--primary);
    box-shadow: var(--shadow-md);
    transform: translateY(-4px);
}

.contact-card svg {
    color: var(--primary);
    margin-bottom: 16px;
}

.contact-card h3 {
    font-size: 1.2rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 12px;
}

.contact-card p {
    margin: 8px 0;
    color: var(--text-secondary);
}

.contact-card .small {
    font-size: 0.85rem;
    color: var(--gray-600);
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .faq-hero h1 {
        font-size: 2rem;
    }

    .faq-hero p {
        font-size: 1rem;
    }

    .category-title {
        font-size: 1.4rem;
    }

    .faq-question {
        padding: 16px;
        font-size: 0.95rem;
    }

    .faq-answer {
        padding: 0 16px;
    }

    .contact-section {
        padding: 24px;
    }

    .contact-options {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .faq-hero {
        padding: 50px 20px;
    }

    .faq-hero h1 {
        font-size: 1.6rem;
    }

    .faq-section {
        padding: 40px 20px;
    }

    .category-title {
        font-size: 1.2rem;
    }

    .faq-question span {
        font-size: 0.9rem;
    }
}

/* ANIMATION */
@keyframes slideDown {
    from {
        opacity: 0;
        max-height: 0;
    }
    to {
        opacity: 1;
        max-height: 2000px;
    }
}

.faq-item.active .faq-answer {
    animation: slideDown 0.3s ease;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const questions = document.querySelectorAll('.faq-question');
    const searchInput = document.getElementById('faqSearch');

    // ACCORDION FUNCTIONALITY
    questions.forEach(question => {
        question.addEventListener('click', function() {
            const item = this.closest('.faq-item');
            item.classList.toggle('active');
        });
    });

    // SEARCH FUNCTIONALITY
    searchInput.addEventListener('input', function(e) {
        const searchTerm = e.target.value.toLowerCase();
        const items = document.querySelectorAll('.faq-item');

        items.forEach(item => {
            const questionText = item.querySelector('.faq-question span').textContent.toLowerCase();
            const answerText = item.querySelector('.faq-answer').textContent.toLowerCase();

            if (questionText.includes(searchTerm) || answerText.includes(searchTerm)) {
                item.style.display = 'block';
                // Auto-expand matching items
                if (searchTerm.length > 2) {
                    item.classList.add('active');
                }
            } else {
                item.style.display = 'none';
            }
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>