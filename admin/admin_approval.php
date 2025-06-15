<?php
$conn = new mysqli("localhost", "root", "", "2025");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (isset($_POST['approve']) || isset($_POST['reject'])) {
    $client_id = $_POST['client_id'];
    $status = isset($_POST['approve']) ? 'Approved' : 'Rejected';
    $stmt = $conn->prepare("UPDATE loan_applications SET status = ? WHERE client_id = ?");
    $stmt->bind_param("si", $status, $client_id);
    $stmt->execute();
    echo $stmt->affected_rows > 0
        ? "<div class='alert alert-success text-center'>Loan status updated successfully.</div>"
        : "<div class='alert alert-danger text-center'>Error updating loan status.</div>";
    $stmt->close();
}

if (isset($_POST['update_status'])) {
    $client_id = $_POST['client_id'];
    $new_status = $_POST['new_status'];
    $stmt = $conn->prepare("UPDATE loan_applications SET status = ? WHERE client_id = ?");
    $stmt->bind_param("si", $new_status, $client_id);
    $stmt->execute();
    echo $stmt->affected_rows > 0
        ? "<div class='alert alert-success text-center'>Status updated to <strong>$new_status</strong>.</div>"
        : "<div class='alert alert-warning text-center'>No changes made or error occurred.</div>";
    $stmt->close();
}

