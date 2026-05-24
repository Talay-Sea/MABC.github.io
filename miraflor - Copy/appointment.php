<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$page_title = 'Book Appointment';
require_once 'includes/db.php';

if (!isset($conn) || $conn->connect_error) {
    die("Database connection failed: " . ($conn->connect_error ?? 'No connection object'));
}

$success    = false;
$errors     = [];
$ref_number = '';
$step = (int)($_POST['step'] ?? 1);

$data = [
    'firstname' => trim($_POST['a_firstname'] ?? ''),
    'lastname'  => trim($_POST['a_lastname']  ?? ''),
    'age'       => trim($_POST['a_age']       ?? ''),
    'sex'       => trim($_POST['a_sex']       ?? ''),
    'contact'   => trim($_POST['a_contact']   ?? ''),
    'email'     => trim($_POST['a_email']     ?? ''),
    'address'   => trim($_POST['a_address']   ?? ''),
    'service'   => trim($_POST['a_service']   ?? ''),
    'date'      => trim($_POST['a_date']      ?? ''),
    'time'      => trim($_POST['a_time']      ?? ''),
    'bitedate'  => trim($_POST['a_bitedate']  ?? ''),
    'animal'    => trim($_POST['a_animal']    ?? ''),
    'notes'     => trim($_POST['a_notes']     ?? ''),
];

function validate_step1($d) {
    $e = [];
    if ($d['firstname'] === '') $e[] = 'First name is required.';
    if ($d['lastname']  === '') $e[] = 'Last name is required.';
    if ($d['age'] === '' || (int)$d['age'] < 1 || (int)$d['age'] > 120) $e[] = 'Valid age required.';
    if ($d['sex'] === '') $e[] = 'Sex is required.';
    if ($d['contact'] === '') $e[] = 'Contact is required.';
    if ($d['address'] === '') $e[] = 'Address is required.';
    return $e;
}

function validate_step2($d) {
    $e = [];
    if (trim($d['service']) === '') $e[] = 'Please select at least one service.';
    if ($d['date'] === '') $e[] = 'Date is required.';
    if ($d['time'] === '') $e[] = 'Time is required.';
    if ($d['date'] < date('Y-m-d')) $e[] = 'Date cannot be in the past.';
    return $e;
}

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {

    if ($step === 1) {
        $errors = validate_step1($data);
        if (empty($errors)) $step = 2;

    } elseif ($step === 2) {
        if (isset($_POST['back'])) {
            $step = 1;
        } else {
            $errors = validate_step2($data);
            if (empty($errors)) $step = 3;
        }

    } elseif ($step === 3) {
        if (isset($_POST['back'])) {
            $step = 2;
        } elseif (($_POST['submit'] ?? '') === '1') {
            $errors = array_merge(validate_step1($data), validate_step2($data));
            if (empty($errors)) {
                try {
                    $full_name = $data['firstname'] . ' ' . $data['lastname'];
                    $age = (int)$data['age'];

                    $stmt = $conn->prepare("INSERT INTO patients (full_name, age, gender, address, contact_number) VALUES (?, ?, ?, ?, ?)");
                    if (!$stmt) throw new Exception("Patient prepare failed: " . $conn->error);
                    $stmt->bind_param("sisss", $data['full_name'], $data['age'], $data['sex'], $data['address'], $data['contact']);
                    if (!$stmt->execute()) throw new Exception("Patient insert failed: " . $stmt->error);
                    $patient_id = $stmt->insert_id;
                    $stmt->close();

                    $notes_full = trim(
                        ($data['animal']   ? "Animal: {$data['animal']}. "      : '') .
                        ($data['bitedate'] ? "Bite date: {$data['bitedate']}. " : '') .
                        $data['notes']
                    );

                    $stmt2 = $conn->prepare("INSERT INTO appointments (patient_id, patient_name, contact_number, appointment_date, appointment_time, reason, status, notes) VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?)");
                    if (!$stmt2) throw new Exception("Appointment prepare failed: " . $conn->error);
                    $stmt2->bind_param("issssss", $patient_id, $full_name, $data['contact'], $data['date'], $data['time'], $data['service'], $notes_full);
                    if (!$stmt2->execute()) throw new Exception("Appointment insert failed: " . $stmt2->error);
                    $appt_id = $stmt2->insert_id;
                    $stmt2->close();

                    $ref_number = 'MABC-' . str_pad($appt_id, 5, '0', STR_PAD_LEFT);
                    $success = true;
                    $step = 0;

                } catch (Exception $ex) {
                    $errors[] = "Error: " . $ex->getMessage();
                }
            }
        }
    }
}

