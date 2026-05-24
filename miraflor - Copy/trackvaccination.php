<?php
$page_title = 'Track Vaccination';
$current_page = basename($_SERVER['PHP_SELF'] ?? '', '.php');

// DB connection
$host = 'localhost';
$db   = 'milaflor_db';
$user = 'root';
$pass = '';

$appointment = null;
$schedules   = [];
$error       = '';
$ref         = trim($_GET['ref'] ?? '');

if ($ref !== '') {
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        $stmt = $pdo->prepare("SELECT a.* FROM appointments a WHERE a.reference_number = ? LIMIT 1");
        $stmt->execute([$ref]);
        $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($appointment) {
            $stmt2 = $pdo->prepare("SELECT * FROM vaccination_schedules WHERE patient_id = ? ORDER BY dose_number ASC");
            $stmt2->execute([$appointment['patient_id']]);
            $schedules = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $error = 'No appointment found for that reference number. Please check and try again.';
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . htmlspecialchars($e->getMessage());
    }
}

function buildTimeline($apptDate, $schedules) {
    $d0 = new DateTime($apptDate);
    $steps = [
        ['key'=>'D0',  'label'=>'D0 — First Dose',   'desc'=>'Initial rabies vaccine administered on your first visit.',         'offset'=>0],
        ['key'=>'D3',  'label'=>'D3 — Second Dose',  'desc'=>'Return 3 days after the first dose.',                              'offset'=>3],
        ['key'=>'D7',  'label'=>'D7 — Third Dose',   'desc'=>'Return 7 days after the first dose.',                              'offset'=>7],
        ['key'=>'OBS', 'label'=>'Observation Day',   'desc'=>'Monitor the animal closely for any signs of rabies (10–14 days).', 'offset'=>14],
        ['key'=>'D28', 'label'=>'D28 — Final Dose',  'desc'=>'Last dose — full treatment course completed.',                     'offset'=>28],
    ];
    $byDose = [];
    foreach ($schedules as $s) { $byDose[(int)$s['dose_number']] = $s; }
    $doseMap = [1=>'D0', 2=>'D3', 3=>'D7', 4=>'OBS', 5=>'D28'];
    foreach ($steps as &$step) {
        $doseNum = array_search($step['key'], $doseMap);
        $sched   = ($doseNum !== false) ? ($byDose[$doseNum] ?? null) : null;
        if ($sched && $sched['scheduled_date']) {
            $step['scheduled'] = $sched['scheduled_date'];
        } else {
            $dt = clone $d0;
            $dt->modify('+' . $step['offset'] . ' days');
            $step['scheduled'] = $dt->format('Y-m-d');
        }
        $step['given']   = $sched['given_date']  ?? null;
        $step['status']  = $sched['status']       ?? 'Pending';
        $step['notes']   = $sched['notes']        ?? '';
        $step['vaccine'] = $sched['vaccine_type'] ?? '';
    }
    return $steps;
}

$timeline   = [];
$doneCount  = 0;
$totalSteps = 5;
if ($appointment) {
    $timeline  = buildTimeline($appointment['appointment_date'], $schedules);
    $doneCount = count(array_filter($timeline, fn($s) => in_array($s['status'], ['Given','Completed'])));
}
$today = new DateTime();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<style>
.track-hero {
    background: #2b1a0e;
    padding: 3.5rem 1rem 3rem;
    text-align: center;
}
.track-hero h1 {
    font-family: 'Playfair Display', serif;
    font-size: clamp(2rem, 5vw, 2.8rem);
    font-weight: 900;
    color: #F5C842;
    margin-bottom: .5rem;
}
.track-hero p {
    font-family: 'Source Serif 4', serif;
    font-style: italic;
    color: #c8b89a;
    font-size: 1rem;
}
.track-body {
    background: #f5f0e8;
    min-height: 60vh;
    padding: 3rem 1rem 5rem;
}
.track-container {
    max-width: 700px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}
