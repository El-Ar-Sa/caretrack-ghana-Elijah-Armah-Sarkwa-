<?php
require_once '../../config/db.php';
require_once '../../includes/header.php';
requireRole(['CMHO', 'Specialist', 'Administrator']);

$referralId = (int)($_GET['id'] ?? 0);
$msg = '';

// Handle Specialist actions (Accept, Reject, or Record Outcome)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_SESSION['role_name'] === 'Specialist') {
    $action = $_POST['action'] ?? '';

    if ($action === 'accept') {
        $stmt = $pdo->prepare("UPDATE referrals SET status = 'Accepted', responded_at = NOW() WHERE referral_id = ?");
        $stmt->execute([$referralId]);
        logAudit($pdo, $_SESSION['user_id'], 'ACCEPT_REFERRAL', 'referrals', $referralId);
        $msg = "Referral accepted. You can now record the clinical outcome after seeing the patient.";
    }

    if ($action === 'reject') {
        $stmt = $pdo->prepare("UPDATE referrals SET status = 'Rejected', rejection_reason = ?, responded_at = NOW() WHERE referral_id = ?");
        $stmt->execute([trim($_POST['rejection_reason']), $referralId]);
        logAudit($pdo, $_SESSION['user_id'], 'REJECT_REFERRAL', 'referrals', $referralId);
        $msg = "Referral rejected and reason logged.";
    }

    if ($action === 'record_outcome') {
        $pdo->beginTransaction();
        $stmtFb = $pdo->prepare("
            INSERT INTO referral_feedback (referral_id, provided_by, outcome, clinical_notes, follow_up_plan)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmtFb->execute([
            $referralId,
            $_SESSION['user_id'],
            $_POST['outcome'],
            trim($_POST['clinical_notes']),
            trim($_POST['follow_up_plan'])
        ]);

        $stmtUpd = $pdo->prepare("UPDATE referrals SET status = 'Completed', completed_at = NOW() WHERE referral_id = ?");
        $stmtUpd->execute([$referralId]);

        logAudit($pdo, $_SESSION['user_id'], 'CLOSE_REFERRAL_LOOP', 'referrals', $referralId);
        $pdo->commit();
        $msg = "Clinical outcome recorded! The referral loop is now closed and visible to the referring CMHO.";
    }
}

