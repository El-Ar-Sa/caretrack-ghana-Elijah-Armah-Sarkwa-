<?php
require_once '../../config/db.php';
require_once '../../includes/header.php';
requireRole(['CMHO']);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Generate a unique Patient Number e.g. PT-2026-4821
        $patientNumber = 'PT-' . date('Y') . '-' . rand(1000, 9999);
        $consent = isset($_POST['consent_contact']) ? 1 : 0;

        // 1. Insert Patient
        $stmt = $pdo->prepare("
            INSERT INTO patients (facility_id, assigned_cmho_id, patient_number, full_name, sex, date_of_birth, address, phone, consent_contact)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['facility_id'],
            $_SESSION['user_id'],
            $patientNumber,
            trim($_POST['full_name']),
            $_POST['sex'],
            $_POST['date_of_birth'],
            trim($_POST['address']),
            trim($_POST['phone']),
            $consent
        ]);
        $patientId = (int)$pdo->lastInsertId();

        // 2. Insert Primary Caregiver
        $stmtCg = $pdo->prepare("
            INSERT INTO caregivers (patient_id, name, relationship, phone, email, is_primary)
            VALUES (?, ?, ?, ?, ?, 1)
        ");
        $stmtCg->execute([
            $patientId,
            trim($_POST['cg_name']),
            trim($_POST['cg_relationship']),
            trim($_POST['cg_phone']),
            trim($_POST['cg_email']) ?: null
        ]);

        // 3. Insert Initial Diagnosis
        $stmtDiag = $pdo->prepare("
            INSERT INTO diagnoses (patient_id, recorded_by, condition_category, condition_name, onset_date, notes)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmtDiag->execute([
            $patientId,
            $_SESSION['user_id'],
            $_POST['condition_category'],
            trim($_POST['condition_name']),
            $_POST['onset_date'] ?: null,
            trim($_POST['diag_notes'])
        ]);

        // 4. Audit Log (Act 843)
        logAudit($pdo, $_SESSION['user_id'], 'REGISTER_PATIENT', 'patients', $patientId);

        $pdo->commit();
        header("Location: index.php?registered=1");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error registering patient: " . $e->getMessage();
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Register Special-Attention Patient</h4>
    <a href="index.php" class="btn btn-outline-secondary btn-sm">Back to List</a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" class="card border-0 shadow-sm p-4 mb-5">
    <!-- Section 1: Patient Demographics -->
    <h6 class="text-success border-bottom pb-2 mb-3">1. Patient Demographics</h6>
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <label class="form-label">Full Name *</label>
            <input type="text" name="full_name" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Sex *</label>
            <select name="sex" class="form-select" required>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Date of Birth *</label>
            <input type="date" name="date_of_birth" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Patient Phone (Optional)</label>
            <input type="text" name="phone" class="form-control" placeholder="e.g., 0244000000">
        </div>
        <div class="col-md-8">
            <label class="form-label">Community / Residential Address *</label>
            <input type="text" name="address" class="form-control" required placeholder="e.g., Abura, House No. B14">
        </div>
    </div>

    <!-- Section 2: Primary Caregiver & Consent -->
    <h6 class="text-success border-bottom pb-2 mb-3">2. Primary Caregiver & Contact Consent (Act 843)</h6>
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <label class="form-label">Caregiver Full Name *</label>
            <input type="text" name="cg_name" class="form-control" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Relationship *</label>
            <input type="text" name="cg_relationship" class="form-control" required placeholder="e.g., Mother, Spouse">
        </div>
        <div class="col-md-3">
            <label class="form-label">Caregiver Phone *</label>
            <input type="text" name="cg_phone" class="form-control" required>
        </div>
        <div class="col-md-2">
            <label class="form-label">Email (Optional)</label>
            <input type="email" name="cg_email" class="form-control">
        </div>
        <div class="col-12">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="consent_contact" id="consentCheck" checked>
                <label class="form-check-label" for="consentCheck">
                    Patient/Caregiver consents to receive discreet SMS/email appointment reminders (no diagnosis disclosed).
                </label>
            </div>
        </div>
    </div>

    <!-- Section 3: Clinical Diagnosis -->
    <h6 class="text-success border-bottom pb-2 mb-3">3. Primary Clinical Diagnosis</h6>
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <label class="form-label">Condition Category *</label>
            <select name="condition_category" class="form-select" required>
                <option value="Epilepsy">Epilepsy</option>
                <option value="Psychiatric">Psychiatric Condition</option>
                <option value="Comorbid">Comorbid (Both)</option>
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label">Specific Condition / Diagnosis *</label>
            <input type="text" name="condition_name" class="form-control" required placeholder="e.g., Generalized Tonic-Clonic Epilepsy, Schizophrenia">
        </div>
        <div class="col-md-3">
            <label class="form-label">Approximate Onset Date</label>
            <input type="date" name="onset_date" class="form-control">
        </div>
        <div class="col-12">
            <label class="form-label">Initial Clinical Notes</label>
            <textarea name="diag_notes" class="form-control" rows="2"></textarea>
        </div>
    </div>

    <div>
        <button type="submit" class="btn btn-success px-4">Save Patient Record</button>
    </div>
</form>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>