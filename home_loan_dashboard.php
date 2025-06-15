

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"> -->
    <style>
        body {
            background-color: #f8f9fa;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            font-family: 'Times New Roman', Times, serif;
        }
        .hero-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: left;
            padding: 2rem;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        .hero-text h1 {
            font-size: 3rem;
            font-weight: bold;
            color: #1E3A8A; /* Blue tone for a professional look */
        }
        .btn-custom {
            margin-top: 20px;
        }
        .separator {
            display: inline-block;
            vertical-align: middle;
            font-size: 1.5rem;
            margin: 0 10px;
        }
        .hero-image {
            display: flex;
            justify-content: flex-end;
            align-items: flex-end;
            padding-top: 50px;
            padding-right: 30px;
        }
        .hero-image img {
            width: 400px;
            max-width: 100%;
            height: auto;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        .feature-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 2px solid #1E3A8A;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
            height: 100%;
        }
        .feature-card:hover {
            transform: translateY(-3px);
        }
        .feature-icon {
            font-size: 1.75rem;
            color: #1E3A8A;
            margin-bottom: 0.75rem;
        }
        .feature-card h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
        }
        .feature-card p {
            font-size: 0.9rem;
            margin-bottom: 0;
        }
        .footer {
            text-align: center;
            padding: 15px;
            background-color: #1E3A8A;
            color: white;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container hero-section">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="hero-text">
                    <h1>Loan Management System</h1>
                    <div class="mt-4">
                        <a href="index.php" class="btn btn-primary btn-custom">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </a>
                        <span class="separator">|</span>
                        <a href="client_dashboard.php" class="btn btn-outline-primary btn-custom">
                            <i class="fas fa-user-plus me-2"></i>Register
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-center">
                <div class="hero-image">
                    <img src="images/unique_loan.jpeg" alt="Loan Management">
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-5 mb-5">
        <div class="row">
            <div class="col-md-4">
                <div class="feature-card text-center">
                    <i class="fas fa-shield-alt feature-icon"></i>
                    <h3>Secure Process</h3>
                    <p>Your data is protected with advanced encryption and security measures.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card text-center">
                    <i class="fas fa-bolt feature-icon"></i>
                    <h3>Fast Approval</h3>
                    <p>Get loan approval decisions quickly with our streamlined process.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card text-center">
                    <i class="fas fa-chart-line feature-icon"></i>
                    <h3>Track Progress</h3>
                    <p>Monitor your loan status and payments in real-time.</p>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container text-center">
            <p class="mb-0">Tanzania Loan Portal | &copy; Copyright 2025, All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
