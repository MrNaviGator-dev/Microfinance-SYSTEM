<?php
session_start();
include 'connect.php';

if (!isset($_SESSION['worker'])) {
    echo "<script>alert('Please log in first.'); window.location.href='index.php';</script>";
    exit;
}

$staff_id = $_SESSION['worker'];

// Fetch loans joined with client info
$query = "SELECT 
            loan_applications.*, 
            clients1.fname AS client_fname, 
            clients1.surname AS client_surname
          FROM loan_applications
          JOIN clients1 ON loan_applications.client_id = clients1.id
          WHERE loan_applications.staff_registrar_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Loan Applications</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f3faff;
            font-family: 'Times New Roman', Times, serif;
            position: relative;
            padding-top: 20px;
        }

        .back-button {
            position: absolute;
            top: 20px;
            left: 20px;
            z-index: 1000;
            background: linear-gradient(145deg, #007bff, #0056b3);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 6px;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .back-button:hover {
            background: linear-gradient(145deg, #0056b3, #004494);
            color: white;
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.15);
        }
        h3 {
            font-weight: 700;
            border-left: 5px solid #0d6efd;
            padding-left: 15px;
            font-size: 24px;
            font-family: 'Times New Roman', Times, serif;
        }
        table tbody tr:hover {
            background-color: #eaf4ff;
            transform: scale(1.005);
            transition: all 0.3s ease;
        }
        .badge {
            font-size: 0.9rem;
            padding: 0.5em 0.75em;
            border-radius: 12px;
        }
        iframe {
            width: 100%;
            height: 600px;
            border: 3px solid #007bff;
            border-radius: 12px;
            box-shadow: 0 0 15px rgba(0, 123, 255, 0.3);
            animation: fadeIn 0.6s ease-in-out;
        }
        .pdf-buttons {
            text-align: right;
        }
        .btn-custom {
            border-radius: 10px;
            padding: 8px 16px;
            transition: 0.3s;
            font-family: 'Times New Roman', Times, serif;
            font-weight: 700;
            font-size: 14px;
        }
        .btn-custom:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        #pdf-container {
            display: none;
            margin-top: 40px;
            animation: slideIn 0.5s ease-in-out;
        }
        .btn-back {
            margin-top: 30px;
            font-family: 'Times New Roman', Times, serif;
            font-size: 14px;
        }
        th {
            background-color: #e9ecef;
            color: #0d6efd;
            font-weight: 700;
            padding: 1rem;
            text-align: left;
            border-bottom: 2px solid #dee2e6;
            font-family: 'Times New Roman', Times, serif;
            font-size: 16px;
        }
        td {
            padding: 1rem;
            vertical-align: middle;
            border-bottom: 1px solid #dee2e6;
            font-family: 'Times New Roman', Times, serif;
            font-size: 14px;
        }
        th.date-col, td.date-col {
            min-width: 150px;
            white-space: nowrap;
        }
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-3px); }
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .status-icon {
            animation: bounce 2s infinite;
        }
    </style>
</head>
<body>
<a href="main_dashboard.php" class="btn back-button">
    <i class="bi bi-arrow-left"></i> Back to Dashboard
</a>

<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="text-primary"><i class="bi bi-clipboard-check-fill"></i> My Loan Applications</h3>
        <button class="btn btn-primary btn-custom" onclick="showPDF()">
            <i class="bi bi-file-earmark-pdf-fill"></i> View PDF Report
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-info">
                <tr>
                    <th>S/NO</th>
                    <th>Client Name</th>
                    <th>Loan Type</th>
                    <th>Amount</th>
                    <th>Repayment Period</th>
                    <th>Purpose</th>
                    <th>Total Repayment</th>
                    <th>Daily Payment</th>
                    <th>Status</th>
                    <th class="date-col">Applied On</th>
                </tr>
            </thead>
            <tbody>
            <?php 
            $counter = 1;
            while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $counter++; ?></td>
                    <td><?= htmlspecialchars($row['client_fname'] . ' ' . $row['client_surname']); ?></td>
                    <td><?= htmlspecialchars($row['loan_type']); ?></td>
                    <td><?= number_format($row['amount'], 2); ?> TZS</td>
                    <td><?= htmlspecialchars($row['repayment_period']); ?> months</td>
                    <td><?= htmlspecialchars($row['purpose']); ?></td>
                    <td><?= number_format($row['total_repayment'], 2); ?> TZS</td>
                    <td><?= number_format($row['daily_payment'], 2); ?> TZS</td>
                    <td>
                        <?php
                        $status = $row['status'];
                        $badge = ($status == 'Approved') ? 'success' : (($status == 'Rejected') ? 'danger' : 'warning');
                        $icon = ($status == 'Approved') ? 'bi-check-circle-fill' : (($status == 'Rejected') ? 'bi-x-circle-fill' : 'bi-hourglass-split');
                        ?>
                        <span class="badge bg-<?= $badge ?>">
                            <i class="bi <?= $icon ?> me-1 status-icon"></i> <?= $status ?>
                        </span>
                    </td>
                    <td class="date-col"><?= date('d M Y', strtotime($row['application_date'])); ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>



    <div id="pdf-container">
        <iframe src="generate_loans_pdf.php" id="loanPDF"></iframe>
        <div class="pdf-buttons mt-3">
            <a href="generate_loans_pdf.php" class="btn btn-primary btn-custom" download>
                <i class="bi bi-download"></i> Download PDF
            </a>
            <button class="btn btn-outline-danger btn-custom" onclick="hidePDF()">
                <i class="bi bi-x-circle-fill"></i> Exit View
            </button>
        </div>
    </div>
</div>

<script>
    function showPDF() {
        document.getElementById('pdf-container').style.display = 'block';
        document.getElementById('loanPDF').src = 'generate_loans_pdf.php';
    }

    function hidePDF() {
        document.getElementById('pdf-container').style.display = 'none';
    }
</script>
</body>
</html>
