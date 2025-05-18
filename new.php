<?php
session_start();
// Hakikisha unaangalia kama user ame-login
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Client Dashboard</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css">
  <style>
    body {
      background-color: #f4f4f4;
    }

    .top-bar {
      background-color: #1e3d8f;
      padding: 10px 0;
    }

    .menu-btn {
      background-color: #2196f3;
      color: white;
      margin: 0 5px;
      border-radius: 8px;
      padding: 10px 20px;
      border: none;
      display: flex;
      align-items: center;
      font-weight: bold;
      transition: 0.3s;
    }

    .menu-btn i {
      margin-right: 8px;
    }

    .menu-btn:hover {
      background-color: #0d8bf2;
    }

    #dynamic-content {
      display: none;
      padding: 20px;
    }

    #main-dashboard {
      padding: 30px;
    }

    .logo-img {
      width: 70px;
      height: auto;
    }
  </style>
</head>
<body>

<!-- Top Navigation Bar -->
<div class="top-bar d-flex justify-content-between align-items-center px-4">
  <img src="logo.png" class="logo-img" alt="Logo">

  <div class="d-flex align-items-center">
    <button class="menu-btn" onclick="showDashboard()">
      <i class="bi bi-house-door"></i> HOME
    </button>
    <button class="menu-btn" onclick="loadContent('apply_loan.php')">
      <i class="bi bi-file-earmark-text"></i> APPLY FOR LOAN
    </button>
    <button class="menu-btn" onclick="loadContent('loan_status.php')">
      <i class="bi bi-check-square"></i> APPLICATIONS STATUS
    </button>
    <button class="menu-btn" onclick="loadContent('download_form.php')">
      <i class="bi bi-download"></i> DOWNLOAD FORM
    </button>
    <button class="menu-btn" onclick="loadAboutUs()">
      <i class="bi bi-info-circle"></i> ABOUT-US
    </button>
  </div>

  <img src="logo.png" class="logo-img" alt="Logo">
</div>

<!-- Main Dashboard Section -->
<div id="main-dashboard">
  <div class="container text-center mt-5">
    <h2>Welcome to Client Dashboard</h2>
    <p>Use the navigation above to interact with the loan system.</p>
  </div>
</div>

<!-- Dynamic Section Loaded via JS -->
<div id="dynamic-content" class="container"></div>

<script>
function loadAboutUs() {
  document.getElementById('main-dashboard').style.display = 'none';
  document.getElementById('dynamic-content').style.display = 'block';
  document.getElementById('dynamic-content').innerHTML = '<p class="text-center text-muted">Loading About Us...</p>';

  fetch('about_us.php')
    .then(response => response.text())
    .then(data => {
      document.getElementById('dynamic-content').innerHTML = data;
    })
    .catch(error => {
      document.getElementById('dynamic-content').innerHTML = '<div class="alert alert-danger">Failed to load About Us section.</div>';
      console.error('Error loading about_us.php:', error);
    });
}

function showDashboard() {
  document.getElementById('dynamic-content').style.display = 'none';
  document.getElementById('main-dashboard').style.display = 'block';
}

function loadContent(url) {
  document.getElementById('main-dashboard').style.display = 'none';
  document.getElementById('dynamic-content').style.display = 'block';
  document.getElementById('dynamic-content').innerHTML = '<p class="text-center text-muted">Loading...</p>';

  fetch(url)
    .then(response => response.text())
    .then(data => {
      document.getElementById('dynamic-content').innerHTML = data;
    })
    .catch(error => {
      document.getElementById('dynamic-content').innerHTML = '<div class="alert alert-danger">Failed to load content.</div>';
      console.error('Error loading content:', error);
    });
}
</script>

</body>
</html>
