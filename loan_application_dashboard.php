<?php
session_start();
require_once 'connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loan Application Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <!-- <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet"> -->
    <style>
        :root {
            --primary-color: #4F46E5;
            --primary-dark: #4338CA;
            --primary-light: #EEF2FF;
            --secondary-color: #EC4899;
            --text-dark: #1F2937;
            --text-light: #6B7280;
            --background: #F9FAFB;
            --white: #FFFFFF;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            background: var(--background);
            min-height: 100vh;
            color: var(--text-dark);
            line-height: 1.6;
        }

        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 3rem 1.5rem;
        }

        .header {
            text-align: center;
            margin-bottom: 4rem;
            padding: 2rem;
            background: var(--white);
            border-radius: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .header h1 {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .header p {
            color: var(--text-light);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
        }

        .options-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .option-card {
            background: var(--white);
            border-radius: 20px;
            padding: 2.5rem;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .option-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary-light) 0%, rgba(255,255,255,0) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .option-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary-color);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }

        .option-card:hover::before {
            opacity: 1;
        }

        .option-card .icon {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            position: relative;
        }

        .option-card h3 {
            color: var(--text-dark);
            font-weight: 600;
            font-size: 1.5rem;
            margin-bottom: 1rem;
            position: relative;
        }

        .option-card p {
            color: var(--text-light);
            margin-bottom: 2rem;
            position: relative;
        }

        .btn-apply {
            background: var(--primary-color);
            color: var(--white);
            padding: 1rem 2rem;
            border-radius: 12px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            position: relative;
            border: none;
            gap: 0.5rem;
        }

        .btn-apply:hover {
            background: var(--primary-dark);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--text-light);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            padding: 0.5rem 1rem;
            border-radius: 8px;
        }

        .back-link:hover {
            color: var(--primary-color);
            background: var(--primary-light);
            text-decoration: none;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 2rem 1rem;
            }

            .header {
                padding: 1.5rem;
                margin-bottom: 2rem;
            }

            .header h1 {
                font-size: 2rem;
            }

            .option-card {
                padding: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1>Loan Application</h1>
            <p>Choose your preferred method to apply for a loan</p>
        </div>

        <div class="options-grid">
            <div class="option-card">
                <div class="icon">
                    <i class="bi bi-person-plus-fill"></i>
                </div>
                <h3>New Application</h3>
                <p>Apply online by filling out our digital form. Fast, secure, and convenient.</p>
                <a href="clients_register.php" class="btn-apply">
                    <i class="bi bi-arrow-right-circle"></i>
                    Start Application
                </a>
            </div>

            <div class="option-card">
                <div class="icon">
                    <i class="bi bi-cloud-upload-fill"></i>
                </div>
                <h3>Upload Filled Form</h3>
                <p>Already have a filled application form? Upload it here for processing.</p>
                <a href="upload_filled_form.php" class="btn-apply">
                    <i class="bi bi-upload"></i>
                    Upload Form
                </a>
            </div>
        </div>

        <div class="text-center">
            <a href="client_dashboard.php" class="back-link">
                <i class="bi bi-arrow-left"></i>
                Return to Dashboard
            </a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