.search-card {
    background: #fff;
    border: 1px solid #e2d9c8;
    border-radius: 16px;
    padding: 1.75rem;
    box-shadow: 0 2px 12px rgba(43,26,14,.06);
}
.search-card h2 {
    font-family: 'Playfair Display', serif;
    font-size: 1.3rem;
    color: #2b1a0e;
    margin-bottom: .3rem;
}
.search-card p {
    font-size: 13.5px;
    color: #7a6a55;
    margin-bottom: 1.1rem;
}
.search-row { display: flex; gap: 10px; }
.search-row input {
    flex: 1;
    font-family: 'DM Sans', sans-serif;
    font-size: 15px;
    padding: 11px 16px;
    border: 1.5px solid #ddd3be;
    border-radius: 10px;
    background: #faf7f2;
    color: #2b1a0e;
    outline: none;
    transition: border-color .2s, box-shadow .2s;
    letter-spacing: .04em;
}
.search-row input:focus { border-color: #F5C842; box-shadow: 0 0 0 3px rgba(245,200,66,.18); }
.search-row input::placeholder { color: #b0a08a; }
.btn-track {
    background: #F5C842;
    color: #2b1a0e;
    border: none;
    border-radius: 10px;
    padding: 11px 26px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: background .2s, transform .1s;
    white-space: nowrap;
}
.btn-track:hover  { background: #e8b820; }
.btn-track:active { transform: scale(.97); }
.tv-error {
    background: #fee2e2;
    border: 1px solid #fca5a5;
    border-radius: 12px;
    padding: 1rem 1.25rem;
    font-size: 14px;
    color: #991b1b;
    display: flex;
    align-items: center;
    gap: 10px;
    font-family: 'DM Sans', sans-serif;
}
.patient-card {
    background: #fff;
    border: 1px solid #e2d9c8;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(43,26,14,.06);
}
.patient-header {
    background: #2b1a0e;
    padding: 1.1rem 1.5rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
.patient-name { font-family: 'Playfair Display', serif; font-size: 1.15rem; font-weight: 700; color: #F5C842; }
.ref-tag {
    font-family: 'DM Sans', sans-serif;
    font-size: 12px;
    background: rgba(245,200,66,.15);
    color: #F5C842;
    border: 1px solid rgba(245,200,66,.3);
    border-radius: 6px;
    padding: 3px 12px;
    letter-spacing: .06em;
}
.patient-meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); }
.meta-cell { padding: .85rem 1.4rem; border-right: 1px solid #f0e8d8; border-bottom: 1px solid #f0e8d8; }
.meta-cell:last-child { border-right: none; }
.meta-key { font-size: 10.5px; text-transform: uppercase; letter-spacing: .08em; color: #a08060; margin-bottom: 3px; font-family: 'DM Sans', sans-serif; }
.meta-val { font-size: 14px; font-weight: 600; color: #2b1a0e; font-family: 'DM Sans', sans-serif; }
.progress-card {
    background: #fff;
    border: 1px solid #e2d9c8;
    border-radius: 16px;
    padding: 1.1rem 1.5rem;
    box-shadow: 0 2px 12px rgba(43,26,14,.06);
}
.progress-header { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: .6rem; }
.progress-label { font-size: 13px; font-weight: 600; color: #2b1a0e; font-family: 'DM Sans', sans-serif; }
.progress-count { font-size: 13px; color: #7a6a55; font-family: 'DM Sans', sans-serif; }
.progress-track { height: 9px; background: #f0e8d8; border-radius: 99px; overflow: hidden; }
.progress-fill  { height: 100%; background: #F5C842; border-radius: 99px; transition: width .6s ease; }
.timeline-card {
    background: #fff;
    border: 1px solid #e2d9c8;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(43,26,14,.06);
}
.timeline-head {
    padding: .9rem 1.5rem;
    border-bottom: 1px solid #f0e8d8;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: .1em;
    text-transform: uppercase;
    color: #a08060;
    font-family: 'DM Sans', sans-serif;
}
.dose-row { display: flex; border-bottom: 1px solid #f7f2ea; transition: background .15s; }
.dose-row:last-child { border-bottom: none; }
.dose-row:hover { background: #faf7f0; }
.dose-line-col {
    width: 58px;
    min-width: 58px;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 1.1rem 0 0;
    position: relative;
}
.dose-line-col::after {
    content: '';
    position: absolute;
    left: 50%;
    top: 48px;
    bottom: -1px;
    width: 2px;
    background: #f0e8d8;
    transform: translateX(-50%);
}
.dose-row:last-child .dose-line-col::after { display: none; }
.dose-dot {
    width: 30px; height: 30px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 11px; font-weight: 700;
    font-family: 'DM Sans', sans-serif;
    position: relative; z-index: 1; flex-shrink: 0;
}
.dot-done    { background: #2b1a0e; color: #F5C842; }
.dot-pending { background: #f0e8d8; color: #a08060; }
.dot-missed  { background: #fee2e2; color: #991b1b; border: 1.5px solid #fca5a5; }
.dot-obs     { background: #ede9fe; color: #5b21b6; }
.dose-body   { flex: 1; padding: 1rem 1.5rem 1rem .6rem; }
.dose-top    { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; flex-wrap: wrap; margin-bottom: 3px; }
.dose-name   { font-family: 'Playfair Display', serif; font-size: 1rem; font-weight: 700; color: #2b1a0e; }
.dose-desc   { font-size: 13px; color: #7a6a55; margin-bottom: .55rem; line-height: 1.5; font-family: 'DM Sans', sans-serif; }
.dates-row   { display: flex; gap: .6rem; flex-wrap: wrap; margin-bottom: 4px; }
.date-chip   { font-size: 12px; padding: 3px 11px; border-radius: 99px; font-weight: 500; font-family: 'DM Sans', sans-serif; white-space: nowrap; }
.chip-scheduled { background: #f5f0e8; color: #7a6a55; border: 1px solid #e2d9c8; }
.chip-given     { background: #d4edda; color: #155724; }
.chip-missed    { background: #fee2e2; color: #991b1b; }
.chip-overdue   { background: #fef3c7; color: #b45309; }
.vaccine-note   { font-size: 12px; color: #a08060; font-family: 'DM Sans', sans-serif; margin-top: 3px; }
.sched-note     { font-size: 12px; color: #7a6a55; font-style: italic; margin-top: 4px; font-family: 'DM Sans', sans-serif; }
.status-badge {
    font-size: 11px; font-weight: 700; letter-spacing: .05em;
    padding: 2px 10px; border-radius: 99px; text-transform: uppercase;
    font-family: 'DM Sans', sans-serif; white-space: nowrap;
}
.badge-given, .badge-completed { background: #d4edda; color: #155724; }
.badge-pending { background: #fef3c7; color: #b45309; }
.badge-missed  { background: #fee2e2; color: #991b1b; }
.badge-obs     { background: #ede9fe; color: #5b21b6; }
.help-note {
    text-align: center; font-size: 13.5px; color: #7a6a55;
    background: #fff; border: 1px solid #e2d9c8; border-radius: 12px;
    padding: 1.25rem 1.5rem; line-height: 1.75; font-family: 'DM Sans', sans-serif;
}
.help-note strong { color: #2b1a0e; }
@media (max-width: 500px) {
    .search-row { flex-direction: column; }
    .btn-track  { width: 100%; }
    .patient-meta { grid-template-columns: 1fr 1fr; }
    .meta-cell:nth-child(2n)  { border-right: none; }
    .meta-cell:nth-child(n+3) { border-top: 1px solid #f0e8d8; }
}
</style>

<section class="track-hero">
    <h1>Track Your Vaccination</h1>
    <p>Enter your reference number to view your rabies treatment schedule and progress.</p>
</section>

<section class="track-body">
<div class="track-container">

    <div class="search-card">
        <h2>Find Your Record</h2>
        <p>Your reference number was provided after submitting the Book Appointment form.</p>
        <form method="GET" class="search-row">
            <input
                type="text"
                name="ref"
                placeholder="e.g. REF-20250523-001"
                value="<?= htmlspecialchars($ref) ?>"
                autocomplete="off"
                spellcheck="false"
            >
            <button type="submit" class="btn-track">Track</button>
        </form>
    </div>

    <?php if ($error): ?>
    <div class="tv-error">
        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="12" cy="12" r="10" stroke-width="1.5"/><path d="M12 8v4m0 4h.01" stroke-width="2" stroke-linecap="round"/></svg>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <?php if ($appointment):
        $allDone = ($doneCount === $totalSteps);
        $overallStatus = $allDone ? 'Completed' : ($doneCount > 0 ? 'In Progress' : 'Scheduled');
    ?>

    <div class="patient-card">
        <div class="patient-header">
            <span class="patient-name"><?= htmlspecialchars($appointment['patient_name']) ?></span>
            <span class="ref-tag"><?= htmlspecialchars($appointment['reference_number']) ?></span>
        </div>
        <div class="patient-meta">
            <div class="meta-cell">
                <div class="meta-key">Contact</div>
                <div class="meta-val"><?= htmlspecialchars($appointment['contact_number'] ?: '—') ?></div>
            </div>
            <div class="meta-cell">
                <div class="meta-key">First Visit</div>
                <div class="meta-val"><?= date('M j, Y', strtotime($appointment['appointment_date'])) ?></div>
            </div>
            <div class="meta-cell">
                <div class="meta-key">Reason</div>
                <div class="meta-val" style="font-size:13px"><?= htmlspecialchars($appointment['reason'] ?: '—') ?></div>
            </div>
            <div class="meta-cell">
                <div class="meta-key">Treatment Status</div>
                <div class="meta-val"><?= htmlspecialchars($overallStatus) ?></div>
            </div>
        </div>
    </div>

    <div class="progress-card">
        <div class="progress-header">
            <span class="progress-label">Treatment Progress</span>
            <span class="progress-count"><?= $doneCount ?> of <?= $totalSteps ?> doses completed</span>
        </div>
        <div class="progress-track">
            <div class="progress-fill" style="width:<?= $totalSteps > 0 ? round($doneCount / $totalSteps * 100) : 0 ?>%"></div>
        </div>
    </div>

    <div class="timeline-card">
        <div class="timeline-head">Vaccination Schedule</div>
        <?php foreach ($timeline as $i => $step):
            $isDone   = in_array($step['status'], ['Given','Completed']);
            $isMissed = $step['status'] === 'Missed';
            $isObs    = $step['key']    === 'OBS';
            $dotClass = $isDone    ? 'dot-done'
                      : ($isMissed ? 'dot-missed'
                      : ($isObs    ? 'dot-obs' : 'dot-pending'));
            $badgeClass = match(true) {
                $isDone   => 'badge-given',
                $isMissed => 'badge-missed',
                $isObs    => 'badge-obs',
                default   => 'badge-pending',
            };
            $isOverdue = !$isDone && !$isMissed && strtotime($step['scheduled']) < $today->getTimestamp();
        ?>
        <div class="dose-row">
            <div class="dose-line-col">
                <div class="dose-dot <?= $dotClass ?>">
                    <?php if ($isDone): ?>
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <?php elseif ($isMissed): ?>&#10005;
                    <?php else: ?><?= $i + 1 ?><?php endif; ?>
                </div>
            </div>
            <div class="dose-body">
                <div class="dose-top">
                    <span class="dose-name"><?= htmlspecialchars($step['label']) ?></span>
                    <span class="status-badge <?= $badgeClass ?>"><?= htmlspecialchars($step['status']) ?></span>
                </div>
                <p class="dose-desc"><?= htmlspecialchars($step['desc']) ?></p>
                <div class="dates-row">
                    <span class="date-chip chip-scheduled">Scheduled: <?= date('M j, Y', strtotime($step['scheduled'])) ?></span>
                    <?php if ($step['given']): ?>
                    <span class="date-chip chip-given">Given: <?= date('M j, Y', strtotime($step['given'])) ?></span>
                    <?php elseif ($isMissed): ?>
                    <span class="date-chip chip-missed">Missed</span>
                    <?php elseif ($isOverdue): ?>
                    <span class="date-chip chip-overdue">Overdue</span>
                    <?php endif; ?>
                </div>
                <?php if ($step['vaccine']): ?><p class="vaccine-note">Vaccine: <?= htmlspecialchars($step['vaccine']) ?></p><?php endif; ?>
                <?php if ($step['notes']): ?><p class="sched-note"><?= htmlspecialchars($step['notes']) ?></p><?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($appointment['notes'])): ?>
    <div class="help-note" style="text-align:left">
        <strong>Appointment Notes:</strong><br>
        <?= nl2br(htmlspecialchars($appointment['notes'])) ?>
    </div>
    <?php endif; ?>

    <?php endif; ?>

    <?php if (!$appointment && $ref === ''): ?>
    <div class="help-note">
        Your reference number was given after submitting the booking form.<br>
        It looks like <strong>REF-YYYYMMDD-XXX</strong>. Contact the clinic if you have lost it.<br><br>
        <strong>(044) 123-4567</strong> &nbsp;&bull;&nbsp; <strong>milaflorclinic@gmail.com</strong>
    </div>
    <?php endif; ?>

</div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>