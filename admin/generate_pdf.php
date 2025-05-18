
<?php
// Jumuisha maktaba ya FPDF kutoka folda fpd186
require('fpdf186/fpdf.php'); // Hakikisha kwamba fpdf.php iko kwenye folda fpd186

// Pata ID ya mteja kutoka kwenye URL
$clientId = isset($_GET['Id']) ? $_GET['Id'] : null; // Tunachukua ID ya mteja kutoka kwenye URL

// Angalia kama ID ya mteja imetolewa
if ($clientId) {
    // Muunganisho wa database
    $conn = new mysqli("localhost", "root", "", "2025"); // Badilisha jina la DB yako hapa

    // Angalia kama kuna tatizo na muunganisho wa database
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error); // Ikiwa kuna tatizo, rudisha error
    }

    // Fanya query ya kupata data ya mteja kutoka tables zote mbili
    $stmt = $conn->prepare("SELECT c1.*, c2.id_type, c2.occupation, c2.address, c2.id_number, 
                           c2.id_attachment, c2.passport_photo
                           FROM clients1 c1
                           LEFT JOIN clients2 c2 ON c1.Id = c2.id
                           WHERE c1.Id = ?"); // Query ili kupata data ya mteja
    $stmt->bind_param("i", $clientId); // Bind ID ya mteja
    $stmt->execute(); // Tekeleza query
    $result = $stmt->get_result(); // Pata matokeo

    if ($result->num_rows > 0) {
        // Pata data ya mteja kutoka kwenye matokeo ya query
        $clientData = $result->fetch_assoc();
    } else {
        die("Client not found."); // Ikiwa hakuna mteja aliyetolewa, rudisha error
    }
} else {
    die("No client ID provided."); // Ikiwa hakuna ID ya mteja kwenye URL, rudisha error
}

// Headers ili kuonyesha PDF kwenye kivinjari badala ya kuifungua kwenye window mpya
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="client_info.pdf"'); // PDF itafunguka ndani ya kivinjari

// Unda PDF mpya
$pdf = new FPDF(); // Unda kipengele cha PDF
$pdf->AddPage(); // Ongeza ukurasa mpya

// Seti fonti
$pdf->SetFont('Arial', 'B', 16); // Seti fonti kwa kichwa cha PDF

// Ongeza passport photo upande wa kulia juu ikiwa ipo
if (!empty($clientData['passport_photo'])) {
    // Save current position
    $currentX = $pdf->GetX();
    $currentY = $pdf->GetY();

    // Move to right side for photo
    $pdf->SetXY(160, 10);

    // Add photo
    try {
        $photoPath = $_SERVER['DOCUMENT_ROOT'] . '/year/' . $clientData['passport_photo'];
        if (file_exists($photoPath)) {
            $pdf->Image($photoPath, 160, 10, 40); // width = 40mm
        }
    } catch (Exception $e) {
        // If there's an error loading the image, continue without it
    }

    // Restore position
    $pdf->SetXY($currentX, $currentY);
}

// Andika kichwa cha PDF
$pdf->Cell(0, 10, 'Client Information', 0, 1, 'C'); // Kichwa cha PDF kinachoonyesha "Client Information"

// Seti fonti ndogo kwa maandiko ya mteja
$pdf->SetFont('Arial', '', 12);

// Function to draw section with background
function drawSection($pdf, $title, $data, $y) {
    // Section background
    $pdf->SetFillColor(248, 249, 250);
    $pdf->Rect(10, $y, 190, count($data) * 10 + 15, 'F');

    // Section title
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetTextColor(0, 0, 128); // Navy blue color
    $pdf->SetXY(15, $y + 5);
    $pdf->Cell(180, 10, $title, 0, 1, 'L');

    // Reset text color for data
    $pdf->SetTextColor(44, 62, 80); // Dark gray color
    $pdf->SetFont('Arial', '', 11);

    // Data rows
    $currentY = $y + 15;
    foreach ($data as $label => $value) {
        // Label in bold
        $pdf->SetXY(20, $currentY);
        $pdf->SetFont('Arial', 'B', 11);
        $pdf->Cell(40, 10, $label . ':', 0, 0);

        // Value in regular font
        $pdf->SetXY(65, $currentY);
        $pdf->SetFont('Arial', '', 11);
        $pdf->Cell(130, 10, htmlspecialchars($value), 0, 1);

        $currentY += 10;
    }

    return $currentY + 5; // Return next Y position
}

// Basic Information Section
$basicInfo = [
    'Full Name' => $clientData['fname'] . ' ' . $clientData['mname'] . ' ' . $clientData['surname'],
    'Phone' => $clientData['phoneNumber'],
    'Email' => $clientData['email'],
    'Date of Birth' => $clientData['DOB'],
    'Gender' => $clientData['gender']
];

// Location Information Section
$locationInfo = [
    'Region' => $clientData['region'],
    'District' => $clientData['district'],
    'Street' => $clientData['street']
];

// Additional Information Section
$additionalInfo = [
    'ID Type' => $clientData['id_type'] ?? 'N/A',
    'ID Number' => $clientData['id_number'] ?? 'N/A',
    'Occupation' => $clientData['occupation'] ?? 'N/A',
    'Address' => $clientData['address'] ?? 'N/A'
];

// Draw sections
$nextY = 45; // Start after header and photo
$nextY = drawSection($pdf, 'Personal Information', $basicInfo, $nextY);
$nextY = drawSection($pdf, 'Location Details', $locationInfo, $nextY + 5);
$nextY = drawSection($pdf, 'Additional Information', $additionalInfo, $nextY + 5);

// No need to show attachments availability since we're showing the actual photo

// Output PDF as a blob to the AJAX request
$pdf->Output('I');
?>