// Fetch referral details
$stmt = $pdo->prepare("
    SELECT r.*, p.full_name AS patient_name, p.patient_number, p.sex, p.date_of_birth,
           f1.name AS from_fac, f2.name AS to_fac, u.full_name AS cmho_name
    FROM referrals r
    JOIN patients p ON r.patient_id = p.patient_id
    JOIN facilities f1 ON r.from_facility_id = f1.facility_id
    JOIN facilities f2 ON r.to_facility_id = f2.facility_id
    JOIN users u ON r.referred_by = u.user_id
    WHERE r.referral_id = ?
");
$stmt->execute([$referralId]);
$ref = $stmt->fetch();

if (!$ref) {
    die("Referral not found.");
}

// Fetch feedback if any exists
$fbStmt = $pdo->prepare("
    SELECT rf.*, u.full_name AS specialist_name
    FROM referral_feedback rf
    JOIN users u ON rf.provided_by = u.user_id
    WHERE rf.referral_id = ?
");
$fbStmt->execute([$referralId]);
$feedbacks = $fbStmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Referral Case #<?= $ref['referral_id'] ?> — <?= htmlspecialchars($ref['patient_name']) ?></h4>
    <div>
        <a href="../patients/view.php?id=<?= $ref['patient_id'] ?>" class="btn btn-outline-info btn-sm">View Full Medical History</a>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">Back to Queue</a>
    </div>
</div>

<?php if ($msg): ?>
    <div class="alert alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<div class="row g-3">
    <!-- Left: Referral Details -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-bold d-flex justify-content-between">
                <span>Referral Summary</span>
                <span class="badge bg-primary"><?= htmlspecialchars($ref['status']) ?></span>
            </div>
            <div class="card-body">
                <p class="mb-1"><strong>Patient:</strong> <?= htmlspecialchars($ref['patient_name']) ?> (<?= htmlspecialchars($ref['patient_number']) ?>)</p>
                <p class="mb-1"><strong>From:</strong> <?= htmlspecialchars($ref['from_fac']) ?> (by <?= htmlspecialchars($ref['cmho_name']) ?>)</p>
                <p class="mb-1"><strong>To:</strong> <?= htmlspecialchars($ref['to_fac']) ?></p>
                <p class="mb-1"><strong>Urgency:</strong> <span class="badge bg-warning text-dark"><?= htmlspecialchars($ref['urgency']) ?></span></p>
                <hr>
                <p class="mb-1 fw-bold">Reason for Referral:</p>
                <p><?= htmlspecialchars($ref['reason']) ?></p>
                <p class="mb-1 fw-bold">Clinical Summary:</p>
                <p class="mb-0"><?= nl2br(htmlspecialchars($ref['clinical_summary'])) ?></p>

                <?php if ($ref['status'] === 'Rejected'): ?>
                    <div class="alert alert-danger mt-3 mb-0">
                        <strong>Rejection Reason:</strong> <?= htmlspecialchars($ref['rejection_reason']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Right: Specialist Actions & Closed-Loop Feedback -->
    <div class="col-md-6">
        <!-- Step A: Accept or Reject (Only if Pending and user is Specialist) -->
        <?php if ($_SESSION['role_name'] === 'Specialist' && $ref['status'] === 'Pending'): ?>
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-bold">Specialist Response (FR13)</div>
                <div class="card-body">
                    <form method="POST" class="mb-3">
                        <input type="hidden" name="action" value="accept">
                        <button type="submit" class="btn btn-success w-100">Accept Incoming Referral</button>
                    </form>
                    <hr>
                    <form method="POST">
                        <input type="hidden" name="action" value="reject">
                        <label class="form-label small text-danger fw-semibold">Or Reject with Reason:</label>
                        <div class="input-group">
                            <input type="text" name="rejection_reason" class="form-control form-control-sm" required placeholder="e.g., Bed capacity full; redirect to Regional Hospital">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Reject</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Step B: Record Outcome & Close Loop (Only if Accepted and user is Specialist) -->
        <?php if ($_SESSION['role_name'] === 'Specialist' && $ref['status'] === 'Accepted'): ?>
            <div class="card border-0 shadow-sm mb-3 border-start border-4 border-success">
                <div class="card-header bg-white fw-bold text-success">Record Outcome & Close Referral Loop (FR14)</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="record_outcome">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Encounter Outcome *</label>
                            <select name="outcome" class="form-select form-select-sm" required>
                                <option value="Treated and Returned">Treated and Returned to CMHO</option>
                                <option value="Medication Adjusted">Medication Adjusted</option>
                                <option value="Admitted">Admitted for Inpatient Care</option>
                                <option value="Did Not Attend">Patient Did Not Attend</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Specialist Clinical Notes *</label>
                            <textarea name="clinical_notes" class="form-control form-control-sm" rows="3" required placeholder="Diagnosis confirmation, tests done, observations..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Follow-Up Plan for Referring CMHO *</label>
                            <textarea name="follow_up_plan" class="form-control form-control-sm" rows="2" required placeholder="e.g., Continue Carbamazepine 200mg BD; review at CHPS in 2 weeks"></textarea>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Submit Feedback & Close Loop</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- Display Feedback History (Visible to both Specialist and CMHO) -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Closed-Loop Specialist Feedback</div>
            <div class="card-body">
                <?php if (empty($feedbacks)): ?>
                    <p class="text-muted small mb-0">No specialist outcome feedback recorded yet.</p>
                <?php else: ?>
                    <?php foreach ($feedbacks as $fb): ?>
                        <div class="border rounded p-3 bg-light">
                            <span class="badge bg-success mb-2"><?= htmlspecialchars($fb['outcome']) ?></span>
                            <p class="mb-1 small"><strong>Clinical Notes:</strong> <?= nl2br(htmlspecialchars($fb['clinical_notes'])) ?></p>
                            <p class="mb-1 small"><strong>Follow-Up Plan:</strong> <?= nl2br(htmlspecialchars($fb['follow_up_plan'])) ?></p>
                            <small class="text-muted">Recorded by <?= htmlspecialchars($fb['specialist_name']) ?> on <?= htmlspecialchars($fb['created_at']) ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>