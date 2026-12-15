<?php
session_start();
require_once 'config/db.php';
require_once 'includes/auth.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("
        SELECT u.*, r.role_name, f.name AS facility_name, f.district 
        FROM users u
        JOIN roles r ON u.role_id = r.role_id
        JOIN facilities f ON u.facility_id = f.facility_id
        WHERE u.email = ? AND u.status = 'Active'
        LIMIT 1
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role_name'] = $user['role_name'];
        $_SESSION['facility_id'] = $user['facility_id'];
        $_SESSION['facility_name'] = $user['facility_name'];
        $_SESSION['district'] = $user['district'];
        $_SESSION['last_activity'] = time();

        logAudit($pdo, $user['user_id'], 'USER_LOGIN', 'users', $user['user_id']);
        header("Location: dashboard.php");
        exit;
    } else {
        logAudit($pdo, null, 'FAILED_LOGIN_ATTEMPT: ' . $email, 'users', null);
        $error = "Invalid email address or password, or account is inactive.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareTrack Ghana | Special-Attention Patient Tracking & Referral</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-success text-white text-center py-3">
                    <h5 class="mb-0">CareTrack Ghana</h5>
                    <small>Epilepsy & Mental Health Referral System</small>
                </div>
                <div class="card-body p-4">
                    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'session_expired'): ?>
                        <div class="alert alert-warning small">Your session expired due to inactivity. Please log in again.</div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger small"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Staff Email</label>
                            <input type="email" name="email" class="form-control" required placeholder="e.g., cmho@ghs.gov.gh">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">Sign In</button>
                    </form>
                </div>
                <div class="card-footer bg-white text-center text-muted small">
                    Protected under Ghana Data Protection Act, 2012 (Act 843)
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>