$pending = $conn->query("SELECT loan_applications.*, clients1.fname AS client_fname, clients1.surname AS client_lname, staffs.fname AS staff_fname, staffs.lname AS staff_lname FROM loan_applications JOIN clients1 ON loan_applications.client_id = clients1.id JOIN staffs ON loan_applications.staff_registrar_id = staffs.id WHERE loan_applications.status = 'Pending'");
$non_pending = $conn->query("SELECT loan_applications.*, clients1.fname AS client_fname, clients1.surname AS client_lname, staffs.fname AS staff_fname, staffs.lname AS staff_lname FROM loan_applications JOIN clients1 ON loan_applications.client_id = clients1.id JOIN staffs ON loan_applications.staff_registrar_id = staffs.id WHERE loan_applications.status != 'Pending'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Loan Approvals - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #00b4d8;
            --danger: #ef233c;
            --warning: #fb8500;
            --info: #4cc9f0;
            --light: #f8f9fa;
            --dark: #212529;
            --gradient: linear-gradient(135deg, #4361ee, #3f37c9);
        }

        body {
            background: #f0f2f5;
            min-height: 100vh;
            font-family: 'Times New Roman', Times, serif;
        }

        .dashboard-header {
            background: var(--gradient);
            margin-bottom: 2rem;
            padding: 1.5rem 0;
            color: white;
            position: relative;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: 'Times New Roman', Times, serif;
        }

        .page-title {
            font-size: 1.75rem;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-family: 'Times New Roman', Times, serif;
        }

        .page-title i {
            font-size: 1.5rem;
        }

        .back-btn {
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-family: 'Times New Roman', Times, serif;
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .main-container {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .table thead th {
            color: #000;
            font-weight: 700;
            border: none;
            font-family: 'Times New Roman', Times, serif;
        }

        h2 {
            color: var(--dark);
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-family: 'Times New Roman', Times, serif;
        }

        h2 i {
            color: var(--primary);
        }

        .dashboard-header .container {
            background: transparent;
            box-shadow: none;
            border: none;
            padding: 0;
        }

        .container {
            max-width: 1200px;
        }

        .table {
            margin-bottom: 0;
            vertical-align: middle;
            font-size: 0.875rem;
            font-family: 'Times New Roman', Times, serif;
        }

        .table th {
            font-weight: 700;
            background: #f8f9fa;
            padding: 0.75rem;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            font-family: 'Times New Roman', Times, serif;
        }

        .table td {
            padding: 0.75rem;
            vertical-align: middle;
            white-space: nowrap;
            font-family: 'Times New Roman', Times, serif;
        }

        .table td > span {
            display: inline-block;
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: middle;
        }

        td .loan-purpose {
            max-width: 180px;
        }

        .table th {
            white-space: nowrap;
        }

        .client-name, .staff-name {
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: block;
            font-family: 'Times New Roman', Times, serif;
        }

        .loan-purpose {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: block;
            font-family: 'Times New Roman', Times, serif;
        }

        .badge {
            font-weight: 500;
            padding: 0.5em 0.75em;
            font-size: 0.75rem;
            border-radius: 6px;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn {
            font-size: 0.875rem;
            padding: 0.375rem 0.75rem;
            border-radius: 6px;
            font-weight: 500;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn-sm {
            padding: 0.25rem 0.5rem;
            font-size: 0.75rem;
            font-family: 'Times New Roman', Times, serif;
        }

        .form-select {
            border-radius: 6px;
            border: 1px solid #dee2e6;
            font-size: 0.875rem;
            padding: 0.375rem 2rem 0.375rem 0.75rem;
            font-family: 'Times New Roman', Times, serif;
        }

        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(67, 97, 238, 0.25);
        }

        .alert {
            border: none;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .alert-success {
            background: rgba(0, 180, 216, 0.1);
            color: var(--success);
        }

        .alert-danger {
            background: rgba(239, 35, 60, 0.1);
            color: var(--danger);
        }

        .alert-warning {
            background: rgba(251, 133, 0, 0.1);
            color: var(--warning);
        }

        .table-responsive {
            border-radius: 12px;
            background: white;
        }

        .fade-out {
            opacity: 0 !important;
            transition: opacity 0.3s ease-out;
        }
    </style>
</head>
<body>

<div class="dashboard-header">
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">
                <i class="bi bi-file-earmark-text"></i>
                Loan Applications Management
            </h1>
            <a href="admin_home_dashboard.php" class="back-btn">
                <i class="bi bi-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </div>
</div>

<div class="container">
    <div class="main-container">
        <h2><i class="bi bi-clock-history"></i> Pending Applications</h2>

        <div class="d-flex justify-content-end gap-2 mb-3">
            <a href="export_loans_pdf.php" class="btn btn-outline-danger btn-sm" data-bs-toggle="tooltip" title="Download PDF">
                <i class="bi bi-file-earmark-pdf"></i> Export to PDF
            </a>
            <a href="export_loans_csv.php" class="btn btn-outline-success btn-sm" data-bs-toggle="tooltip" title="Download Excel CSV">
                <i class="bi bi-file-earmark-excel"></i> Export to CSV
            </a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>S/NO</th>
                        <th>Client Name</th>
                        <th>Registrar</th>
                        <th>Loan Type</th>
                        <th>Amount(Tshs)</th>
                        <th>Repayment</th>
                        <th>Purpose</th>
                        <th>Total</th>
                        <th>Daily</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $count = 1; if ($pending->num_rows): while($row = $pending->fetch_assoc()): ?>
                    <tr>
                        <td><?= $count++ ?></td>
                        <td><span class="client-name" title="<?= htmlspecialchars($row['client_fname'] . ' ' . $row['client_lname']) ?>"><?= htmlspecialchars($row['client_fname'] . ' ' . $row['client_lname']) ?></span></td>
                        <td><span class="staff-name" title="<?= htmlspecialchars($row['staff_fname'] . ' ' . $row['staff_lname']) ?>"><?= htmlspecialchars($row['staff_fname'] . ' ' . $row['staff_lname']) ?></span></td>
                        <td><?= htmlspecialchars($row['loan_type']) ?></td>
                        <td><?= number_format($row['amount'], 2) ?></td>
                        <td><?= htmlspecialchars($row['repayment_period']) ?> days</td>
                        <td><span class="loan-purpose" title="<?= htmlspecialchars($row['purpose']) ?>"><?= htmlspecialchars($row['purpose']) ?></span></td>
                        <td><?= number_format($row['total_repayment'], 2) ?></td>
                        <td><?= number_format($row['daily_payment'], 2) ?></td>
                        <td><span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split"></i> <?= $row['status'] ?></span></td>
                        <td>
                            <form method="POST" class="d-grid gap-1">
                                <input type="hidden" name="client_id" value="<?= $row['client_id'] ?>">
                                <button type="submit" name="approve" class="btn btn-success btn-sm" data-bs-toggle="tooltip" title="Approve Loan">
                                    <i class="bi bi-check2-circle"></i> Approve
                                </button>
                                <button type="submit" name="reject" class="btn btn-danger btn-sm" data-bs-toggle="tooltip" title="Reject Loan">
                                    <i class="bi bi-x-circle"></i> Reject
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                  <tr><td colspan="11" class="text-center"><strong><em>No pending applications.</em></strong></td></tr>




                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

    <hr class="my-5">

    <div class="main-container">
        <h2><i class="bi bi-list-check"></i> Reviewed Loan Applications</h2>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>S/NO</th>
                        <th>Client Name</th>
                        <th>Registrar</th>
                        <th>Loan Type</th>
                        <th>Amount(Tshs)</th>
                        <th>Repayment</th>
                        <th>Total</th>
                        <th>Daily</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $num = 1; if ($non_pending->num_rows): while($row = $non_pending->fetch_assoc()): ?>
                    <tr>
                        <td><?= $num++ ?></td>
                        <td><span class="client-name" title="<?= htmlspecialchars($row['client_fname'] . ' ' . $row['client_lname']) ?>"><?= htmlspecialchars($row['client_fname'] . ' ' . $row['client_lname']) ?></span></td>
                        <td><span class="staff-name" title="<?= htmlspecialchars($row['staff_fname'] . ' ' . $row['staff_lname']) ?>"><?= htmlspecialchars($row['staff_fname'] . ' ' . $row['staff_lname']) ?></span></td>
                        <td><?= htmlspecialchars($row['loan_type']) ?></td>
                        <td><?= number_format($row['amount'], 2) ?></td>
                        <td><?= htmlspecialchars($row['repayment_period']) ?> days</td>
                        <td><?= number_format($row['total_repayment'], 2) ?></td>
                        <td><?= number_format($row['daily_payment'], 2) ?></td>
                        <td>
                            <span class="badge 
                                <?= $row['status'] == 'Approved' ? 'bg-success' : 
                                    ($row['status'] == 'Rejected' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                                <i class="bi 
                                    <?= $row['status'] == 'Approved' ? 'bi-check-circle-fill' : 
                                        ($row['status'] == 'Rejected' ? 'bi-x-circle-fill' : 'bi-hourglass-split') ?>"></i> 
                                <?= $row['status'] ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" class="d-flex flex-column align-items-center">
                                <input type="hidden" name="client_id" value="<?= $row['client_id'] ?>">
                                <select name="new_status" class="form-select form-select-sm mb-1">
                                    <option value="Approved" <?= $row['status']=='Approved'?'selected':'' ?>>Approved</option>
                                    <option value="Rejected" <?= $row['status']=='Rejected'?'selected':'' ?>>Rejected</option>
                                    <option value="Pending" <?= $row['status']=='Pending'?'selected':'' ?>>Pending</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-primary btn-sm" data-bs-toggle="tooltip" title="Save status">
                                    <i class="bi bi-save"></i> Update
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="10" class="text-center"><em>No records found.</em></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

            <tbody>
                <?php $num = 1; if ($non_pending->num_rows): while($row = $non_pending->fetch_assoc()): ?>
                <tr>
                    <td><?= $num++ ?></td>
                    <td><span class="client-name" title="<?= htmlspecialchars($row['client_fname'] . ' ' . $row['client_lname']) ?>"><?= htmlspecialchars($row['client_fname'] . ' ' . $row['client_lname']) ?></span></td>
                    <td><span class="staff-name" title="<?= htmlspecialchars($row['staff_fname'] . ' ' . $row['staff_lname']) ?>"><?= htmlspecialchars($row['staff_fname'] . ' ' . $row['staff_lname']) ?></span></td>
                    <td><?= htmlspecialchars($row['loan_type']) ?></td>
                    <td><?= number_format($row['amount'], 2) ?></td>
                    <td><?= htmlspecialchars($row['repayment_period']) ?> days</td>
                    <td><?= number_format($row['total_repayment'], 2) ?></td>
                    <td><?= number_format($row['daily_payment'], 2) ?></td>
                    <td>
                        <span class="badge 
                            <?= $row['status'] == 'Approved' ? 'bg-success' : 
                                ($row['status'] == 'Rejected' ? 'bg-danger' : 'bg-warning text-dark') ?>">
                            <i class="bi 
                                <?= $row['status'] == 'Approved' ? 'bi-check-circle-fill' : 
                                    ($row['status'] == 'Rejected' ? 'bi-x-circle-fill' : 'bi-hourglass-split') ?>"></i> 
                            <?= $row['status'] ?>
                        </span>
                    </td>
                    <td>
                        <form method="POST" class="d-flex flex-column align-items-center">
                            <input type="hidden" name="client_id" value="<?= $row['client_id'] ?>">
                            <select name="new_status" class="form-select form-select-sm mb-1">
                                <option value="Approved" <?= $row['status']=='Approved'?'selected':'' ?>>Approved</option>
                                <option value="Rejected" <?= $row['status']=='Rejected'?'selected':'' ?>>Rejected</option>
                                <option value="Pending" <?= $row['status']=='Pending'?'selected':'' ?>>Pending</option>
                            </select>
                            <button type="submit" name="update_status" class="btn btn-primary btn-sm" data-bs-toggle="tooltip" title="Save status">
                                <i class="bi bi-save"></i> Update
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="10" class="text-center"><em>No records found.</em></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>


</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    tooltipTriggerList.forEach(el => new bootstrap.Tooltip(el));

    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.classList.add('fade-out');
            setTimeout(() => alert.remove(), 600);
        });
    }, 3500);
</script>
</body>
</html>

<?php $conn->close(); ?>
