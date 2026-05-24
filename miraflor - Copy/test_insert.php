<?php
require_once 'includes/db.php';

echo "Connected OK<br>";

// Test patients insert
$stmt = $conn->prepare("INSERT INTO patients (full_name, age, gender, address, contact_number) VALUES (?, ?, ?, ?, ?)");

if (!$stmt) {
    die("PREPARE FAILED: " . $conn->error);
}

$name    = "Test Patient";
$age     = 25;
$gender  = "Male";
$address = "Test Address";
$contact = "09123456789";

$stmt->bind_param("sisss", $name, $age, $gender, $address, $contact);

if (!$stmt->execute()) {
    die("EXECUTE FAILED: " . $stmt->error);
}

$patient_id = $stmt->insert_id;
$stmt->close();
echo "Patient inserted! ID = $patient_id <br>";

// Test appointments insert
$stmt2 = $conn->prepare("INSERT INTO appointments (patient_id, patient_name, contact_number, appointment_date, appointment_time, reason, status, notes) VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?)");

if (!$stmt2) {
    die("APPT PREPARE FAILED: " . $conn->error);
}

$appt_date = "2026-06-01";
$appt_time = "09:00:00";
$reason    = "Anti-Rabies Vaccine";
$notes     = "Test notes";

$stmt2->bind_param("issssss", $patient_id, $name, $contact, $appt_date, $appt_time, $reason, $notes);

if (!$stmt2->execute()) {
    die("APPT EXECUTE FAILED: " . $stmt2->error);
}

$appt_id = $stmt2->insert_id;
$stmt2->close();
echo "Appointment inserted! ID = $appt_id <br>";
echo "ALL DONE!";
?>