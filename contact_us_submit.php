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
        $phone = htmlspecialchars(trim($_POST['phone']));
        $subject = htmlspecialchars(trim($_POST['subject']));
        $message = htmlspecialchars(trim($_POST['message']));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $successMessage = "<span class='text-danger'>⚠ Invalid email format.</span>";
        } else {
            // Insert into database
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, phone, subject, message, submitted_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$name, $email, $phone, $subject, $message]);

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
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Contact Us - Loan Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <style>
    body {
      background-color: #f8fafc;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
    }

    .navbar {
      background: #00008B;
      padding: 1rem 2rem;
      margin-bottom: 2rem;
    }

    .navbar-brand {
      color: white;
      font-weight: 600;
      font-size: 1.25rem;
    }

    .section-title {
      font-size: 2.5rem;
      font-weight: 800;
      color: #00008B;
      margin-bottom: 0.5rem;
      position: relative;
      display: inline-block;
    }

    .section-title:after {
      content: '';
      position: absolute;
      bottom: -10px;
      left: 0;
      width: 60px;
      height: 4px;
      background: #00008B;
      border-radius: 2px;
    }

    .contact-card {
      background: white;
      border-radius: 16px;
      padding: 2rem;
      height: 100%;
      border: none;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
      transition: transform 0.3s ease;
    }

    .contact-card:hover {
      transform: translateY(-5px);
    }

    .info-icon {
      width: 40px;
      height: 40px;
      background: rgba(0, 0, 139, 0.1);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #00008B;
      margin-right: 1rem;
    }

    .map-responsive {
      overflow: hidden;
      padding-bottom: 56.25%;
      position: relative;
      height: 0;
      border-radius: 12px;
    }

    .map-responsive iframe {
      left: 0;
      top: 0;
      height: 100%;
      width: 100%;
      position: absolute;
      border-radius: 12px;
    }

    .contact-form {
      background: white;
      padding: 2rem;
      border-radius: 16px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
    }

    .form-control {
      border: 2px solid #e2e8f0;
      padding: 0.75rem;
      border-radius: 8px;
      transition: all 0.3s ease;
    }

    .form-control:focus {
      border-color: #00008B;
      box-shadow: 0 0 0 2px rgba(0, 0, 139, 0.1);
    }

    .btn-primary {
      background-color: #00008B;
      border: none;
      padding: 0.75rem 2rem;
      border-radius: 8px;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .btn-primary:hover {
      background-color: #000066;
      transform: translateY(-2px);
    }

    .contact-info-item {
      display: flex;
      align-items: center;
      margin-bottom: 1.5rem;
    }

    .contact-info-text {
      color: #1a365d;
    }

    .contact-info-text strong {
      display: block;
      font-size: 1.1rem;
      margin-bottom: 0.25rem;
    }

    .success-message {
      padding: 1rem;
      border-radius: 8px;
      margin-bottom: 1.5rem;
      background-color: rgba(0, 0, 139, 0.1);
      border-left: 4px solid #00008B;
    }

    .error-message {
      padding: 1rem;
      border-radius: 8px;
      margin-bottom: 1.5rem;
      background-color: #fff5f5;
      border-left: 4px solid #dc2626;
    }
  </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="container">
            <span class="navbar-brand mx-auto">Contact Us</span>
        </div>
    </nav>

    <div class="container">
        <div class="text-center mb-5">
            <h1 class="section-title">Get in Touch</h1>
            <p class="text-muted mt-4">We're here to help and answer any questions you might have</p>
        </div>

        <div class="row g-4 mb-5">
            <!-- Contact Information -->
            <div class="col-md-6">
                <div class="contact-card">
                    <h3 class="mb-4" style="color: #00008B;">Contact Information</h3>
                    
                    <div class="contact-info-item">
                        <div class="info-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="contact-info-text">
                            <strong>Location</strong>
                            <span>Mianzini, Arusha</span>
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <div class="info-icon">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div class="contact-info-text">
                            <strong>Phone</strong>
                            <span>+255 716 294 829</span>
                        </div>
                    </div>

                    <div class="contact-info-item">
                        <div class="info-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="contact-info-text">
                            <strong>Email</strong>
                            <span>info@loaninst.co.tz</span>
                        </div>
                    </div>

                    <div class="mt-4">
                        <h4 style="color: #00008B;">Our Mission</h4>
                        <p class="text-muted">To empower individuals and businesses by providing accessible and reliable loan services tailored to their needs.</p>
                    </div>
                </div>
            </div>

            <!-- Map -->
            <div class="col-md-6">
                <div class="contact-card">
                    <h3 class="mb-4" style="color: #00008B;">Find Us</h3>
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
        <div class="contact-form mb-5">
            <h3 class="mb-4" style="color: #00008B;">Send Us a Message</h3>

            <?php if (!empty($successMessage)): ?>
                <div class="<?= strpos($successMessage, 'danger') !== false ? 'error-message' : 'success-message' ?>">
                    <?= $successMessage ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="row g-4 mb-3">
                    <div class="col-md-4">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" name="name" id="name" class="form-control" placeholder="Your name" required>
                    </div>
                    <div class="col-md-4">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" name="email" id="email" class="form-control" placeholder="your.email@example.com" required>
                    </div>
                    <div class="col-md-4">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" name="phone" id="phone" class="form-control" placeholder="+255 XXX XXX XXX" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="subject" class="form-label">Subject</label>
                    <input type="text" name="subject" id="subject" class="form-control" placeholder="How can we help you?" required>
                </div>

                <div class="mb-4">
                    <label for="message" class="form-label">Message</label>
                    <textarea name="message" id="message" rows="5" class="form-control" placeholder="Your message here..." required></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane me-2"></i>Send Message
                </button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
