<?php
require_once '../../config/db.php';
require_once '../../includes/header.php';
requireRole(['CMHO']);

$patientId = (int)($_GET['patient_id'] ?? $_POST['patient_id'] ?? 0);

// Fetch patient details
$stmt = $pdo->prepare("SELECT * FROM patients WHERE patient_id = ?");
$stmt->execute([$patientId]);
$patient = $stmt->fetch();

if (!$patient) {
    header("Location: ../patients/index.php");
    exit;
}

// Fetch receiving facilities (exclude the CMHO's own facility)
$facStmt = $pdo->prepare("SELECT * FROM facilities WHERE facility_id != ? AND status = 'Active' ORDER BY name ASC");
$facStmt->execute([$_SESSION['facility_id']]);
$facilities = $facStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("
        INSERT INTO referrals (patient_id, from_facility_id, to_facility_id, referred_by, urgency, reason, clinical_summary, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')
    ");
    $stmt->execute([
        $patientId,
        $_SESSION['facility_id'],
        (int)$_POST['to_facility_id'],
        $_SESSION['user_id'],
        $_POST['urgency'],
        trim($_POST['reason']),
        trim($_POST['clinical_summary'])
    ]);
    $referralId = (int)$pdo->lastInsertId();

    logAudit($pdo, $_SESSION['user_id'], 'CREATE_REFERRAL', 'referrals', $referralId);
    header("Location: index.php?sent=1");
    exit;
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Create Digital Referral (GHS Closed-Loop)</h4>
    <a href="../patients/view.php?id=<?= $patientId ?>" class="btn btn-outline-secondary btn-sm">Back to Profile</a>
</div>

<div class="alert alert-light border shadow-sm mb-3">
    <strong>Referring Patient:</strong> <?= htmlspecialchars($patient['full_name']) ?> 
    (<?= htmlspecialchars($patient['patient_number']) ?>) &nbsp;|&nbsp;
    <strong>From:</strong> <?= htmlspecialchars($_SESSION['facility_name']) ?>
</div>

<form method="POST" class="card border-0 shadow-sm p-4">
    <input type="hidden" name="patient_id" value="<?= $patientId ?>">

    <div class="row g-3 mb-3">
        <div class="col-md-8">
            <label class="form-label fw-semibold">Receiving Facility *</label>
            <select name="to_facility_id" class="form-select" required>
                <option value="">-- Select Hospital / Specialist Center --</option>
                <?php foreach ($facilities as $f): ?>
                    <option value="<?= $f['facility_id'] ?>">
                        <?= htmlspecialchars($f['name']) ?> (<?= htmlspecialchars($f['level']) ?> - <?= htmlspecialchars($f['district']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label fw-semibold">Urgency Level *</label>
            <select name="urgency" class="form-select" required>
                <option value="Routine">Routine</option>
                <option value="Urgent">Urgent</option>
                <option value="Emergency">Emergency</option>
            </select>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Primary Reason for Referral *</label>
        <input type="text" name="reason" class="form-control" required placeholder="e.g., Uncontrolled seizures despite Carbamazepine; needs specialist review">
    </div>

    <div class="mb-4">
        <label class="form-label fw-semibold">Clinical Summary & Current Findings *</label>
        <textarea name="clinical_summary" class="form-control" rows="4" required placeholder="Summarize presenting symptoms, vital signs, adherence history, and interventions given at primary level..."></textarea>
    </div>

    <div>
        <button type="submit" class="btn btn-primary px-4">Submit & Route Referral</button>
    </div>
</form>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>