<?php
require_once '../../config/db.php';
require_once '../../includes/header.php';
requireRole(['CMHO', 'Specialist', 'Administrator']);

$role = $_SESSION['role_name'];
$facId = $_SESSION['facility_id'];

if ($role === 'Specialist') {
    // Specialists see incoming referrals to their facility, sorted by urgency
    $stmt = $pdo->prepare("
        SELECT r.*, p.full_name AS patient_name, p.patient_number, f1.name AS from_fac, f2.name AS to_fac
        FROM referrals r
        JOIN patients p ON r.patient_id = p.patient_id
        JOIN facilities f1 ON r.from_facility_id = f1.facility_id
        JOIN facilities f2 ON r.to_facility_id = f2.facility_id
        WHERE r.to_facility_id = ?
        ORDER BY FIELD(r.urgency, 'Emergency', 'Urgent', 'Routine'), r.created_at DESC
    ");
    $stmt->execute([$facId]);
} elseif ($role === 'CMHO') {
    // CMHOs see outgoing referrals from their facility
    $stmt = $pdo->prepare("
        SELECT r.*, p.full_name AS patient_name, p.patient_number, f1.name AS from_fac, f2.name AS to_fac
        FROM referrals r
        JOIN patients p ON r.patient_id = p.patient_id
        JOIN facilities f1 ON r.from_facility_id = f1.facility_id
        JOIN facilities f2 ON r.to_facility_id = f2.facility_id
        WHERE r.from_facility_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$facId]);
} else {
    // Admin sees all referrals
    $stmt = $pdo->query("
        SELECT r.*, p.full_name AS patient_name, p.patient_number, f1.name AS from_fac, f2.name AS to_fac
        FROM referrals r
        JOIN patients p ON r.patient_id = p.patient_id
        JOIN facilities f1 ON r.from_facility_id = f1.facility_id
        JOIN facilities f2 ON r.to_facility_id = f2.facility_id
        ORDER BY r.created_at DESC
    ");
}
$referrals = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><?= $role === 'Specialist' ? 'Incoming Referral Queue' : 'Closed-Loop Referral Tracker' ?></h4>
</div>

<?php if (isset($_GET['sent'])): ?>
    <div class="alert alert-success">Referral submitted and routed to the receiving facility!</div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Patient</th>
                    <th>From &rarr; To</th>
                    <th>Urgency</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($referrals)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No referrals found in this queue.</td></tr>
                <?php else: ?>
                    <?php foreach ($referrals as $r): ?>
                        <?php
                        $urgBadge = match($r['urgency']) {
                            'Emergency' => 'bg-danger',
                            'Urgent' => 'bg-warning text-dark',
                            default => 'bg-info text-dark'
                        };
                        $statBadge = match($r['status']) {
                            'Completed' => 'bg-success',
                            'Accepted' => 'bg-primary',
                            'Rejected' => 'bg-danger',
                            default => 'bg-secondary'
                        };
                        ?>
                        <tr>
                            <td><?= date('Y-m-d H:i', strtotime($r['created_at'])) ?></td>
                            <td>
                                <strong><?= htmlspecialchars($r['patient_name']) ?></strong><br>
                                <small class="text-muted"><?= htmlspecialchars($r['patient_number']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($r['from_fac']) ?> &rarr; <strong><?= htmlspecialchars($r['to_fac']) ?></strong></td>
                            <td><span class="badge <?= $urgBadge ?>"><?= htmlspecialchars($r['urgency']) ?></span></td>
                            <td>
                                <span class="badge <?= $statBadge ?>"><?= htmlspecialchars($r['status']) ?></span>
                                <?php if ($r['status'] === 'Completed'): ?>
                                    <small class="text-success d-block fw-semibold">Loop Closed</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="view.php?id=<?= $r['referral_id'] ?>" class="btn btn-sm btn-outline-primary">Open Case</a>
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