$today = date('Y-m-d');
require_once 'includes/header.php';
?>

<!-- PAGE HERO -->
<div class="page-hero">
    <h1>Book an Appointment</h1>
    <p>Fill out the form below to request your visit at Milaflor Animal Bite Clinic.</p>
    <div class="appt-notice">For emergencies, visit the clinic directly or call <strong>0998 329 5912</strong></div>
</div>

<!-- SUCCESS MODAL -->
<?php if ($success): ?>
<div class="modal-overlay" id="successModal">
    <div class="modal-box">
        <h2 class="modal-title">Appointment Submitted!</h2>
        <p class="modal-msg">
            Thank you, <strong><?= htmlspecialchars($data['firstname']) ?></strong>!<br>
            Your appointment request has been saved. Our staff will contact you within
            <strong>24 hours</strong> to confirm your schedule.
        </p>
        <div class="ref-badge"><?= htmlspecialchars($ref_number) ?></div>
        <div class="modal-info">
            For urgent concerns: <strong>0998 329 5912</strong><br>
            C 912 Milaflor Road, Balagtas, Bulacan<br>
            Open 24/7 — Walk-ins welcome for emergencies.
        </div>
        <div class="modal-actions">
            <a href="index.php"       class="btn btn-primary">← Back to Home</a>
            <a href="appointment.php" class="btn btn-outline-brown">Book Another</a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- MAIN WRAPPER -->
