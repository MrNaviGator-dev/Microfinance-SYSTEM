<?php

require_once 'connect.php';

// Get search query if any
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$hasSearched = isset($_GET['search']);
$searchError = '';

// Only fetch data if search is performed and not empty
if ($hasSearched) {
    if (empty($search)) {
        $searchError = 'Please enter a client name to search';
        $hasSearched = false;
    } else if (strlen($search) < 3) {
        $searchError = 'Please enter at least 3 characters';
        $hasSearched = false;
    } else {
        $query = "SELECT c.fname, c.surname, c.phoneNumber, l.loan_type, l.amount, l.repayment_period, 
                 l.total_repayment, l.daily_payment, l.application_date 
                 FROM clients1 c 
                 INNER JOIN loan_applications l ON c.id = l.client_id 
                 WHERE CONCAT(c.fname, ' ', c.surname) LIKE ? 
                 ORDER BY l.application_date DESC";

        $stmt = $conn->prepare($query);
        $searchTerm = "%$search%";
        $stmt->bind_param("s", $searchTerm);
        $stmt->execute();
        $result = $stmt->get_result();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipts Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3f37c9;
            --accent-color: #4895ef;
            --success-color: #4cc9f0;
            --text-color: #2b2d42;
            --text-muted: #6c757d;
            --bg-color: #f8f9fa;
            --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        }

        body {
            background-color: var(--bg-color);
            font-family: 'Poppins', sans-serif;
            color: var(--text-color);
            line-height: 1.6;
        }

        .container {
            max-width: 1400px;
            padding: 2rem;
        }
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            padding: 2rem;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 300px;
            height: 100%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1));
            pointer-events: none;
        }
        .dashboard-header h2 {
            margin-bottom: 0;
            font-weight: 600;
        }
        .search-box {
            position: relative;
            max-width: 500px;
            margin: 20px auto;
        }
        .search-box input {
            padding: 1rem 3.5rem;
            border-radius: 30px;
            border: none;
            box-shadow: var(--card-shadow);
            font-size: 1rem;
            transition: all 0.3s ease;
            background-color: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            width: 100%;
        }
        .search-btn {
            border-radius: 30px;
            padding: 12px 25px;
            background: #0061f2;
            border: none;
            transition: all 0.3s ease;
            white-space: nowrap;
        }
        .search-btn:hover {
            background: #0056d6;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,97,242,0.2);
        }
        .search-box input:focus {
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            outline: none;
        }
        .search-box .fa-search {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            font-size: 1.1rem;
        }
        .table-container {
            background-color: #fff;
            border-radius: 20px;
            box-shadow: var(--card-shadow);
            padding: 1.5rem;
            margin-bottom: 2rem;
            overflow: hidden;
        }

        .table thead th {
            background-color: rgba(67, 97, 238, 0.05);
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            padding: 1rem;
            border-bottom: 2px solid var(--primary-color);
        }

        .table tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.02);
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
        }
        .table {
            margin-bottom: 0;
            vertical-align: middle;
        }
        .table thead th {
            border-bottom: 2px solid #e3e6f0;
            font-weight: 600;
            color: #4a5568;
        }
        .table td {
            vertical-align: middle;
        }
        .btn-print {
            border-radius: 20px;
            padding: 0.5rem 1.25rem;
            transition: all 0.3s ease;
            background: var(--primary-color);
            border: none;
            font-size: 0.9rem;
            font-weight: 500;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-print i {
            font-size: 1rem;
        }
        .btn-print:hover {
            background: #0056d6;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,97,242,0.2);
        }
        .btn-back {
            position: absolute;
            top: 1.5rem;
            left: 1.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 20px;
            background: rgba(255,255,255,0.15);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            transition: all 0.3s ease;
            backdrop-filter: blur(5px);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            text-decoration: none;
        }

        .btn-back i {
            transition: transform 0.3s ease;
        }

        .btn-back:hover i {
            transform: translateX(-3px);
        }
        .btn-back:hover {
            background: rgba(255,255,255,0.3);
            color: white;
            text-decoration: none;
        }
        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(to right, var(--primary-color), var(--accent-color));
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
        }
        .stat-card h3 {
            color: #4a5568;
            font-size: 1rem;
            margin-bottom: 10px;
        }
        .stat-card .number {
            font-size: 1.5rem;
            font-weight: 600;
            color: #0061f2;
        }
        @media print {
            .no-print {
                display: none;
            }
            .receipt {
                border: 1px solid #ddd;
                padding: 15px;
                margin: 10px;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="container mt-4">
        <div class="dashboard-header no-print position-relative">
            <a href="main_dashboard.php" class="btn btn-back">
                <i class="fas fa-arrow-left me-2"></i> Back to Dashboard
            </a>
            <h2 class="text-center">Receipts Dashboard</h2>
            <form method="GET" class="search-box mb-4">
                <div class="d-flex flex-column">
                    <div class="d-flex">
                        <div class="position-relative flex-grow-1">
                            <i class="fas fa-search"></i>
                            <input type="text" name="search" class="form-control <?php echo $searchError ? 'is-invalid' : ''; ?>" 
                                   placeholder="Enter at least 3 characters of client name..." 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   minlength="3" required>
                        </div>
                        <button type="submit" class="btn btn-primary ms-2 search-btn">
                            Search
                        </button>
                    </div>
                    <?php if ($searchError): ?>
                    <div class="text-danger mt-2">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($searchError); ?>
                    </div>
                    <?php endif; ?>
            </form>
        </div>

        <?php if ($hasSearched && $result->num_rows > 0): ?>
        <!-- Statistics Cards -->
        <div class="dashboard-stats no-print">
            <?php
            // Get total number of records
            $total = $result->num_rows;
            
            // Calculate total amount
            $result->data_seek(0);
            $total_amount = 0;
            while($row = $result->fetch_assoc()) {
                $total_amount += $row['amount'];
            }
            $result->data_seek(0);
            ?>
            <div class="stat-card">
                <h3>Search Results</h3>
                <div class="number"><?php echo number_format($total); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Amount</h3>
                <div class="number">Ksh <?php echo number_format($total_amount, 2); ?></div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (!$hasSearched): ?>
        <div class="text-center p-5 bg-white rounded-3 shadow-sm">
            <div class="mb-4">
                <i class="fas fa-search fa-3x" style="color: var(--primary-color); opacity: 0.8;"></i>
            </div>
            <h3 style="color: var(--text-color); font-weight: 600;">Search for a Client</h3>
            <p style="color: var(--text-muted);">Enter at least 3 characters of the client's name to search</p>
        </div>
        <?php elseif ($hasSearched && $result->num_rows === 0): ?>
        <div class="text-center p-5 bg-white rounded-3 shadow-sm">
            <div class="mb-4">
                <i class="fas fa-exclamation-circle fa-3x" style="color: var(--text-muted);"></i>
            </div>
            <h3 style="color: var(--text-color); font-weight: 600;">No Results Found</h3>
            <p style="color: var(--text-muted);">We couldn't find any clients matching your search. Try a different name or check the spelling.</p>
        </div>
        <?php elseif ($hasSearched && $result->num_rows > 0): ?>
        <div class="table-container">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>S/NO</th>
                            <th>Client Name</th>
                            <th>Phone Number</th>
                            <th>Loan Type</th>
                            <th>Amount</th>
                            <th>Repayment Period</th>
                            <th>Total Repayment</th>
                            <th>Daily Payment</th>
                            <th>Application Date</th>
                            <th class="no-print">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $counter = 1;
                        while($row = $result->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?php echo $counter++; ?></td>
                            <td><?php echo htmlspecialchars($row['fname'] . ' ' . $row['surname']); ?></td>
                            <td><?php echo htmlspecialchars($row['phoneNumber']); ?></td>
                            <td><?php echo htmlspecialchars($row['loan_type']); ?></td>
                            <td><?php echo number_format($row['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($row['repayment_period']); ?></td>
                            <td><?php echo number_format($row['total_repayment'], 2); ?></td>
                            <td><?php echo number_format($row['daily_payment'], 2); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($row['application_date'])); ?></td>
                            <td class="no-print">
                                <form method="post" action="generate_receipt_pdf.php" style="display: inline;">
                                    <input type="hidden" name="clientName" value="<?php echo htmlspecialchars($row['fname'] . ' ' . $row['surname']); ?>">
                                    <input type="hidden" name="phoneNumber" value="<?php echo htmlspecialchars($row['phoneNumber']); ?>">
                                    <input type="hidden" name="loanType" value="<?php echo htmlspecialchars($row['loan_type']); ?>">
                                    <input type="hidden" name="amount" value="<?php echo number_format($row['amount'], 2); ?>">
                                    <input type="hidden" name="repaymentPeriod" value="<?php echo htmlspecialchars($row['repayment_period']); ?>">
                                    <input type="hidden" name="totalRepayment" value="<?php echo number_format($row['total_repayment'], 2); ?>">
                                    <input type="hidden" name="dailyPayment" value="<?php echo number_format($row['daily_payment'], 2); ?>">
                                    <input type="hidden" name="applicationDate" value="<?php echo date('Y-m-d', strtotime($row['application_date'])); ?>">
                                    <button type="submit" class="btn btn-primary btn-sm btn-print">
                                        <i class="fas fa-receipt"></i> Generate Receipt
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>