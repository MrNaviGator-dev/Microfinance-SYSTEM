<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit();
}


// Database configuration
$host = 'localhost';
$db   = '2025';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    // Handle delete request
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
        $deleteId = (int) $_POST['delete_id'];
        $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
        $stmt->execute([$deleteId]);

        // Redirect to prevent form resubmission
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Fetch all contact messages
    $stmt = $pdo->query("SELECT * FROM contact_messages ORDER BY submitted_at DESC");
    $messages = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Hitilafu ya Database: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="sw">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Client Claims & Messages</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
      --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
    }

    body {
      background: linear-gradient(135deg, #f8f9fa 0%, #e3e8ec 100%);
      min-height: 100vh;
      color: var(--dark);
      font-family: 'Times New Roman', Times, serif;
    }

    .card {
      background: rgba(255, 255, 255, 0.95);
      border-radius: 20px;
      box-shadow: 0 10px 30px rgba(44, 105, 154, 0.1);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(72, 130, 158, 0.15);
      padding: 2rem;
      margin-bottom: 2rem;
    }

    .page-title {
      color: var(--primary);
      font-weight: 700;
      margin-bottom: 2rem;
      position: relative;
      padding-bottom: 1rem;
      text-align: center;
      font-family: 'Times New Roman', Times, serif;
    }

    .page-title::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 80px;
      height: 4px;
      background: var(--gradient);
      border-radius: 2px;
    }

    .table {
      border-radius: 15px;
      overflow: hidden;
      border: none;
    }

    .table thead {
      background: var(--gradient);
      color: white;
    }

    .table thead th {
      font-weight: 700;
      text-transform: uppercase;
      font-size: 0.85rem;
      letter-spacing: 0.5px;
      padding: 1rem;
      border: none;
      font-family: 'Times New Roman', Times, serif;
    }

    .table tbody tr {
      transition: all 0.3s ease;
    }

    .table tbody tr:hover {
      background-color: rgba(44, 105, 154, 0.05);
      transform: scale(1.01);
    }

    .table td {
      padding: 1rem;
      vertical-align: middle;
      border-color: rgba(0,0,0,0.05);
      font-family: 'Times New Roman', Times, serif;
    }

    .btn {
      padding: 0.5rem 1rem;
      border-radius: 10px;
      font-weight: 700;
      letter-spacing: 0.5px;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      font-family: 'Times New Roman', Times, serif;
    }

    .btn:hover {
      transform: translateY(-2px);
    }

    .btn-action {
      padding: 0.4rem 0.8rem;
      margin: 0.2rem;
    }

    .btn-danger {
      background: var(--danger);
      border: none;
    }

    .btn-primary {
      background: var(--gradient);
      border: none;
    }

    .message-text {
      max-width: 300px;
      white-space: pre-wrap;
      color: #4a5568;
      font-size: 0.95rem;
      line-height: 1.5;
      font-family: 'Times New Roman', Times, serif;
    }

    .empty-state {
      text-align: center;
      padding: 3rem;
      color: #718096;
      font-family: 'Times New Roman', Times, serif;
    }

    .empty-state i {
      font-size: 3rem;
      margin-bottom: 1rem;
      color: var(--secondary);
    }

    .modal-content {
      border-radius: 20px;
      border: none;
      box-shadow: 0 15px 35px rgba(0,0,0,0.2);
    }

    .modal-header {
      background: var(--gradient);
      color: white;
      border-radius: 20px 20px 0 0;
      font-family: 'Times New Roman', Times, serif;
    }

    .modal-footer {
      border-top: 1px solid rgba(0,0,0,0.05);
    }

    .form-control {
      border: 2px solid rgba(44, 105, 154, 0.1);
      border-radius: 12px;
      padding: 0.75rem 1rem;
      transition: all 0.3s ease;
    }

    .form-control:focus {
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(44, 105, 154, 0.1);
    }

    .back-btn {
      display: inline-flex;
      align-items: center;
      gap: 0.8rem;
      padding: 0.8rem 1.5rem;
      background: var(--gradient);
      color: white;
      text-decoration: none;
      font-weight: 600;
      font-size: 0.95rem;
      border-radius: 12px;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(44, 105, 154, 0.2);
    }

    .back-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 25px rgba(44, 105, 154, 0.25);
      color: white;
    }
  </style>