<div class="appt-wrap">
  <div class="appt-card">

    <!-- STEPS BAR -->
    <?php if (!$success): ?>
    <div class="steps-bar">
        <?php
        $steps_def = ['Personal Info', 'Service & Schedule', 'Confirm & Submit'];
        foreach ($steps_def as $i => $lbl):
            $n = $i + 1;
            $is_done   = $n < $step;
            $is_active = $n === $step;
        ?>
        <div class="step-item">
            <div class="step-circle <?= $is_done ? 'done' : ($is_active ? 'active' : '') ?>">
                <?= $is_done ? '✓' : $n ?>
            </div>
            <div class="step-label <?= $is_active ? 'active' : '' ?>"><?= $lbl ?></div>
        </div>
        <?php if ($n < 3): ?>
        <div class="step-line <?= $is_done ? 'done' : '' ?>"></div>
        <?php endif; ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- STEP 1: PERSONAL INFO -->
    <?php if ($step === 1): ?>
    <form method="POST" action="appointment.php" class="form-body" novalidate>
        <input type="hidden" name="step" value="1">

        <div class="step-title">Personal Information</div>
        <div class="step-sub">Please provide your accurate personal details for our records.</div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?><div>⚠ <?= htmlspecialchars($err) ?></div><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="form-grid">
            <div class="form-group">
                <label>First Name *</label>
                <input type="text" name="a_firstname" value="<?= htmlspecialchars($data['firstname']) ?>" placeholder="Maria" required>
            </div>
            <div class="form-group">
                <label>Last Name *</label>
                <input type="text" name="a_lastname" value="<?= htmlspecialchars($data['lastname']) ?>" placeholder="Santos" required>
            </div>
            <div class="form-group">
                <label>Age *</label>
                <input type="number" name="a_age" value="<?= htmlspecialchars($data['age']) ?>" placeholder="25" min="1" max="120" required>
            </div>
            <div class="form-group">
                <label>Sex *</label>
                <select name="a_sex" required>
                    <option value="">Select...</option>
                    <option value="Male"   <?= $data['sex']==='Male'   ? 'selected' : '' ?>>Male</option>
                    <option value="Female" <?= $data['sex']==='Female' ? 'selected' : '' ?>>Female</option>
                </select>
            </div>
            <div class="form-group">
                <label>Contact Number *</label>
                <input type="tel" name="a_contact" value="<?= htmlspecialchars($data['contact']) ?>" placeholder="09XXXXXXXXX" required>
            </div>
            <div class="form-group">
                <label>Email (Optional)</label>
                <input type="email" name="a_email" value="<?= htmlspecialchars($data['email']) ?>" placeholder="yourname@email.com">
            </div>
            <div class="form-group full">
                <label>Complete Address *</label>
                <input type="text" name="a_address" value="<?= htmlspecialchars($data['address']) ?>" placeholder="Barangay, Municipality, Province" required>
            </div>
        </div>

        <div class="form-nav">
            <div></div>
            <button type="submit" class="btn btn-primary">Next: Service &amp; Schedule →</button>
        </div>
    </form>

    <!-- STEP 2: SERVICE & SCHEDULE -->
    <?php elseif ($step === 2): ?>
    <form method="POST" action="appointment.php" class="form-body" novalidate>
        <input type="hidden" name="step" value="2">
        <input type="hidden" name="a_firstname" value="<?= htmlspecialchars($data['firstname']) ?>">
        <input type="hidden" name="a_lastname"  value="<?= htmlspecialchars($data['lastname'])  ?>">
        <input type="hidden" name="a_age"       value="<?= htmlspecialchars($data['age'])       ?>">
        <input type="hidden" name="a_sex"       value="<?= htmlspecialchars($data['sex'])       ?>">
        <input type="hidden" name="a_contact"   value="<?= htmlspecialchars($data['contact'])   ?>">
        <input type="hidden" name="a_email"     value="<?= htmlspecialchars($data['email'])     ?>">
        <input type="hidden" name="a_address"   value="<?= htmlspecialchars($data['address'])   ?>">
        

        <div class="step-title">Select Service &amp; Schedule</div>
        <div class="step-sub">Choose the service you need and your preferred appointment time.</div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?><div>⚠ <?= htmlspecialchars($err) ?></div><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <label class="svc-label">Select Service * <span style="font-weight:400;color:#aaa;font-size:.7rem">(you may select multiple)</span></label>
<input type="hidden" name="a_service" id="a_service" value="<?= htmlspecialchars($data['service']) ?>">
<div class="service-select-grid">
    <?php
    $services = [
        ['Anti-Rabies Vaccine',       '₱600 / ₱480 PWD'],
        ['Anti-Tetanus',              'Per treatment'],
        ['Booster Dose',              'Follow-up dose'],
        ['ERIG Vaccine',              'Weight-based dose'],
        ['Pre-Exposure Prophylaxis',  'For high-risk individuals'],
        ['Consultation / Wound Care', 'Wound care & counseling'],
    ];
    $selected_services = array_map('trim', explode(',', $data['service']));
    foreach ($services as [$name, $note]):
        $sel = in_array($name, $selected_services) ? 'selected' : '';
    ?>
    <div class="service-opt <?= $sel ?>"
         data-name="<?= htmlspecialchars($name) ?>"
         onclick="toggleService(this)">
        <div class="svc-check">
            <div class="svc-checkbox <?= $sel ?>"></div>
        </div>
        <div class="svc-name"><?= htmlspecialchars($name) ?></div>
        <div class="svc-note"><?= htmlspecialchars($note) ?></div>
    </div>
    <?php endforeach; ?>
