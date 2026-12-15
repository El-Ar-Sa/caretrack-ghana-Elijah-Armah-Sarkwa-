<?php
require_once '../../config/db.php';
require_once '../../includes/header.php';
requireRole(['Administrator']);

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Add New Facility
    if ($action === 'add_facility') {
        $stmt = $pdo->prepare("
            INSERT INTO facilities (name, level, district, region, phone, status)
            VALUES (?, ?, ?, ?, ?, 'Active')
        ");
        $stmt->execute([
            trim($_POST['name']),
            $_POST['level'],
            trim($_POST['district']),
            trim($_POST['region']),
            trim($_POST['phone'])
        ]);
        $facId = (int)$pdo->lastInsertId();
        logAudit($pdo, $_SESSION['user_id'], 'ADD_FACILITY', 'facilities', $facId);
        $msg = "Health facility added successfully.";
    }

    // 2. Create New Staff User Account
    if ($action === 'add_user') {
        try {
            $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("
                INSERT INTO users (role_id, facility_id, full_name, email, phone, password_hash, status)
                VALUES (?, ?, ?, ?, ?, ?, 'Active')
            ");
            $stmt->execute([
                (int)$_POST['role_id'],
                (int)$_POST['facility_id'],
                trim($_POST['full_name']),
                trim($_POST['email']),
                trim($_POST['phone']),
                $hash
            ]);
            $newUserId = (int)$pdo->lastInsertId();
            logAudit($pdo, $_SESSION['user_id'], 'CREATE_USER', 'users', $newUserId);
            $msg = "Staff account created successfully.";
        } catch (PDOException $e) {
            $error = "Could not create user (email address may already be registered).";
        }
    }

    // 3. Toggle User Active / Inactive (Soft Deactivation - NFR8)
    if ($action === 'toggle_user') {
        $targetId = (int)$_POST['user_id'];
        $newStatus = $_POST['new_status'];
        if ($targetId !== (int)$_SESSION['user_id']) {
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE user_id = ?");
            $stmt->execute([$newStatus, $targetId]);
            logAudit($pdo, $_SESSION['user_id'], 'SET_USER_STATUS_' . strtoupper($newStatus), 'users', $targetId);
            $msg = "User status updated to $newStatus.";
        }
    }
}

$roles = $pdo->query("SELECT * FROM roles ORDER BY role_id ASC")->fetchAll();
$facilities = $pdo->query("SELECT * FROM facilities ORDER BY name ASC")->fetchAll();
$users = $pdo->query("
    SELECT u.*, r.role_name, f.name AS facility_name
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    JOIN facilities f ON u.facility_id = f.facility_id
    ORDER BY u.created_at DESC
")->fetchAll();
?>

<h4 class="mb-3">System Administration: Users & Facilities</h4>

<?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="row g-3 mb-4">
    <!-- Add Staff User -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3 h-100">
            <h6 class="text-success border-bottom pb-2">Create Staff Account (FR2)</h6>
            <form method="POST" class="row g-2 small">
                <input type="hidden" name="action" value="add_user">
                <div class="col-md-6">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="full_name" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email (Login ID) *</label>
                    <input type="email" name="email" class="form-control form-control-sm" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Role *</label>
                    <select name="role_id" class="form-select form-select-sm" required>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['role_id'] ?>"><?= htmlspecialchars($r['role_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Assigned Facility *</label>
                    <select name="facility_id" class="form-select form-select-sm" required>
                        <?php foreach ($facilities as $f): ?>
                            <option value="<?= $f['facility_id'] ?>"><?= htmlspecialchars($f['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control form-control-sm">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Initial Password *</label>
                    <input type="password" name="password" class="form-control form-control-sm" required minlength="6">
                </div>
                <div class="col-12 mt-2">
                    <button type="submit" class="btn btn-success btn-sm">Create User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Health Facility -->
    <div class="col-md-6">
        <div class="card border-0 shadow-sm p-3 h-100">
            <h6 class="text-success border-bottom pb-2">Register GHS Health Facility</h6>
            <form method="POST" class="row g-2 small">
                <input type="hidden" name="action" value="add_facility">
                <div class="col-md-7">
                    <label class="form-label">Facility Name *</label>
                    <input type="text" name="name" class="form-control form-control-sm" required placeholder="e.g., Elmina Urban Health Centre">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Facility Level *</label>
                    <select name="level" class="form-select form-select-sm" required>
                        <option value="CHPS">CHPS</option>
                        <option value="Health Center">Health Center</option>
                        <option value="District Hospital">District Hospital</option>
                        <option value="Regional Hospital">Regional Hospital</option>
                        <option value="Specialized Tertiary">Specialized Tertiary</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">District *</label>
                    <input type="text" name="district" class="form-control form-control-sm" required value="Cape Coast Metropolitan">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Region *</label>
                    <input type="text" name="region" class="form-control form-control-sm" required value="Central">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Contact Phone</label>
                    <input type="text" name="phone" class="form-control form-control-sm">
                </div>
                <div class="col-12 mt-2">
                    <button type="submit" class="btn btn-primary btn-sm">Add Facility</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Registered Staff Table -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-bold">Registered Healthcare Personnel</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Facility</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="fw-semibold"><?= htmlspecialchars($u['full_name']) ?></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><span class="badge bg-info text-dark"><?= htmlspecialchars($u['role_name']) ?></span></td>
                        <td><?= htmlspecialchars($u['facility_name']) ?></td>
                        <td>
                            <span class="badge <?= $u['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>">
                                <?= htmlspecialchars($u['status']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ((int)$u['user_id'] !== (int)$_SESSION['user_id']): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="toggle_user">
                                    <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                    <?php if ($u['status'] === 'Active'): ?>
                                        <button type="submit" name="new_status" value="Inactive" class="btn btn-xs btn-outline-danger py-0">Deactivate</button>
                                    <?php else: ?>
                                        <button type="submit" name="new_status" value="Active" class="btn btn-xs btn-outline-success py-0">Activate</button>
                                    <?php endif; ?>
                                </form>
                            <?php else: ?>
                                <span class="text-muted">Current User</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>