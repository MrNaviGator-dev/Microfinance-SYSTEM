<?php
require_once 'connect.php';

// Initialize variables with default values
$totalClients = 0;
$activeLoans = 0;
$totalDisbursed = 0;

// Get total number of clients from clients1 table
$clientsQuery = "SELECT COUNT(DISTINCT id) as total_clients FROM clients1";
$clientsResult = $conn->query($clientsQuery);
if ($clientsResult && $clientsResult->num_rows > 0) {
    $totalClients = $clientsResult->fetch_assoc()['total_clients'];
}

// Get number of active loans from loan_applications
$activeLoansQuery = "SELECT 
    COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_loans,
    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_loans,
    COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_loans,
    SUM(CASE WHEN status = 'approved' THEN amount ELSE 0 END) as total_disbursed
    FROM loan_applications";
$loansResult = $conn->query($activeLoansQuery);
if ($loansResult && $loansResult->num_rows > 0) {
    $loanStats = $loansResult->fetch_assoc();
    $activeLoans = $loanStats['approved_loans'] + $loanStats['pending_loans'];
    $totalDisbursed = $loanStats['total_disbursed'] ?? 0;
}

// Format the total disbursed amount
$formattedAmount = number_format($totalDisbursed, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Clients Dashboard</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet" />
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <style>
    :root {
      --primary-color: #00008B;
      --secondary-color: #000066;
      --accent-color: #0000CD;
      --success-color: #00875a;
      --warning-color: #ff991f;
      --danger-color: #de350b;
      --background-color: #f4f5f7;
      --text-primary: #172b4d;
      --text-secondary: #5e6c84;
      --nav-bg: #00008B;
      --nav-text: #ffffff;
      --card-border: #deebff;
    }

    body {
      background: var(--background-color);
      font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
      min-height: 100vh;
      color: var(--text-primary);
    }

    .navbar {
      background: var(--nav-bg);
      padding: 18px 25px;
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.15);
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .navbar-brand img {
      height: 40px;
      width: auto;
    }

    .nav-link {
      color: var(--nav-text) !important;
      font-weight: 600;
      font-size: 16.5px;
      padding: 12px 20px;
      border-radius: 8px;
      margin: 0 5px;
      transition: all 0.2s ease;
      letter-spacing: 0.3px;
    }

    .nav-link:hover {
      color: var(--nav-text) !important;
      background: rgba(255, 255, 255, 0.15);
      transform: translateY(-1px);
    }

    .nav-link i {
      font-size: 1.2em;
      margin-right: 6px;
    }

    .dashboard-card {
      background: white;
      padding: 1rem;
      border-radius: 0.75rem;
      border: 1px solid var(--card-border);
      box-shadow: 0 1px 3px rgba(0, 82, 204, 0.05);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
      margin-bottom: 1rem;
      font-size: 0.9rem;
    }

    .dashboard-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 82, 204, 0.1);
      border-color: var(--accent-color);
    }

    .stats-card {
      background: white;
      color: var(--text-primary);
      padding: 1rem;
      border-radius: 0.75rem;
      margin-bottom: 1rem;
      border: 2px solid var(--card-border);
      position: relative;
      overflow: hidden;
      transition: all 0.3s ease;
      font-size: 0.9rem;
    }

    .stats-card:hover {
      border-color: var(--accent-color);
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 82, 204, 0.1);
    }

    .stats-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 4px;
      height: 100%;
      background: var(--primary-color);
    }

    .stats-card i {
      font-size: 1.5rem;
      color: var(--primary-color);
      margin-bottom: 0.75rem;
      display: block;
    }

    .stats-card h3 {
      font-size: 1rem;
      color: var(--text-secondary);
      margin-bottom: 0.5rem;
    }

    .stats-card h2 {
      font-size: 1.4rem;
      font-weight: 600;
      margin: 0;
    }

    .table {
      margin: 0;
    }

    .table thead th {
      border-bottom: 2px solid #e2e8f0;
      color: var(--text-secondary);
      font-weight: 500;
      text-transform: uppercase;
      font-size: 0.75rem;
      letter-spacing: 0.05em;
    }

    .table td {
      padding: 0.4rem;
      vertical-align: middle;
      color: var(--text-primary);
      border-bottom: 1px solid #e2e8f0;
      font-size: 0.8rem;
    }

    .badge {
      padding: 0.4em 0.8em;
      font-weight: 500;
      font-size: 0.7rem;
    }

    .btn {
      padding: 0.15rem 0.5rem;
      font-weight: 400;
      border-radius: 0.25rem;
      transition: all 0.2s ease;
      font-size: 0.75rem;
      line-height: 1.2;
      margin: 0;
    }

    .btn-primary {
      background: var(--primary-color);
      border: none;
      min-width: 45px;
    }

    .btn-primary:hover {
      background: var(--secondary-color);
      transform: translateY(-1px);
      box-shadow: 0 2px 4px rgba(0, 0, 139, 0.1);
    }

    .btn-danger {
      background: var(--danger-color);
      border: none;
    }

    .pdf-section, #dynamic-content {
      display: none;
      margin-top: 1.5rem;
      background: white;
      border-radius: 1rem;
      padding: 1.5rem;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    iframe {
      width: 100%;
      height: 600px;
      border-radius: 0.5rem;
      border: 1px solid #e2e8f0;
    }

    .action-buttons {
      margin-top: 1.5rem;
      text-align: right;
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
  <div class="container">
    <a class="navbar-brand" href="#"><img src="" width="45" /></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse justify-content-center" id="navbarNav">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" href="home_loan_dashboard.php"><i class="bi bi-house-door me-2"></i>Home</a></li>
        <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-cash-coin me-2"></i>Apply for Loan</a></li>
        <li class="nav-item"><a class="nav-link" href="#"><i class="bi bi-hourglass-split me-2"></i>Application Status</a></li>
        <li class="nav-item"><a class="nav-link" href="#" onclick="showPDF(); return false;"><i class="bi bi-file-earmark-arrow-down me-2"></i>Download Form</a></li>
        <li class="nav-item"><a class="nav-link" href="#" onclick="loadAboutUs(); return false;"><i class="bi bi-info-circle me-2"></i>About Us</a></li>
        <li class="nav-item"><a class="nav-link" href="#" onclick="loadContactUs(); return false;"><i class="bi bi-envelope me-2"></i>Contact Us</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container py-5">

  <!-- Main Dashboard Section -->
  <div id="main-dashboard">
    <div class="row mb-4">
      <div class="col-md-4">
        <div class="stats-card">
          <i class="bi bi-people"></i>
          <h3>Total Clients</h3>
          <h2><?php echo number_format($totalClients); ?></h2>
        </div>
      </div>
      <div class="col-md-4">
        <div class="stats-card">
          <i class="bi bi-file-earmark-text"></i>
          <h3>Active Loans</h3>
          <h2><?php echo number_format($activeLoans); ?></h2>
        </div>
      </div>
      <div class="col-md-4">
        <div class="stats-card">
          <i class="bi bi-graph-up"></i>
          <h3>Total Disbursed</h3>
          <h2>Tshs <?php echo number_format($totalDisbursed, 2); ?>/=</h2>
        </div>
      </div>
    </div>

    <div class="dashboard-card">
      <h2>Recent Applications</h2>
      <table class="table table-hover">
        <thead><tr><th>CLIENT ID</th><th>Loan Type</th><th>Amount</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
          <?php
          // Fetch recent loan applications
          $recentLoansQuery = "SELECT * FROM loan_applications LIMIT 5";
          
          if (!$recentLoansResult = $conn->query($recentLoansQuery)) {
              echo '<tr><td colspan="5" class="text-center text-danger">Error executing query: ' . $conn->error . '</td></tr>';
          } else {
              if ($recentLoansResult->num_rows > 0) {
                  while ($loan = $recentLoansResult->fetch_assoc()) {
                      $statusClass = '';
                      $status = isset($loan['status']) ? strtolower($loan['status']) : 'pending';
                      
                      switch($status) {
                          case 'approved':
                              $statusClass = 'bg-success';
                              break;
                          case 'pending':
                              $statusClass = 'bg-warning';
                              break;
                          case 'rejected':
                              $statusClass = 'bg-danger';
                              break;
                          default:
                              $statusClass = 'bg-secondary';
                      }
                      
                      $clientId = !empty($loan['client_id']) ? 'T-' . str_pad($loan['client_id'], 4, '0', STR_PAD_LEFT) : 'N/A';
                      
                      $loanType = !empty($loan['loan_type']) ? $loan['loan_type'] : 'N/A';
                      $amount = !empty($loan['amount']) ? number_format($loan['amount'], 2) : '0.00';
                      $loanId = !empty($loan['id']) ? $loan['id'] : 0;
                      ?>
                      <tr>
                          <td><?php echo htmlspecialchars($clientId); ?></td>
                          <td><?php echo htmlspecialchars($loanType); ?></td>
                          <td>Tshs <?php echo $amount; ?>/=</td>
                          <td><span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($status); ?></span></td>
                          <td>
                              <?php
                              $buttonClass = '';
                              $buttonText = '';
                              switch($status) {
                                  case 'approved':
                                      $buttonClass = 'btn-success';
                                      $buttonText = 'Active';
                                      break;
                                  case 'rejected':
                                      $buttonClass = 'btn-danger';
                                      $buttonText = 'Denied';
                                      break;
                                  default:
                                      $buttonClass = 'btn-warning';
                                      $buttonText = 'Pending';
                              }
                              ?>
                              <button class="btn btn-sm <?php echo $buttonClass; ?>">
                                  <?php echo $buttonText; ?>
                              </button>
                          </td>
                      </tr>
                      <?php
                  }
              } else {
                  echo '<tr><td colspan="5" class="text-center">No recent applications found</td></tr>';
              }
          }
          ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- PDF View Section -->
  <div class="pdf-section" id="pdf-section">
    <h4>Loan Application Form</h4>
    <iframe src="forms/clients_download.pdf"></iframe>
    <div class="action-buttons">
      <a href="forms/clients_download.pdf" download class="btn btn-primary me-2">
        <i class="bi bi-download me-1"></i> Download
      </a>
      <button class="btn btn-danger" onclick="hidePDF()">
        <i class="bi bi-x-circle me-1"></i> Close
      </button>
    </div>
  </div>

  <!-- Dynamic Content Area -->
  <div id="dynamic-content"></div>
</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
  AOS.init({ duration: 800, once: true });

  function backToDashboard() {
    document.getElementById('dynamic-content').style.display = 'none';
    document.getElementById('main-dashboard').style.display = 'block';
  }

  function closeContactUs() {
    document.getElementById('dynamic-content').style.display = 'none';
    document.getElementById('main-dashboard').style.display = 'block';
  }

  function showPDF() {
    document.getElementById('main-dashboard').style.display = 'none';
    document.getElementById('dynamic-content').style.display = 'none';
    document.getElementById('pdf-section').style.display = 'block';
    AOS.refresh();
  }

  function hidePDF() {
    document.getElementById('pdf-section').style.display = 'none';
    document.getElementById('main-dashboard').style.display = 'block';
  }

  function loadAboutUs() {
    var xhr = new XMLHttpRequest();
    xhr.open("GET", "about_us.php", true);
    xhr.onreadystatechange = function() {
      if (xhr.readyState == 4 && xhr.status == 200) {
        document.getElementById("dynamic-content").innerHTML = xhr.responseText + 
        '<div class="action-buttons mt-4 text-end">' +
        '<button class="btn btn-danger" onclick="closeAboutUs()">' +
        '<i class="bi bi-x-lg me-1"></i>Close' +
        '</button>' +
        '</div>';
        document.getElementById('pdf-section').style.display = 'none';
        document.getElementById('main-dashboard').style.display = 'none';
        document.getElementById("dynamic-content").style.display = 'block';
      }
    };
    xhr.send();
  }

  function closeAboutUs() {
    document.getElementById('dynamic-content').style.display = 'none';
    document.getElementById('main-dashboard').style.display = 'block';
  }

  function loadContactUs() {
    var xhr = new XMLHttpRequest();
    xhr.open("GET", "contact_us_submit.php", true);
    xhr.onreadystatechange = function() {
      if (xhr.readyState == 4 && xhr.status == 200) {
        document.getElementById("dynamic-content").innerHTML = 
        '<div class="position-relative">' +
        '<button class="btn btn-danger position-absolute top-0 end-0" onclick="closeContactUs()">' +
        '<i class="bi bi-x-lg me-1"></i>Close' +
        '</button>' +
        xhr.responseText +
        '</div>';
        document.getElementById('pdf-section').style.display = 'none';
        document.getElementById('main-dashboard').style.display = 'none';
        document.getElementById("dynamic-content").style.display = 'block';
      }
    };
    xhr.send();
  }
</script>

</body>
</html>
