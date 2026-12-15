<?php
// Ensure user is logged in before showing any page with this header
require_once __DIR__ . '/auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareTrack Ghana</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/caretrack/dashboard.php">CareTrack Ghana</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="/caretrack/dashboard.php">Dashboard</a>
                </li>
                <?php if (in_array($_SESSION['role_name'], ['CMHO', 'Specialist', 'Administrator'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/caretrack/modules/patients/index.php">Patients</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/caretrack/modules/referrals/index.php">Referrals</a>
                    </li>
                <?php endif; ?>
                <?php if (in_array($_SESSION['role_name'], ['CMHO', 'Specialist'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/caretrack/modules/appointments/index.php">Appointments</a>
                    </li>
                <?php endif; ?>
                <?php if ($_SESSION['role_name'] === 'Administrator'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/caretrack/modules/admin/index.php">Users & Facilities</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/caretrack/modules/reports/index.php">Reports</a>
                    </li>
                <?php endif; ?>
            </ul>

            <span class="navbar-text text-white me-3 small">
                <?= htmlspecialchars($_SESSION['full_name']) ?> 
                <span class="badge bg-light text-success ms-1"><?= htmlspecialchars($_SESSION['role_name']) ?></span>
            </span>
            <a href="/caretrack/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>
<div class="container">