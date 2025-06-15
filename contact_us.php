<?php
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

$successMessage = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $pdo = new PDO($dsn, $user, $pass, $options);

        // Validate and clean inputs
        $name = htmlspecialchars(trim($_POST['name']));
        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        $subject = htmlspecialchars(trim($_POST['subject']));
        $message = htmlspecialchars(trim($_POST['message']));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $successMessage = "<span class='text-danger'>⚠ Invalid email format.</span>";
        } else {
            // Insert into database
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message, submitted_at) VALUES (?, ?, ?, ?, NOW())");
            $stmt->execute([$name, $email, $subject, $message]);

            $successMessage = "<span class='text-primary fw-bold'>✅ Thank you! We have received your message. We will get back to you as soon as possible.</span>";
        }
    } catch (PDOException $e) {
        $successMessage = "<span class='text-danger'>Database Error: " . $e->getMessage() . "</span>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Contact Us - Loan Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: #f8f9fa;
      font-family: 'Times New Roman', Times, serif;
    }
    .map-responsive {
      overflow: hidden;
      padding-bottom: 56.25%;
      position: relative;
      height: 0;
    }
    .map-responsive iframe {
      left: 0;
      top: 0;
      height: 100%;
      width: 100%;
      position: absolute;
    }
    .card {
      border-radius: 1rem;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .section-title {
      font-weight: bold;
      color: #0d6efd;
    }
  </style>
</head>
<body>

<div class="container my-5">
  <h2 class="text-center section-title mb-4">Contact Us</h2>

  <div class="row">
    <div class="col-md-6 mb-4">
      <div class="card p-4">
        <h4 class="section-title">Our Mission</h4>
        <p>To empower individuals and businesses by providing accessible and reliable loan services tailored to their needs.</p>
        <hr>
        <h5 class="section-title">Contact Information</h5>
        <p><strong>📍 Location:</strong> Mianzini, Arusha</p>
        <p><strong>📞 Phone:</strong> +255 716 294 829</p>
        <p><strong>✉ Email:</strong> info@loaninst.co.tz</p>
      </div>
    </div>

    <div class="col-md-6 mb-4">
      <div class="card p-3">
        <h5 class="section-title">Find Us on the Map</h5>
        <div class="map-responsive">
          <iframe 
            src="https://www.google.com/maps?q=Mianzini,Arusha,Tanzania&output=embed"
            frameborder="0" allowfullscreen>
          </iframe>
        </div>
      </div>
    </div>
  </div>

  <!-- Contact Form -->
  <div class="card p-4 mt-4">
    <h4 class="section-title">Send Us a Message</h4>

    <?php if (!empty($successMessage)): ?>
      <div class="mb-3">
        <?= $successMessage ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="row mb-3">
        <div class="col-md-6">
          <label for="name" class="form-label">Full Name</label>
          <input type="text" name="name" id="name" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label for="email" class="form-label">Email Address</label>
          <input type="email" name="email" id="email" class="form-control" required>
        </div>
      </div>

      <div class="mb-3">
        <label for="subject" class="form-label">Subject</label>
        <input type="text" name="subject" id="subject" class="form-control" required>
      </div>

      <div class="mb-3">
        <label for="message" class="form-label">Message</label>
        <textarea name="message" id="message" rows="5" class="form-control" required></textarea>
      </div>

      <button type="submit" class="btn btn-primary">Send Message</button>
    </form>
  </div>
</div>

</body>
</html>
