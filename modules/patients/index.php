<?php
require_once '../../config/db.php';
require_once '../../includes/header.php';
requireRole(['CMHO', 'Specialist', 'Administrator']);

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT p.*, f.name AS facility_name,
               (SELECT COUNT(*) FROM risk_flags rf WHERE rf.patient_id = p.patient_id AND rf.status = 'Active') AS active_flags
        FROM patients p
        JOIN facilities f ON p.facility_id = f.facility_id
        WHERE p.full_name LIKE ? OR p.patient_number LIKE ?
        ORDER BY p.created_at DESC
    ");
    $like = "%$search%";
    $stmt->execute([$like, $like]);
} else {
    $stmt = $pdo->query("
        SELECT p.*, f.name AS facility_name,
               (SELECT COUNT(*) FROM risk_flags rf WHERE rf.patient_id = p.patient_id AND rf.status = 'Active') AS active_flags
        FROM patients p
        JOIN facilities f ON p.facility_id = f.facility_id
        ORDER BY p.created_at DESC
    ");
}
$patients = $stmt->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Special-Attention Patients</h4>
    <?php if ($_SESSION['role_name'] === 'CMHO'): ?>
        <a href="register.php" class="btn btn-success">+ Register New Patient</a>
    <?php endif; ?>
</div>

<?php if (isset($_GET['registered'])): ?>
    <div class="alert alert-success">Patient registered successfully!</div>
<?php endif; ?>

<!-- Search Bar (FR8) -->
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-6">
        <input type="text" name="search" class="form-control" placeholder="Search by patient name or ID (e.g., PT-2026-001)..." value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-auto">
        <button type="submit" class="btn btn-outline-success">Search</button>
        <?php if ($search !== ''): ?>
            <a href="index.php" class="btn btn-outline-secondary">Reset</a>
        <?php endif; ?>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Patient ID</th>
                    <th>Full Name</th>
                    <th>Sex / DOB</th>
                    <th>Facility</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($patients)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No patients found. Click "+ Register New Patient" to add one.</td></tr>
                <?php else: ?>
                    <?php foreach ($patients as $p): ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($p['patient_number']) ?></td>
                            <td>
                                <?= htmlspecialchars($p['full_name']) ?>
                                <?php if ($p['active_flags'] > 0): ?>
                                    <span class="badge bg-danger ms-1">HIGH RISK</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($p['sex']) ?> | <?= htmlspecialchars($p['date_of_birth']) ?></td>
                            <td><?= htmlspecialchars($p['facility_name']) ?></td>
                            <td><span class="badge bg-success"><?= htmlspecialchars($p['status']) ?></span></td>
                            <td>
                                <a href="view.php?id=<?= $p['patient_id'] ?>" class="btn btn-sm btn-outline-primary">Open Profile</a>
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