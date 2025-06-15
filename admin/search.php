<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "2025"); // ← BADILISHA jina la DB yako

$results = [];

if (isset($_GET['query'])) {
    $search = "%" . $_GET['query'] . "%";
    $query = "SELECT c1.*, c2.id_type, c2.occupation, c2.address, c2.id_number, 
             c2.id_attachment, c2.passport_photo
             FROM clients1 c1
             LEFT JOIN clients2 c2 ON c1.Id = c2.id
             WHERE c1.fname LIKE ? OR c1.mname LIKE ? OR c1.surname LIKE ? OR c1.phoneNumber LIKE ?";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssss", $search, $search, $search, $search);
    $stmt->execute();
    $results = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            background: linear-gradient(135deg, #f6f9fc 0%, #ecf3f9 100%);
            padding: 30px;
            color: #2c3e50;
            min-height: 100vh;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            font-family: 'Times New Roman', Times, serif;
        }

        h2 {
            color: #000080;
            font-weight: 700;
            margin-bottom: 25px;
            font-size: 24px;
            font-family: 'Times New Roman', Times, serif;
        }

        .search-results {
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 139, 0.1);
            padding: 25px;
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 20px;
        }

        table, th, td {
            border: none;
        }

        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #eef2f7;
        }

        th {
            background-color: #f8f9fa;
            color: #000080;
            font-weight: 700;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-family: 'Times New Roman', Times, serif;
        }

        td {
            font-size: 14px;
            color: #2c3e50;
            font-family: 'Times New Roman', Times, serif;
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        .btn {
            padding: 8px 16px;
            background-color: #000080;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            border: none;
            font-family: 'Times New Roman', Times, serif;
        }

        .btn:hover {
            background-color: #000066;
            transform: translateY(-1px);
        }

        .btn-secondary {
            background: #f8f9fa;
            color: #333;
            border: 1px solid #dee2e6;
        }

        .btn-secondary:hover {
            background: #e9ecef;
            color: #333;
        }

        .btn-danger {
            background: #dc3545;
            color: white;
            border: none;
        }

        .btn-danger:hover {
            background: #c82333;
            transform: translateY(-1px);
        }

        .btn i {
            font-size: 16px;
        }

        iframe {
            width: 100%;
            height: 500px;
            margin-top: 20px;
            border: none;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 139, 0.1);
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal.show {
            display: flex;
            justify-content: center;
            align-items: center;
            opacity: 1;
        }

        .modal-content {
            background: white;
            padding: 25px;
            border-radius: 16px;
            min-width: 800px;
            max-width: 95%;
            max-height: 95vh;
            position: relative;
            transform: translateY(-20px);
            transition: transform 0.3s ease;
            font-family: 'Times New Roman', Times, serif;
        }

        .modal.show .modal-content {
            transform: translateY(0);
        }

        .modal-close {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #f8f9fa;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #333;
            transition: all 0.3s ease;
        }

        .modal-close:hover {
            background: #e9ecef;
            transform: rotate(90deg);
        }

        .modal-body {
            margin-top: 20px;
            text-align: center;
        }

        .modal-body img {
            max-width: 100%;
            max-height: 70vh;
            border-radius: 8px;
        }

        .modal-body iframe {
            width: 100%;
            height: 85vh;
            border: none;
            border-radius: 8px;
            margin: 0;
        }
    </style>
</head>
<body>
<div class="container">
    <h2><i class="fas fa-search me-2"></i>Search Results for "<?php echo htmlspecialchars($_GET['query']); ?>"</h2>
    <div class="search-results">

<?php if ($results && $results->num_rows > 0): ?>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>First Name</th>
        
                <th>Surname</th>
                <th>Phone Number</th>
                <th>Gender</th>
                <th>Street</th>
                <th>ID Type</th>
                <th>Occupation</th>
                <th>ID Attachment</th>
                <th>Passport Photo</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $results->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['Id']); ?></td>
                    <td><?php echo htmlspecialchars($row['fname']); ?></td>
                    <td><?php echo htmlspecialchars($row['surname']); ?></td>
                    <td><?php echo htmlspecialchars($row['phoneNumber']); ?></td>
                    <td><?php echo htmlspecialchars($row['gender']); ?></td>
                    <td><?php echo htmlspecialchars($row['street']); ?></td>
                    <td><?php echo htmlspecialchars($row['id_type'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($row['occupation'] ?? 'N/A'); ?></td>
                    <td>
                        <?php if($row['id_attachment']): ?>
                            <button onclick="openModal('id', '<?php echo htmlspecialchars($row['id_attachment']); ?>')" class="btn">
                                <i class="fas fa-id-card"></i> View ID
                            </button>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($row['passport_photo']): ?>
                            <button onclick="openModal('photo', '<?php echo htmlspecialchars($row['passport_photo']); ?>')" class="btn">
                                <i class="fas fa-image"></i> View Photo
                            </button>
                        <?php else: ?>
                            N/A
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="javascript:void(0);" class="btn" onclick="downloadPDF(<?php echo $row['Id']; ?>)">Download PDF</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
<?php else: ?>
    <p>No clients found.</p>
<?php endif; ?>
    </div>
    <a href="admin_home_dashboard.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>

<!-- Iframe to display PDF -->
    <div id="pdfViewer" style="display: none;">
        <div class="d-flex justify-content-start mb-3">
            <button class="btn btn-danger" onclick="closePDF()">
                <i class="fas fa-times"></i> Close PDF
            </button>
        </div>
        <iframe id="pdfFrame" src=""></iframe>
    </div>
</div>

<!-- Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content">
        <button class="modal-close" onclick="closeModal()">&times;</button>
        <div class="modal-body"></div>
    </div>
</div>

<script>
    function openModal(type, url) {
        const modal = document.getElementById('viewModal');
        const modalBody = modal.querySelector('.modal-body');

        // Clear previous content
        modalBody.innerHTML = '';

        if (type === 'photo') {
            // For images
            const img = document.createElement('img');
            img.src = '../' + url;
            modalBody.appendChild(img);
        } else {
            // For PDFs
            const iframe = document.createElement('iframe');
            iframe.src = '../' + url;
            modalBody.appendChild(iframe);
        }

        modal.classList.add('show');
    }

    function closeModal() {
        const modal = document.getElementById('viewModal');
        modal.classList.remove('show');
    }

    // Close modal when clicking outside
    document.getElementById('viewModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });

    function downloadPDF(clientId) {
        var pdfViewer = document.getElementById('pdfViewer');
        var iframe = document.getElementById('pdfFrame');
        
        // Show PDF viewer
        pdfViewer.style.display = 'block';
        
        // AJAX request to generate PDF
        var xhr = new XMLHttpRequest();
        xhr.open("GET", "../generate_pdf.php?Id=" + clientId, true);
        xhr.responseType = 'blob';
        xhr.onload = function() {
            // Create a URL for the PDF blob
            var blob = xhr.response;
            var url = URL.createObjectURL(blob);
            
            // Set iframe source to the blob URL
            iframe.src = url;
        };
        xhr.send();
    }

    function closePDF() {
        var pdfViewer = document.getElementById('pdfViewer');
        var iframe = document.getElementById('pdfFrame');
        
        // Clear iframe source
        iframe.src = '';
        
        // Hide PDF viewer
        pdfViewer.style.display = 'none';
    }
</script>

</body>
</html>
