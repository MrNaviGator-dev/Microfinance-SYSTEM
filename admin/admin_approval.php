<?php
$conn = new mysqli("localhost", "root", "", "2025");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Approve or Reject Logic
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

// Update Status via Dropdown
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

// Fetch loan applications
$pending = $conn->query("SELECT loan_applications.*, clients1.fname AS client_fname, clients1.surname AS client_lname, staffs.fname AS staff_fname, staffs.lname AS staff_lname FROM loan_applications JOIN clients1 ON loan_applications.client_id = clients1.id JOIN staffs ON loan_applications.staff_registrar_id = staffs.id WHERE loan_applications.status = 'Pending'");
$non_pending = $conn->query("SELECT loan_applications.*, clients1.fname AS client_fname, clients1.surname AS client_lname, staffs.fname AS staff_fname, staffs.lname AS staff_lname FROM loan_applications JOIN clients1 ON loan_applications.client_id = clients1.id JOIN staffs ON loan_applications.staff_registrar_id = staffs.id WHERE loan_applications.status != 'Pending'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Loan Approvals - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap + Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2c699a;
            --secondary: #48829e;
            --success: #54b192;
            --danger: #e76f51;
            --warning: #f4a261;
            --info: #48829e;
            --light: #f8f9fa;
            --dark: #1b263b;
            --gradient: linear-gradient(135deg, #2c699a, #48829e);
        }

        body {
            background: linear-gradient(135deg, #f8f9fa 0%, #e3e8ec 100%);
            min-height: 100vh;
            color: var(--dark);
        }

        .back-btn-container {
            padding: 20px;
            background: transparent;
            margin-bottom: 1rem;
        }

        .back-btn {
            background-color: white;
            color: var(--primary);
            padding: 10px 24px;
            border: 2px solid var(--primary);
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            letter-spacing: 0.5px;
        }

        .back-btn:hover {
            background: var(--gradient);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(44, 105, 154, 0.2);
            border-color: transparent;
        }
        .container {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(44, 105, 154, 0.1);
            animation: fadeIn 0.6s ease-in-out;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(72, 130, 158, 0.15);
        }
        h2 {
            color: var(--primary);
            font-weight: 700;
            padding-bottom: 15px;
            margin-bottom: 25px;
            position: relative;
            font-size: 1.75rem;
        }

        h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 80px;
            height: 4px;
            background: var(--gradient);
            border-radius: 2px;
        }
        .btn-sm {
            font-size: 0.85rem;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            letter-spacing: 0.3px;
            transition: all 0.3s ease;
        }

        .btn-sm:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .btn-outline-danger {
            border-width: 2px;
            color: var(--danger);
            border-color: var(--danger);
        }

        .btn-outline-danger:hover {
            background: var(--danger);
            color: white;
        }

        .btn-outline-success {
            border-width: 2px;
            color: var(--success);
            border-color: var(--success);
        }

        .btn-outline-success:hover {
            background: var(--success);
            color: white;
        }
        .table {
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid rgba(44, 105, 154, 0.1);
        }

        .table th {
            background: var(--gradient);
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            padding: 1rem;
            border: none;
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-color: rgba(67, 97, 238, 0.1);
        }
        .table-hover tbody tr:hover {
            background-color: rgba(44, 105, 154, 0.05);
            transform: scale(1.01);
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(44, 105, 154, 0.1);
        }
        .alert {
            animation: fadeIn 0.6s ease-in-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .fade-out {
            opacity: 0 !important;
            transition: opacity 0.6s ease-out;
        }
    </style>
</head>
<body>

<div class="back-btn-container">
    <div class="container">
        <a href="admin_home_dashboard.php" class="back-btn">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<div class="container mb-5">
    <h2><i class="bi bi-clock-history"></i> Pending Loan Applications</h2>

    <div class="d-flex justify-content-end gap-2 mb-3">
        <a href="export_loans_pdf.php" class="btn btn-outline-danger btn-sm" data-bs-toggle="tooltip" title="Download PDF">
            <i class="bi bi-file-earmark-pdf"></i> Export to PDF
        </a>
        <a href="export_loans_csv.php" class="btn btn-outline-success btn-sm" data-bs-toggle="tooltip" title="Download Excel CSV">
            <i class="bi bi-file-earmark-excel"></i> Export to CSV
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover text-center">
            <thead>
                <tr>
                    <th>S/NO</th>
                    <th>Client Name</th>
                    <th>Registrar</th>
                    <th>Loan Type</th>
                    <th>Amount</th>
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
                    <td><?= htmlspecialchars($row['client_fname'] . ' ' . $row['client_lname']) ?></td>
                    <td><?= htmlspecialchars($row['staff_fname'] . ' ' . $row['staff_lname']) ?></td>
                    <td><?= htmlspecialchars($row['loan_type']) ?></td>
                    <td><?= number_format($row['amount'], 2) ?> TZS</td>
                    <td><?= htmlspecialchars($row['repayment_period']) ?> days</td>
                    <td><?= htmlspecialchars($row['purpose']) ?></td>
                    <td><?= number_format($row['total_repayment'], 2) ?> TZS</td>
                    <td><?= number_format($row['daily_payment'], 2) ?> TZS</td>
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

    <hr class="my-5">

    <h2><i class="bi bi-pencil-square"></i> Manage Existing Applications</h2>

    <div class="table-responsive">
        <table class="table table-bordered table-hover text-center">
            <thead>
                <tr>
                    <th>S/NO</th>
                    <th>Client</th>
                    <th>Registrar</th>
                    <th>Loan Type</th>
                    <th>Amount</th>
                    <th>Repayment</th>
                    <th>Total</th>
                    <th>Daily</th>
                    <th>Status</th>
                    <th>Update</th>
                </tr>
            </thead>
            <tbody>
                <?php $num = 1; if ($non_pending->num_rows): while($row = $non_pending->fetch_assoc()): ?>
                <tr>
                    <td><?= $num++ ?></td>
                    <td><?= htmlspecialchars($row['client_fname'] . ' ' . $row['client_lname']) ?></td>
                    <td><?= htmlspecialchars($row['staff_fname'] . ' ' . $row['staff_lname']) ?></td>
                    <td><?= htmlspecialchars($row['loan_type']) ?></td>
                    <td><?= number_format($row['amount'], 2) ?> TZS</td>
                    <td><?= htmlspecialchars($row['repayment_period']) ?> days</td>
                    <td><?= number_format($row['total_repayment'], 2) ?> TZS</td>
                    <td><?= number_format($row['daily_payment'], 2) ?> TZS</td>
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

<!-- Bootstrap JS + Tooltip + Auto-dismiss alerts -->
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
