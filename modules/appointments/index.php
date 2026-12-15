<?php
require_once '../../config/db.php';
require_once '../../includes/header.php';
requireRole(['CMHO', 'Specialist']);

$msg = '';
$alertType = 'success';

// Handle Form Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Schedule New Appointment + Queue Discreet Reminder (FR18, FR19, NFR2)
    if ($action === 'schedule') {
        $patientId = (int)$_POST['patient_id'];
        $scheduledAt = $_POST['scheduled_at'];
        $type = $_POST['type'];
        $notes = trim($_POST['notes']);

        $pdo->beginTransaction();

        $stmt = $pdo->prepare("
            INSERT INTO appointments (patient_id, facility_id, clinician_id, scheduled_at, type, status, notes)
            VALUES (?, ?, ?, ?, ?, 'Scheduled', ?)
        ");
        $stmt->execute([$patientId, $_SESSION['facility_id'], $_SESSION['user_id'], $scheduledAt, $type, $notes]);
        $apptId = (int)$pdo->lastInsertId();

        // Check if patient consented to reminders & fetch primary caregiver contact
        $pStmt = $pdo->prepare("
            SELECT p.consent_contact, c.phone, c.email 
            FROM patients p
            LEFT JOIN caregivers c ON p.patient_id = c.patient_id AND c.is_primary = 1
            WHERE p.patient_id = ?
        ");
        $pStmt->execute([$patientId]);
        $contact = $pStmt->fetch();

        if ($contact && $contact['consent_contact'] == 1 && !empty($contact['phone'])) {
            // Queue reminder 24 hours before appointment (discreet: no diagnosis stored/sent)
            $sendAt = date('Y-m-d H:i:s', strtotime($scheduledAt . ' -1 day'));
            $remStmt = $pdo->prepare("
                INSERT INTO reminders (appointment_id, channel, recipient, send_at, delivery_status)
                VALUES (?, 'SMS', ?, ?, 'Sent')
            ");
            $remStmt->execute([$apptId, $contact['phone'], $sendAt]);
            $msg = "Appointment scheduled & discreet SMS reminder queued for caregiver (" . htmlspecialchars($contact['phone']) . ").";
        } else {
            $msg = "Appointment scheduled (no SMS queued because consent was not given or no phone number on file).";
        }

        logAudit($pdo, $_SESSION['user_id'], 'SCHEDULE_APPOINTMENT', 'appointments', $apptId);
        $pdo->commit();
    }

    // 2. Mark Attendance: Attended or Missed + Automatic Risk Flagging (FR20, FR23)
    if ($action === 'mark_status') {
        $apptId = (int)$_POST['appointment_id'];
        $newStatus = $_POST['status']; // 'Attended' or 'Missed'

        $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");
        $stmt->execute([$newStatus, $apptId]);

        // Fetch patient_id for this appointment
        $pQuery = $pdo->prepare("SELECT patient_id FROM appointments WHERE appointment_id = ?");
        $pQuery->execute([$apptId]);
        $patientId = (int)$pQuery->fetchColumn();

        logAudit($pdo, $_SESSION['user_id'], 'MARK_APPOINTMENT_' . strtoupper($newStatus), 'appointments', $apptId);

        // AUTOMATIC RISK FLAGGING RULE (Section 3.6: 2 consecutive missed appointments)
        if ($newStatus === 'Missed' && $patientId > 0) {
            $recentStmt = $pdo->prepare("
                SELECT status FROM appointments 
                WHERE patient_id = ? AND status IN ('Attended', 'Missed')
                ORDER BY scheduled_at DESC, appointment_id DESC
                LIMIT 2
            ");
            $recentStmt->execute([$patientId]);
            $lastTwo = $recentStmt->fetchAll(PDO::FETCH_COLUMN);

            if (count($lastTwo) === 2 && $lastTwo[0] === 'Missed' && $lastTwo[1] === 'Missed') {
                // Check if an active automatic flag already exists so we don't duplicate it
                $chk = $pdo->prepare("
                    SELECT COUNT(*) FROM risk_flags 
                    WHERE patient_id = ? AND status = 'Active' AND reason_category = 'Consecutive Missed Appointments'
                ");
                $chk->execute([$patientId]);

                if ((int)$chk->fetchColumn() === 0) {
                    $flagStmt = $pdo->prepare("
                        INSERT INTO risk_flags (patient_id, set_by, flag_type, reason_category, status)
                        VALUES (?, NULL, 'Automatic', 'Consecutive Missed Appointments', 'Active')
                    ");
                    $flagStmt->execute([$patientId]);
                    logAudit($pdo, null, 'AUTO_RISK_FLAG_TRIGGERED', 'patients', $patientId);

                    $msg = "Appointment marked Missed. AUTOMATIC ALERT: Patient has 2 consecutive misses and has been flagged as HIGH-RISK!";
                    $alertType = 'danger';
                } else {
                    $msg = "Appointment marked as Missed.";
                }
            } else {
                $msg = "Appointment marked as Missed (1st miss recorded).";
                $alertType = 'warning';
            }
        } else {
            $msg = "Appointment marked as Attended.";
        }
    }

    // 3. Simulate Two-Way Caregiver Confirmation (FR21)
    if ($action === 'confirm_reminder') {
        $remId = (int)$_POST['reminder_id'];
        $pdo->prepare("UPDATE reminders SET delivery_status = 'Confirmed' WHERE reminder_id = ?")->execute([$remId]);
        $msg = "Caregiver reply recorded: Attendance Confirmed.";
    }
}

// Fetch Active Patients for Dropdown
$patients = $pdo->query("SELECT patient_id, patient_number, full_name FROM patients WHERE status = 'Active' ORDER BY full_name ASC")->fetchAll();

// Fetch Appointments List with Latest Reminder Status
$appointments = $pdo->query("
    SELECT a.*, p.full_name AS patient_name, p.patient_number,
           r.reminder_id, r.channel, r.recipient, r.delivery_status
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    LEFT JOIN reminders r ON a.appointment_id = r.appointment_id
    ORDER BY a.scheduled_at DESC
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Appointments & Discreet Reminders</h4>
    <button class="btn btn-success" data-bs-toggle="collapse" data-bs-target="#scheduleBox">+ Schedule Appointment</button>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $alertType ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- Schedule Appointment Form -->
<div class="collapse show mb-4" id="scheduleBox">
    <div class="card border-0 shadow-sm p-4">
        <h6 class="text-success border-bottom pb-2 mb-3">Book Follow-Up Encounter</h6>
        <form method="POST" class="row g-3">
            <input type="hidden" name="action" value="schedule">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Select Patient *</label>
                <select name="patient_id" class="form-select form-select-sm" required>
                    <option value="">-- Choose Patient --</option>
                    <?php foreach ($patients as $p): ?>
                        <option value="<?= $p['patient_id'] ?>">
                            <?= htmlspecialchars($p['full_name']) ?> (<?= htmlspecialchars($p['patient_number']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Date & Time *</label>
                <input type="datetime-local" name="scheduled_at" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Visit Type *</label>
                <select name="type" class="form-select form-select-sm" required>
                    <option value="Routine Review">Routine Review</option>
                    <option value="Medication Refill">Medication Refill</option>
                    <option value="Post-Referral Follow-Up">Post-Referral Follow-Up</option>
                    <option value="Crisis Outreach">Crisis Outreach</option>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-success btn-sm w-100">Book & Queue SMS</button>
            </div>
            <div class="col-12">
                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional visit notes (e.g., Check Carbamazepine supply)">
            </div>
        </form>
        <small class="text-muted mt-2 d-block">
            <strong>Privacy Guard (NFR2):</strong> Outgoing SMS reads: <em>"Hello, reminder of your upcoming clinic visit at <?= htmlspecialchars($_SESSION['facility_name']) ?>. Reply YES to confirm."</em> (No diagnosis included).
        </small>
    </div>
</div>

<!-- Appointments Table -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Date & Time</th>
                    <th>Patient</th>
                    <th>Visit Type</th>
                    <th>Reminder Status (Act 843)</th>
                    <th>Attendance</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($appointments)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No appointments scheduled yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($appointments as $a): ?>
                        <?php
                        $badge = match($a['status']) {
                            'Attended' => 'bg-success',
                            'Missed' => 'bg-danger',
                            'Cancelled' => 'bg-secondary',
                            default => 'bg-primary'
                        };
                        ?>
                        <tr>
                            <td class="fw-semibold"><?= date('Y-m-d H:i', strtotime($a['scheduled_at'])) ?></td>
                            <td>
                                <a href="../patients/view.php?id=<?= $a['patient_id'] ?>" class="text-decoration-none fw-bold">
                                    <?= htmlspecialchars($a['patient_name']) ?>
                                </a>
                                <span class="text-muted d-block"><?= htmlspecialchars($a['patient_number']) ?></span>
                            </td>
                            <td><?= htmlspecialchars($a['type']) ?></td>
                            <td>
                                <?php if ($a['reminder_id']): ?>
                                    <span class="badge bg-info text-dark"><?= htmlspecialchars($a['channel']) ?>: <?= htmlspecialchars($a['delivery_status']) ?></span>
                                    <small class="d-block text-muted">To: <?= htmlspecialchars($a['recipient']) ?></small>
                                    <?php if ($a['delivery_status'] === 'Sent'): ?>
                                        <form method="POST" class="mt-1">
                                            <input type="hidden" name="action" value="confirm_reminder">
                                            <input type="hidden" name="reminder_id" value="<?= $a['reminder_id'] ?>">
                                            <button type="submit" class="btn btn-xs btn-outline-success py-0" style="font-size: 0.75rem;">Simulate Caregiver Reply (YES)</button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">No SMS (No Consent)</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($a['status']) ?></span></td>
                            <td>
                                <?php if ($a['status'] === 'Scheduled'): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="mark_status">
                                        <input type="hidden" name="appointment_id" value="<?= $a['appointment_id'] ?>">
                                        <button type="submit" name="status" value="Attended" class="btn btn-sm btn-outline-success">Attended</button>
                                        <button type="submit" name="status" value="Missed" class="btn btn-sm btn-outline-danger">Missed</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">Recorded</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>