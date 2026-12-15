<?php
require_once '../../config/db.php';
require_once '../../includes/auth.php';
requireRole(['Administrator']);

// Handle CSV Export before sending any HTML (FR28)
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    logAudit($pdo, $_SESSION['user_id'], 'EXPORT_REFERRAL_REPORT_CSV', 'reports', null);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=caretrack_ghs_report_' . date('Y-m-d') . '.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['Facility', 'District', 'Total Referrals Sent', 'Completed (Closed Loop)', 'Pending/Accepted', 'Rejected']);

    $rows = $pdo->query("
        SELECT f.name, f.district,
               COUNT(r.referral_id) AS total_refs,
               SUM(CASE WHEN r.status = 'Completed' THEN 1 ELSE 0 END) AS completed_refs,
               SUM(CASE WHEN r.status IN ('Pending', 'Accepted') THEN 1 ELSE 0 END) AS open_refs,
               SUM(CASE WHEN r.status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_refs
        FROM facilities f
        LEFT JOIN referrals r ON f.facility_id = r.from_facility_id
        GROUP BY f.facility_id, f.name, f.district
        ORDER BY f.name ASC
    ")->fetchAll();

    foreach ($rows as $row) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

require_once '../../includes/header.php';

// 1. Referral Completion Rates by Facility (FR26)
$facilityStats = $pdo->query("
    SELECT f.name, f.district,
           COUNT(r.referral_id) AS total_refs,
           SUM(CASE WHEN r.status = 'Completed' THEN 1 ELSE 0 END) AS completed_refs,
           SUM(CASE WHEN r.status IN ('Pending', 'Accepted') THEN 1 ELSE 0 END) AS open_refs,
           SUM(CASE WHEN r.status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_refs
    FROM facilities f
    LEFT JOIN referrals r ON f.facility_id = r.from_facility_id
    GROUP BY f.facility_id, f.name, f.district
    ORDER BY total_refs DESC
")->fetchAll();

// 2. Appointment & Default Rates by District (FR27)
$districtStats = $pdo->query("
    SELECT f.district,
           COUNT(a.appointment_id) AS total_appts,
           SUM(CASE WHEN a.status = 'Attended' THEN 1 ELSE 0 END) AS attended,
           SUM(CASE WHEN a.status = 'Missed' THEN 1 ELSE 0 END) AS missed
    FROM facilities f
    LEFT JOIN appointments a ON f.facility_id = a.facility_id
    GROUP BY f.district
")->fetchAll();

// 3. Diagnosis Distribution for Chart (FR29)
$diagStats = $pdo->query("
    SELECT condition_category, COUNT(*) AS total
    FROM diagnoses
    GROUP BY condition_category
")->fetchAll();

// 4. Recent Audit Logs (Act 843 Compliance - FR4)
$auditLogs = $pdo->query("
    SELECT al.*, u.full_name
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.user_id
    ORDER BY al.timestamp DESC
    LIMIT 15
")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>GHS Epidemiological & Referral Analytics</h4>
    <div>
        <a href="?export=csv" class="btn btn-outline-success btn-sm">Export CSV</a>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">Print / Save PDF</button>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Referral Completion Table (FR26) -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold">Closed-Loop Referral Performance by Facility</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Facility</th>
                            <th>District</th>
                            <th>Total Sent</th>
                            <th>Completed</th>
                            <th>Completion Rate</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($facilityStats as $fs): ?>
                            <?php
                            $rate = $fs['total_refs'] > 0 ? round(($fs['completed_refs'] / $fs['total_refs']) * 100, 1) : 0;
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= htmlspecialchars($fs['name']) ?></td>
                                <td><?= htmlspecialchars($fs['district']) ?></td>
                                <td><?= (int)$fs['total_refs'] ?></td>
                                <td class="text-success fw-bold"><?= (int)$fs['completed_refs'] ?></td>
                                <td>
                                    <div class="progress" style="height: 16px;">
                                        <div class="progress-bar bg-success" style="width: <?= $rate ?>%;"><?= $rate ?>%</div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Diagnosis Breakdown Chart (FR29) -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-bold">Caseload by Condition Category</div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="diagChart" style="max-height: 200px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- District Default Rates (FR27) -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold">Appointment Attendance & Default Rate by District</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>District</th>
                    <th>Total Encounters</th>
                    <th>Attended</th>
                    <th>Missed (Defaults)</th>
                    <th>Default Rate</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($districtStats as $ds): ?>
                    <?php
                    $recorded = (int)$ds['attended'] + (int)$ds['missed'];
                    $defaultRate = $recorded > 0 ? round(($ds['missed'] / $recorded) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($ds['district']) ?></td>
                        <td><?= (int)$ds['total_appts'] ?></td>
                        <td class="text-success"><?= (int)$ds['attended'] ?></td>
                        <td class="text-danger fw-bold"><?= (int)$ds['missed'] ?></td>
                        <td><span class="badge <?= $defaultRate > 20 ? 'bg-danger' : 'bg-secondary' ?>"><?= $defaultRate ?>%</span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Act 843 Security Audit Trail (FR4) -->
<div class="card border-0 shadow-sm mb-5">
    <div class="card-header bg-white fw-bold">System Security Audit Trail (Ghana Data Protection Act 843)</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0 small">
            <thead class="table-light">
                <tr><th>Timestamp</th><th>User</th><th>Action</th><th>Entity</th><th>IP Address</th></tr>
            </thead>
            <tbody>
                <?php foreach ($auditLogs as $log): ?>
                    <tr>
                        <td><?= htmlspecialchars($log['timestamp']) ?></td>
                        <td><?= htmlspecialchars($log['full_name'] ?? 'System (Automated)') ?></td>
                        <td><code><?= htmlspecialchars($log['action']) ?></code></td>
                        <td><?= htmlspecialchars($log['entity']) ?> #<?= htmlspecialchars($log['entity_id'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($log['ip_address']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const ctx = document.getElementById('diagChart');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($diagStats, 'condition_category')) ?>,
        datasets: [{
            data: <?= json_encode(array_map('intval', array_column($diagStats, 'total'))) ?>,
            backgroundColor: ['#198754', '#0d6efd', '#ffc107']
        }]
    }
});
</script>
</body>
</html>