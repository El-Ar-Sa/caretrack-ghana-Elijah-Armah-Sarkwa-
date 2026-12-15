<?php
require_once '../../config/db.php';
require_once '../../includes/header.php';
requireRole(['CMHO', 'Specialist', 'Administrator']);

$patientId = (int)($_GET['id'] ?? 0);
if ($patientId <= 0) {
    header("Location: index.php");
    exit;
}

$msg = '';

// Handle form submissions on this profile page
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Add Medication (FR7)
    if ($action === 'add_medication') {
        $stmt = $pdo->prepare("
            INSERT INTO medications (patient_id, prescribed_by, drug_name, dose, frequency, start_date, adverse_reaction_notes)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $patientId,
            $_SESSION['user_id'],
            trim($_POST['drug_name']),
            trim($_POST['dose']),
            trim($_POST['frequency']),
            $_POST['start_date'],
            trim($_POST['adverse_reaction_notes']) ?: null
        ]);
        logAudit($pdo, $_SESSION['user_id'], 'ADD_MEDICATION', 'patients', $patientId);
        $msg = "Medication recorded successfully.";
    }

    // 2. Add Diagnosis (FR7)
    if ($action === 'add_diagnosis') {
        $stmt = $pdo->prepare("
            INSERT INTO diagnoses (patient_id, recorded_by, condition_category, condition_name, onset_date, notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $patientId,
            $_SESSION['user_id'],
            $_POST['condition_category'],
            trim($_POST['condition_name']),
            $_POST['onset_date'] ?: null,
            trim($_POST['notes'])
        ]);
        logAudit($pdo, $_SESSION['user_id'], 'ADD_DIAGNOSIS', 'patients', $patientId);
        $msg = "Diagnosis added successfully.";
    }

    // 3. Set Manual High-Risk Flag (FR22)
    if ($action === 'set_flag') {
        $stmt = $pdo->prepare("
            INSERT INTO risk_flags (patient_id, set_by, flag_type, reason_category, status)
            VALUES (?, ?, 'Manual', ?, 'Active')
        ");
        $stmt->execute([$patientId, $_SESSION['user_id'], $_POST['reason_category']]);
        logAudit($pdo, $_SESSION['user_id'], 'SET_RISK_FLAG', 'patients', $patientId);
        $msg = "Patient flagged as High-Risk.";
    }

    // 4. Clear High-Risk Flag with Note (FR25)
    if ($action === 'clear_flag') {
        $flagId = (int)$_POST['flag_id'];
        $stmt = $pdo->prepare("
            UPDATE risk_flags 
            SET status = 'Cleared', cleared_at = NOW(), cleared_by = ?, clearing_note = ?
            WHERE flag_id = ? AND patient_id = ?
        ");
        $stmt->execute([$_SESSION['user_id'], trim($_POST['clearing_note']), $flagId, $patientId]);
        logAudit($pdo, $_SESSION['user_id'], 'CLEAR_RISK_FLAG', 'risk_flags', $flagId);
        $msg = "High-Risk flag cleared and note logged.";
    }
}

// Fetch Patient + Facility + Assigned CMHO
$stmt = $pdo->prepare("
    SELECT p.*, f.name AS facility_name, u.full_name AS cmho_name
    FROM patients p
    JOIN facilities f ON p.facility_id = f.facility_id
    JOIN users u ON p.assigned_cmho_id = u.user_id
    WHERE p.patient_id = ?
");
$stmt->execute([$patientId]);
$patient = $stmt->fetch();

if (!$patient) {
    die("Patient not found.");
}

// Log profile view for Act 843 audit compliance (FR4)
logAudit($pdo, $_SESSION['user_id'], 'VIEW_PATIENT_PROFILE', 'patients', $patientId);

// Fetch Caregivers, Diagnoses, Medications, Active Flags, and Referrals
$caregivers = $pdo->prepare("SELECT * FROM caregivers WHERE patient_id = ?");
$caregivers->execute([$patientId]);
$caregivers = $caregivers->fetchAll();

$diagnoses = $pdo->prepare("
    SELECT d.*, u.full_name AS clinician 
    FROM diagnoses d JOIN users u ON d.recorded_by = u.user_id 
    WHERE d.patient_id = ? ORDER BY d.date_recorded DESC
");
$diagnoses->execute([$patientId]);
$diagnoses = $diagnoses->fetchAll();

$medications = $pdo->prepare("
    SELECT m.*, u.full_name AS clinician 
    FROM medications m JOIN users u ON m.prescribed_by = u.user_id 
    WHERE m.patient_id = ? ORDER BY m.start_date DESC
");
$medications->execute([$patientId]);
$medications = $medications->fetchAll();

$activeFlags = $pdo->prepare("SELECT * FROM risk_flags WHERE patient_id = ? AND status = 'Active'");
$activeFlags->execute([$patientId]);
$activeFlags = $activeFlags->fetchAll();

$referrals = $pdo->prepare("
    SELECT r.*, f1.name AS from_fac, f2.name AS to_fac 
    FROM referrals r
    JOIN facilities f1 ON r.from_facility_id = f1.facility_id
    JOIN facilities f2 ON r.to_facility_id = f2.facility_id
    WHERE r.patient_id = ? ORDER BY r.created_at DESC
");
$referrals->execute([$patientId]);
$referrals = $referrals->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0">
            <?= htmlspecialchars($patient['full_name']) ?> 
            <small class="text-muted">(<?= htmlspecialchars($patient['patient_number']) ?>)</small>
            <?php if (!empty($activeFlags)): ?>
                <span class="badge bg-danger ms-2">HIGH RISK</span>
            <?php endif; ?>
        </h4>
        <small class="text-muted">Registered at: <?= htmlspecialchars($patient['facility_name']) ?> | Assigned CMHO: <?= htmlspecialchars($patient['cmho_name']) ?></small>
    </div>
    <div>
        <?php if ($_SESSION['role_name'] === 'CMHO'): ?>
            <a href="../referrals/create.php?patient_id=<?= $patientId ?>" class="btn btn-primary btn-sm">+ Refer Patient</a>
        <?php endif; ?>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">Back to Patients</a>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- Active High-Risk Alert Banner -->
<?php foreach ($activeFlags as $flag): ?>
    <div class="alert alert-danger d-flex justify-content-between align-items-center">
        <div>
            <strong>HIGH-RISK ALERT (<?= htmlspecialchars($flag['flag_type']) ?>):</strong> 
            <?= htmlspecialchars($flag['reason_category']) ?> 
            <small class="d-block">Flagged on: <?= htmlspecialchars($flag['set_at']) ?></small>
        </div>
        <button class="btn btn-sm btn-outline-danger bg-white" data-bs-toggle="modal" data-bs-target="#clearFlagModal<?= $flag['flag_id'] ?>">
            Clear Flag
        </button>
    </div>

    <!-- Modal to Clear Flag with Clinical Note (FR25) -->
    <div class="modal fade" id="clearFlagModal<?= $flag['flag_id'] ?>" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Clear High-Risk Flag</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="clear_flag">
                    <input type="hidden" name="flag_id" value="<?= $flag['flag_id'] ?>">
                    <label class="form-label">Clinical Note / Resolution Reason *</label>
                    <textarea name="clearing_note" class="form-control" rows="3" required placeholder="e.g., Home visit conducted; patient resumed medication."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success">Confirm Clear</button>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>

<div class="row g-3 mb-4">
    <!-- Left Column: Demographics & Caregiver -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-bold">Demographics & Contact</div>
            <div class="card-body small">
                <p class="mb-1"><strong>Sex:</strong> <?= htmlspecialchars($patient['sex']) ?></p>
                <p class="mb-1"><strong>Date of Birth:</strong> <?= htmlspecialchars($patient['date_of_birth']) ?></p>
                <p class="mb-1"><strong>Address:</strong> <?= htmlspecialchars($patient['address']) ?></p>
                <p class="mb-1"><strong>Patient Phone:</strong> <?= htmlspecialchars($patient['phone'] ?: 'N/A') ?></p>
                <p class="mb-0">
                    <strong>Reminder Consent:</strong> 
                    <?= $patient['consent_contact'] ? '<span class="badge bg-success">Consented</span>' : '<span class="badge bg-secondary">No Consent</span>' ?>
                </p>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-bold">Caregiver Information</div>
            <div class="card-body small">
                <?php foreach ($caregivers as $cg): ?>
                    <p class="mb-1"><strong>Name:</strong> <?= htmlspecialchars($cg['name']) ?> (<?= htmlspecialchars($cg['relationship']) ?>)</p>
                    <p class="mb-1"><strong>Phone:</strong> <?= htmlspecialchars($cg['phone']) ?></p>
                    <p class="mb-0"><strong>Email:</strong> <?= htmlspecialchars($cg['email'] ?: 'N/A') ?></p>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Manual High-Risk Flag Box (FR22) -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold text-danger">Flag Patient as High-Risk</div>
            <div class="card-body">
                <form method="POST" class="row g-2">
                    <input type="hidden" name="action" value="set_flag">
                    <div class="col-8">
                        <select name="reason_category" class="form-select form-select-sm" required>
                            <option value="Severe Relapse Risk">Severe Relapse Risk</option>
                            <option value="Treatment-Resistant Epilepsy">Treatment-Resistant Epilepsy</option>
                            <option value="Suicidal Ideation">Suicidal Ideation</option>
                            <option value="Medication Default">Medication Default</option>
                        </select>
                    </div>
                    <div class="col-4">
                        <button type="submit" class="btn btn-danger btn-sm w-100">Flag Patient</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right Column: Diagnoses, Medications & Referrals -->
    <div class="col-md-7">
        <!-- Diagnoses -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                <span>Clinical Diagnoses</span>
                <button class="btn btn-sm btn-outline-success" data-bs-toggle="collapse" data-bs-target="#diagForm">+ Add Diagnosis</button>
            </div>
            <div class="collapse p-3 bg-light border-bottom" id="diagForm">
                <form method="POST" class="row g-2">
                    <input type="hidden" name="action" value="add_diagnosis">
                    <div class="col-md-4">
                        <select name="condition_category" class="form-select form-select-sm" required>
                            <option value="Epilepsy">Epilepsy</option>
                            <option value="Psychiatric">Psychiatric</option>
                            <option value="Comorbid">Comorbid</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <input type="text" name="condition_name" class="form-control form-control-sm" placeholder="Condition name" required>
                    </div>
                    <div class="col-md-4">
                        <input type="date" name="onset_date" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-8">
                        <input type="text" name="notes" class="form-control form-control-sm" placeholder="Clinical notes">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success btn-sm">Save Diagnosis</button>
                    </div>
                </form>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0 small">
                    <thead class="table-light"><tr><th>Category</th><th>Condition</th><th>Notes</th><th>Recorded By</th></tr></thead>
                    <tbody>
                        <?php foreach ($diagnoses as $d): ?>
                            <tr>
                                <td><span class="badge bg-info text-dark"><?= htmlspecialchars($d['condition_category']) ?></span></td>
                                <td class="fw-semibold"><?= htmlspecialchars($d['condition_name']) ?></td>
                                <td><?= htmlspecialchars($d['notes'] ?: '-') ?></td>
                                <td><?= htmlspecialchars($d['clinician']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Medications -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                <span>Medications & Adverse Reactions</span>
                <button class="btn btn-sm btn-outline-success" data-bs-toggle="collapse" data-bs-target="#medForm">+ Add Medication</button>
            </div>
            <div class="collapse p-3 bg-light border-bottom" id="medForm">
                <form method="POST" class="row g-2">
                    <input type="hidden" name="action" value="add_medication">
                    <div class="col-md-6">
                        <input type="text" name="drug_name" class="form-control form-control-sm" placeholder="Drug Name (e.g., Carbamazepine)" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="dose" class="form-control form-control-sm" placeholder="Dose (e.g., 200mg)" required>
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="frequency" class="form-control form-control-sm" placeholder="Freq (e.g., Twice daily)" required>
                    </div>
                    <div class="col-md-4">
                        <input type="date" name="start_date" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-8">
                        <input type="text" name="adverse_reaction_notes" class="form-control form-control-sm" placeholder="Any adverse drug reactions (optional)">
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-success btn-sm">Save Medication</button>
                    </div>
                </form>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0 small">
                    <thead class="table-light"><tr><th>Drug</th><th>Dose & Freq</th><th>Start Date</th><th>Adverse Reactions</th></tr></thead>
                    <tbody>
                        <?php if (empty($medications)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-2">No medications recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($medications as $m): ?>
                                <tr>
                                    <td class="fw-semibold"><?= htmlspecialchars($m['drug_name']) ?></td>
                                    <td><?= htmlspecialchars($m['dose']) ?> (<?= htmlspecialchars($m['frequency']) ?>)</td>
                                    <td><?= htmlspecialchars($m['start_date']) ?></td>
                                    <td class="text-danger"><?= htmlspecialchars($m['adverse_reaction_notes'] ?: 'None') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Referral History -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Referral History</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0 small">
                    <thead class="table-light"><tr><th>Date</th><th>From -> To</th><th>Urgency</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($referrals)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-2">No referrals created for this patient yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($referrals as $r): ?>
                                <tr>
                                    <td><?= date('Y-m-d', strtotime($r['created_at'])) ?></td>
                                    <td><?= htmlspecialchars($r['from_fac']) ?> &rarr; <?= htmlspecialchars($r['to_fac']) ?></td>
                                    <td><?= htmlspecialchars($r['urgency']) ?></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($r['status']) ?></span></td>
                                    <td><a href="../referrals/view.php?id=<?= $r['referral_id'] ?>" class="btn btn-xs btn-outline-primary py-0">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>