</div>

        <div class="form-grid">
            <div class="form-group">
                <label>Preferred Date *</label>
                <input type="date" name="a_date" value="<?= htmlspecialchars($data['date']) ?>" min="<?= $today ?>" required>
            </div>
            <div class="form-group">
                <label>Preferred Time *</label>
                <input type="time" name="a_time" value="<?= htmlspecialchars($data['time']) ?>" required>
            </div>
            <div class="form-group">
                <label>Date of Animal Bite</label>
                <input type="date" name="a_bitedate" value="<?= htmlspecialchars($data['bitedate']) ?>">
            </div>
            <div class="form-group">
                <label>Animal Type</label>
                <select name="a_animal">
                    <option value="">Select...</option>
                    <?php foreach (['Dog','Cat','Bat','Monkey','Other'] as $a): ?>
                    <option value="<?= $a ?>" <?= $data['animal']===$a ? 'selected' : '' ?>><?= $a ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full">
                <label>Additional Notes</label>
                <textarea name="a_notes" placeholder="Describe the wound, severity, or any other details..."><?= htmlspecialchars($data['notes']) ?></textarea>
            </div>
        </div>

        <div class="form-nav">
            <button type="submit" name="back" value="1" class="btn btn-outline-brown">← Back</button>
            <button type="submit" class="btn btn-primary">Next: Review &amp; Confirm →</button>
        </div>
    </form>

    <!-- STEP 3: REVIEW/CONFIRM -->
    <?php elseif ($step === 3): ?>
    <form method="POST" action="appointment.php" class="form-body" novalidate>
        <input type="hidden" name="step" value="3">
        <input type="hidden" name="submit" value="1">
        <?php foreach ($data as $key => $val): ?>
        <input type="hidden" name="a_<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars($val) ?>">
        <?php endforeach; ?>

        <div class="step-title">Review &amp; Confirm</div>
        <div class="step-sub">Please verify all information before submitting.</div>

        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?><div>⚠ <?= htmlspecialchars($err) ?></div><?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="confirm-box">
            <?php
            $fmt_date     = $data['date']     !== '' ? date('F j, Y', strtotime($data['date']))     : '—';
            $fmt_time     = $data['time']     !== '' ? date('h:i A',   strtotime($data['time']))     : '—';
            $fmt_bitedate = $data['bitedate'] !== '' ? date('F j, Y', strtotime($data['bitedate'])) : '—';
            $rows = [
                ['Full Name',      $data['firstname'] . ' ' . $data['lastname']],
                ['Age / Sex',      ($data['age'] ?: '—') . ' / ' . ($data['sex'] ?: '—')],
                ['Contact',        $data['contact'] ?: '—'],
                ['Email',          $data['email']   ?: '—'],
                ['Address',        $data['address'] ?: '—'],
                ['Service',        $data['service'] ?: '—'],
                ['Preferred Date', $fmt_date],
                ['Preferred Time', $fmt_time],
                ['Animal Type',    $data['animal']   ?: '—'],
                ['Bite Date',      $fmt_bitedate],
                ['Notes',          $data['notes']    ?: '—'],
            ];
            foreach ($rows as [$lbl, $val]):
            ?>
            <div class="confirm-row">
                <span class="confirm-label"><?= htmlspecialchars($lbl) ?></span>
                <span class="confirm-val"><?= htmlspecialchars($val)   ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="appt-disclaimer">
            By submitting, you agree that our staff will contact you to confirm your appointment.
            Appointments are not guaranteed until confirmed by the clinic.
        </div>

        <div class="form-nav">
            <button type="submit" name="back" value="1" class="btn btn-outline-brown">← Back</button>
            <button type="submit" class="btn btn-submit" id="submitBtn">
                Submit Appointment
            </button>
        </div>
    </form>

    <?php endif; ?>

  </div><!-- /.appt-card -->

  <!-- INFO STRIP -->
  <div class="appt-info-grid">
    <div class="appt-info-card"><div><strong>Operating Hours</strong><br>Open 24/7 · All Days Including Holidays</div></div>
    <div class="appt-info-card"><div><strong>Emergency Contact</strong><br><a href="tel:09983295912">0998 329 5912</a></div></div>
    <div class="appt-info-card"><div><strong>Clinic Address</strong><br>C 912 Milaflor Road, Balagtas, Bulacan</div></div>
    <div class="appt-info-card"><div><strong>Accreditation</strong><br>DOH Accredited Animal Bite Treatment Center</div></div>
  </div>
