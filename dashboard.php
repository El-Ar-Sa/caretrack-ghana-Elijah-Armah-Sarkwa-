<?php
require_once 'config/db.php';
require_once 'includes/header.php';

// Summary metrics
$totalPatients = $pdo->query("SELECT COUNT(*) FROM patients WHERE status = 'Active'")->fetchColumn();
$pendingReferrals = $pdo->query("SELECT COUNT(*) FROM referrals WHERE status = 'Pending'")->fetchColumn();
$highRiskCount = $pdo->query("SELECT COUNT(*) FROM risk_flags WHERE status = 'Active'")->fetchColumn();

// Priority High-Risk Patients List (FR24)
$priorityList = $pdo->query("
    SELECT rf.*, p.patient_id, p.patient_number, p.full_name, f.name AS facility_name
    FROM risk_flags rf
    JOIN patients p ON rf.patient_id = p.patient_id
    JOIN facilities f ON p.facility_id = f.facility_id
    WHERE rf.status = 'Active'
    ORDER BY rf.set_at DESC
")->fetchAll();

// Upcoming / Scheduled Appointments
$upcomingAppts = $pdo->query("
    SELECT a.*, p.full_name AS patient_name, p.patient_number
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    WHERE a.status = 'Scheduled'
    ORDER BY a.scheduled_at ASC
    LIMIT 5
")->fetchAll();
?>

<div class="row mb-3">
    <div class="col">
        <h4>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?></h4>
        <p class="text-muted mb-0">
            Facility: <strong><?= htmlspecialchars($_SESSION['facility_name']) ?></strong> 
            (<?= htmlspecialchars($_SESSION['district']) ?>)
        </p>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="text-muted">Active Special-Attention Patients</h6>
                <h2 class="fw-bold text-success mb-0"><?= $totalPatients ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="text-muted">Pending Referrals</h6>
                <h2 class="fw-bold text-primary mb-0"><?= $pendingReferrals ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="text-muted">High-Risk Priority Flags</h6>
                <h2 class="fw-bold text-danger mb-0"><?= $highRiskCount ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Left: High-Risk & Defaulting Patients Priority Queue (FR24) -->
    <div class="col-md-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-danger text-white fw-bold d-flex justify-content-between align-items-center">
                <span>Priority High-Risk & Defaulting Patients</span>
                <span class="badge bg-white text-danger"><?= count($priorityList) ?> Active</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Patient</th>
                            <th>Flag Reason</th>
                            <th>Type</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($priorityList)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">No active high-risk flags right now.</td></tr>
                        <?php else: ?>
                            <?php foreach ($priorityList as $item): ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($item['full_name']) ?></strong>
                                        <span class="text-muted d-block"><?= htmlspecialchars($item['patient_number']) ?></span>
                                    </td>
                                    <td class="text-danger fw-semibold"><?= htmlspecialchars($item['reason_category']) ?></td>
                                    <td><span class="badge bg-secondary"><?= htmlspecialchars($item['flag_type']) ?></span></td>
                                    <td>
                                        <a href="/caretrack/modules/patients/view.php?id=<?= $item['patient_id'] ?>" class="btn btn-sm btn-outline-danger">Follow Up</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right: Upcoming Scheduled Appointments -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-bold">Upcoming Follow-Up Appointments</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Patient</th>
                            <th>Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($upcomingAppts)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">No upcoming appointments scheduled.</td></tr>
                        <?php else: ?>
                            <?php foreach ($upcomingAppts as $ap): ?>
                                <tr>
                                    <td><?= date('M d, H:i', strtotime($ap['scheduled_at'])) ?></td>
                                    <td><strong><?= htmlspecialchars($ap['patient_name']) ?></strong></td>
                                    <td><?= htmlspecialchars($ap['type']) ?></td>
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