</head>
<body>

<div class="container py-5">
  <h2 class="page-title">Client Claims & Messages</h2>

  <div class="text-start mb-4">
    <a href="admin_home_dashboard.php" class="back-btn">
      <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table table-hover">
      <thead>
        <tr>
          <th>S/NO</th>
          <th>Full Name</th>
          <th>Email</th>
          <th>Subject</th>
          <th>Message</th>
          <th>Submitted At</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($messages) > 0): ?>
          <?php foreach ($messages as $index => $msg): ?>
            <tr>
              <td><?= $index + 1 ?></td>
              <td><?= htmlspecialchars($msg['name']) ?></td>
              <td><?= htmlspecialchars($msg['email']) ?></td>
              <td><?= htmlspecialchars($msg['subject']) ?></td>
              <td><?= nl2br(htmlspecialchars($msg['message'])) ?></td>
              <td><?= $msg['submitted_at'] ?></td>
              <td>
                <form method="POST" onsubmit="return confirm('Are you sure you want to delete this message?');" class="d-inline">
                  <input type="hidden" name="delete_id" value="<?= $msg['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm btn-action"><i class="fas fa-trash"></i> Delete</button>
                </form>
                <button class="btn btn-primary btn-sm btn-action" onclick="showSmsModal('<?= htmlspecialchars($msg['name']) ?>', '<?= htmlspecialchars($msg['phone']) ?>', '<?= htmlspecialchars($msg['message']) ?>')"><i class="fas fa-sms"></i> Send SMS</button>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="7">
              <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h4>No Messages Yet</h4>
                <p>When clients send messages, they will appear here.</p>
              </div>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>


  </div>
</div>

<!-- SMS Modal -->
<div class="modal fade" id="smsModal" tabindex="-1" aria-labelledby="smsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="smsModalLabel">
          <i class="fas fa-sms me-2"></i> Send SMS to Client
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="smsForm">
          <div class="mb-3">
            <label class="form-label">Client Name</label>
            <input type="text" class="form-control" id="clientName" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label">Phone Number</label>
            <input type="text" class="form-control" id="clientPhone" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label">Original Message</label>
            <textarea class="form-control" id="originalMessage" readonly rows="3"></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Your Reply</label>
            <textarea class="form-control" id="replyMessage" rows="4" required placeholder="Type your reply here..."></textarea>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">
          <i class="fas fa-times"></i> Close
        </button>
        <button type="button" class="btn btn-primary" onclick="sendSms()">
          <i class="fas fa-paper-plane"></i> Send SMS
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Bootstrap JS and custom scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function showSmsModal(name, phone, message) {
    document.getElementById('clientName').value = name;
    document.getElementById('clientPhone').value = phone;
    document.getElementById('originalMessage').value = message;
    document.getElementById('replyMessage').value = '';
    new bootstrap.Modal(document.getElementById('smsModal')).show();
}

function sendSms() {
    const phone = document.getElementById('clientPhone').value;
    const message = document.getElementById('replyMessage').value;

    if (!message.trim()) {
        alert('Please enter a message first');
        return;
    }

    fetch('../send_sms.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `phone=${encodeURIComponent(phone)}&message=${encodeURIComponent(message)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('SMS sent successfully!');
            bootstrap.Modal.getInstance(document.getElementById('smsModal')).hide();
        } else {
            alert('Error sending SMS: ' + data.message);
        }
    })
    .catch(error => {
        alert('Error sending SMS: ' + error);
    });
}
</script>

</body>
</html>