</div><!-- /.appt-wrap -->

<style>
.appt-notice {
    display: inline-flex; align-items: center; gap: 6px;
    background: rgba(192,57,43,0.2); border: 1px solid rgba(192,57,43,0.4);
    color: #ff9a9a; padding: 8px 20px; border-radius: 30px;
    font-size: 0.82rem; margin-top: 14px;
}
.appt-wrap  { max-width: 900px; margin: 40px auto 60px; padding: 0 24px; }
.appt-card  { background: #fff; border-radius: 20px; box-shadow: 0 8px 40px rgba(42,21,0,0.14); overflow: hidden; margin-bottom: 28px; }
.steps-bar { background: var(--cream-mid); padding: 20px 32px; display: flex; align-items: center; justify-content: center; border-bottom: 2px solid var(--cream-dark); }
.step-item  { display: flex; align-items: center; }
.step-circle { width:32px; height:32px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:0.82rem; font-weight:700; background:var(--cream-dark); color:#999; flex-shrink:0; transition:.3s; }
.step-circle.active { background:var(--gold-main); color:var(--brown-dark); }
.step-circle.done   { background:var(--green-badge); color:#fff; }
.step-label  { font-size:0.72rem; color:#999; margin-left:7px; white-space:nowrap; }
.step-label.active { color:var(--brown-dark); font-weight:700; }
.step-line   { flex:1; height:2px; background:var(--cream-dark); min-width:30px; max-width:80px; margin:0 6px; }
.step-line.done { background:var(--green-badge); }
.form-body  { padding: 32px; }
.step-title { font-size:1.15rem; font-weight:700; color:var(--brown-dark); margin-bottom:4px; font-family:'Playfair Display',serif; }
.step-sub   { font-size:0.85rem; color:#888; margin-bottom:24px; }
.svc-label  { font-size:0.75rem; font-weight:700; color:var(--brown-dark); letter-spacing:.5px; text-transform:uppercase; display:block; margin-bottom:10px; }
.form-grid  { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.form-group { display:flex; flex-direction:column; gap:5px; }
.form-group.full { grid-column:1/-1; }
.form-group label { font-size:0.75rem; font-weight:700; color:var(--brown-dark); letter-spacing:.5px; text-transform:uppercase; }
.form-group input,
.form-group select,
.form-group textarea { border:1.5px solid var(--cream-dark); border-radius:9px; padding:11px 13px; font-size:0.9rem; color:var(--brown-dark); background:var(--cream); font-family:'DM Sans',sans-serif; width:100%; transition:.3s; outline:none; }
.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus { border-color:var(--gold-main); box-shadow:0 0 0 3px rgba(245,197,24,.14); background:#fff; }
.form-group textarea { min-height:85px; resize:vertical; }
.service-select-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:12px; margin-bottom:24px; }
.service-opt { border:2px solid var(--cream-dark); border-radius:12px; padding:16px 10px 12px; cursor:pointer; text-align:center; transition:.3s; position:relative; background:#fff; }
.service-opt:hover    { border-color:var(--gold-main); background:#fffbe8; }
.service-opt.selected { border-color:var(--gold-main); background:#fffbe8; }
.svc-check { position:absolute; top:8px; left:10px; }
.svc-checkbox { width:16px; height:16px; border-radius:4px; border:2px solid var(--cream-dark); background:#fff; transition:.2s; }
.svc-checkbox.selected { background:var(--gold-main); border-color:var(--gold-main); background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 10 8' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1 4l3 3 5-6' stroke='%232A1500' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:center; background-size:10px; }
.svc-icon { font-size:1.5rem; margin-bottom:6px; margin-top:4px; }
.svc-name { font-size:0.8rem; font-weight:700; color:var(--brown-dark); }
.svc-note { font-size:0.7rem; color:#888; margin-top:2px; }
.confirm-box { background:var(--cream); border-radius:12px; padding:4px 20px; margin-bottom:20px; }
.confirm-row { display:flex; justify-content:space-between; align-items:flex-start; padding:10px 0; border-bottom:1px solid var(--cream-dark); font-size:0.88rem; gap:16px; }
.confirm-row:last-child { border:none; }
.confirm-label { color:#888; font-size:0.73rem; text-transform:uppercase; letter-spacing:.5px; flex-shrink:0; }
.confirm-val   { color:var(--brown-dark); font-weight:600; text-align:right; }
.appt-disclaimer { background:#FFF3CD; border-radius:10px; padding:13px 18px; font-size:0.83rem; color:#7a4a00; line-height:1.65; margin-bottom:16px; }
.form-nav { display:flex; justify-content:space-between; align-items:center; padding-top:24px; border-top:1px solid var(--cream-dark); margin-top:8px; }
.btn-outline-brown { background:transparent; border:1.5px solid var(--cream-dark); color:var(--brown-dark); padding:12px 24px; border-radius:9px; font-size:0.9rem; font-weight:600; cursor:pointer; font-family:'DM Sans',sans-serif; transition:.3s; text-decoration:none; display:inline-flex; align-items:center; }
.btn-outline-brown:hover { border-color:var(--gold-main); }
.btn-submit { background:var(--green-badge); color:#fff; padding:12px 28px; border-radius:9px; border:none; font-size:0.9rem; font-weight:700; cursor:pointer; font-family:'DM Sans',sans-serif; transition:.3s; }
.btn-submit:hover { background:#145e38; transform:translateY(-1px); }
.appt-info-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
.appt-info-card { background:#fff; border-radius:14px; padding:18px 20px; box-shadow:0 4px 20px rgba(42,21,0,0.08); border-left:4px solid var(--gold-main); display:flex; align-items:flex-start; gap:14px; font-size:0.88rem; color:var(--brown-dark); }
.appt-info-card span { font-size:1.4rem; flex-shrink:0; }
.appt-info-card a { color:var(--gold-dark); font-weight:700; text-decoration:none; }
.modal-overlay { position:fixed; inset:0; z-index:9999; background:rgba(42,21,0,0.75); display:flex; align-items:center; justify-content:center; padding:24px; animation:fadeIn .35s ease; }
@keyframes fadeIn { from{opacity:0} to{opacity:1} }
.modal-box { background:#fff; border-radius:24px; padding:44px 36px; max-width:480px; width:100%; text-align:center; box-shadow:0 24px 80px rgba(0,0,0,0.35); animation:popUp .4s cubic-bezier(.34,1.56,.64,1); }
@keyframes popUp { from{transform:translateY(40px) scale(.95);opacity:0} to{transform:translateY(0) scale(1);opacity:1} }
.modal-icon  { font-size:3.5rem; margin-bottom:12px; display:block; }
.modal-title { font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:700; color:var(--brown-dark); margin-bottom:12px; }
.modal-msg   { color:#666; font-size:0.95rem; line-height:1.75; margin-bottom:20px; }
.ref-badge   { display:inline-block; background:var(--cream); border:2px dashed var(--gold-main); border-radius:10px; padding:10px 28px; font-size:1.15rem; font-weight:700; color:var(--brown-dark); letter-spacing:.1em; margin-bottom:20px; }
.modal-info  { background:#FFF3CD; border-radius:10px; padding:14px 18px; font-size:0.83rem; color:#7a4a00; line-height:1.8; margin-bottom:24px; text-align:left; }
.modal-actions { display:flex; gap:12px; justify-content:center; flex-wrap:wrap; }
@media (max-width:700px) {
    .form-grid,.appt-info-grid { grid-template-columns:1fr; }
    .form-body { padding:20px 16px; }
    .steps-bar { padding:16px; }
    .modal-box { padding:28px 18px; }
}
</style>

<script>

function toggleService(el) {
    el.classList.toggle('selected');
    const cb = el.querySelector('.svc-checkbox');
    cb.classList.toggle('selected');
    const selected = [...document.querySelectorAll('.service-opt.selected')]
        .map(e => e.dataset.name);
    document.getElementById('a_service').value = selected.join(', ');
}

</script>

<?php require_once 'includes/footer.php'; ?>