<?php
require('fpdf186/fpdf.php');

class ReceiptPDF extends FPDF {
    // Function to create rounded rectangle
    function RoundedRect($x, $y, $w, $h, $r, $corners = '1234', $style = '') {
        $k = $this->k;
        $hp = $this->h;
        if($style=='F')
            $op='f';
        elseif($style=='FD' || $style=='DF')
            $op='B';
        else
            $op='S';
        $MyArc = 4/3 * (sqrt(2) - 1);
        $this->_out(sprintf('%.2F %.2F m',($x+$r)*$k,($hp-$y)*$k ));
        $xc = $x+$w-$r ;
        $yc = $y+$r;
        $this->_out(sprintf('%.2F %.2F l', $xc*$k,($hp-$y)*$k ));

        if (strpos($corners, '1')===false)
            $this->_out(sprintf('%.2F %.2F l', ($x+$w)*$k,($hp-$y)*$k ));
        else
            $this->_Arc($xc + $r*$MyArc, $yc - $r, $xc + $r, $yc - $r*$MyArc, $xc + $r, $yc);

        $xc = $x+$w-$r ;
        $yc = $y+$h-$r;
        $this->_out(sprintf('%.2F %.2F l',($x+$w)*$k,($hp-$yc)*$k));

        if (strpos($corners, '2')===false)
            $this->_out(sprintf('%.2F %.2F l',($x+$w)*$k,($hp-($y+$h))*$k));
        else
            $this->_Arc($xc + $r, $yc + $r*$MyArc, $xc + $r*$MyArc, $yc + $r, $xc, $yc + $r);

        $xc = $x+$r ;
        $yc = $y+$h-$r;
        $this->_out(sprintf('%.2F %.2F l',$xc*$k,($hp-($y+$h))*$k));

        if (strpos($corners, '3')===false)
            $this->_out(sprintf('%.2F %.2F l',($x)*$k,($hp-($y+$h))*$k));
        else
            $this->_Arc($xc - $r*$MyArc, $yc + $r, $xc - $r, $yc + $r*$MyArc, $xc - $r, $yc);

        $xc = $x+$r ;
        $yc = $y+$r;
        $this->_out(sprintf('%.2F %.2F l',($x)*$k,($hp-$yc)*$k ));

        if (strpos($corners, '4')===false)
            $this->_out(sprintf('%.2F %.2F l',($x)*$k,($hp-$y)*$k ));
        else
            $this->_Arc($xc - $r, $yc - $r*$MyArc, $xc - $r*$MyArc, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    function _Arc($x1, $y1, $x2, $y2, $x3, $y3) {
        $h = $this->h;
        $this->_out(sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c ', $x1*$this->k, ($h-$y1)*$this->k, $x2*$this->k, ($h-$y2)*$this->k, $x3*$this->k, ($h-$y3)*$this->k));
    }
    
    function Header() {
        // Calculate the blue header height dynamically to ensure all content is on blue background
        // We need to account for the logo or decorative element
        $headerHeight = 36; // Increased height to fit all elements including date
        
        // Modern blue header background - exactly matching admin style
        $this->SetFillColor(40, 60, 90); // Dark blue header - exact color from admin receipts
        $this->Rect(0, 0, 80, $headerHeight, 'F');
        
        // Header with company info - white text on blue background
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(255, 255, 255); // White text
        $this->Cell(0, 6, 'LOAN RECEIPT', 0, 1, 'C');
        
        // Company contact and location - lighter text
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(220, 230, 255); // Light blue-white for secondary text
        $this->Cell(0, 4, 'Email: info@loaninst.co.tz', 0, 1, 'C');
        $this->Cell(0, 4, 'Location: Mianzini, Arusha', 0, 1, 'C');
        
        // Receipt number and date - in the blue header
        $receiptNumber = date('Ymd') . sprintf('%04d', rand(1, 9999));
        $this->Cell(0, 4, 'Receipt #: ' . $receiptNumber, 0, 1, 'C');
        $this->Cell(0, 4, date('d/m/Y H:i'), 0, 1, 'C');
        
        // Add decorative element 
        $this->Ln(2);
        $this->SetLineWidth(0.5);
        $this->SetDrawColor(255, 255, 255);
        $this->Line(20, $this->GetY(), 60, $this->GetY());
        $this->Ln(3);
        
        // Reset colors for the rest of the document
        $this->SetTextColor(50, 50, 50); // Dark gray for main content
    }
    
    function Footer() {
        // Position at 15mm from bottom
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 7);
        $this->SetTextColor(100, 100, 100); // Gray for footer
        $this->Cell(0, 5, 'Page ' . $this->PageNo(), 0, 0, 'C');
    }
}

// Get data from POST request
$clientName = $_POST['clientName'] ?? '';
$phoneNumber = $_POST['phoneNumber'] ?? '';
$loanType = $_POST['loanType'] ?? '';
$amount = $_POST['amount'] ?? '';
$repaymentPeriod = $_POST['repaymentPeriod'] ?? '';
$totalRepayment = $_POST['totalRepayment'] ?? '';
$dailyPayment = $_POST['dailyPayment'] ?? '';
$applicationDate = $_POST['applicationDate'] ?? '';

// Create PDF with modern design
$pdf = new ReceiptPDF('P', 'mm', array(80, 180)); // Receipt size paper slightly taller
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 15); // Set auto page break with margin
$pdf->SetMargins(10, 10, 10);

// Client Info Section with light background
$pdf->SetFillColor(240, 247, 255); // Very light blue background
$pdf->RoundedRect(10, $pdf->GetY(), 60, 18, 2, '1234', 'F');

$pdf->SetFont('Arial', 'B', 9);
$pdf->SetTextColor(29, 78, 216); // Darker blue for headers
$pdf->Ln(2);
$pdf->SetX(12); // Indent text within box
$pdf->Cell(15, 4, 'CLIENT INFORMATION', 0, 1);

$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(50, 50, 50); // Dark gray for text
$pdf->SetX(12);
$pdf->Cell(15, 4, 'Client:', 0);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(45, 4, $clientName, 0, 1);

$pdf->SetFont('Arial', '', 8);
$pdf->SetX(12);
$pdf->Cell(15, 4, 'Phone:', 0);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(45, 4, $phoneNumber, 0, 1);

$pdf->SetFont('Arial', '', 8);
$pdf->SetX(12);
$pdf->Cell(15, 4, 'Date:', 0);
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(45, 4, $applicationDate, 0, 1);

$pdf->Ln(3);

// Loan Details Section with header - exact color matching admin style
$pdf->SetFillColor(40, 60, 90); // Dark blue header - exact color from admin receipts
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetTextColor(255, 255, 255); // White text
$pdf->RoundedRect(10, $pdf->GetY(), 60, 5, 1, '1234', 'F');
$pdf->SetX(12);
$pdf->Cell(56, 5, 'LOAN DETAILS', 0, 1);
$pdf->Ln(1);

// Create light blue background for details
$pdf->SetFillColor(248, 250, 252); // Very light blue/gray
$pdf->RoundedRect(10, $pdf->GetY(), 60, 25, 1, '1234', 'F');

// Reset text color for details
$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(50, 50, 50); // Dark gray text

// Function to add a styled row with alternating backgrounds
function addRow($pdf, $label, $value, $isHighlighted = false) {
    if($isHighlighted) {
        $pdf->SetTextColor(37, 99, 235); // Highlight important values in blue
        $pdf->SetFont('Arial', 'B', 8);
    } else {
        $pdf->SetTextColor(50, 50, 50); // Regular dark gray
        $pdf->SetFont('Arial', '', 8);
    }
    
    $pdf->SetX(12); // Indent from left margin
    $pdf->Cell(35, 5, $label, 0);
    $pdf->Cell(25, 5, $value, 0, 1, 'R');
}

// Add loan details rows with improved styling
$pdf->Ln(1);
addRow($pdf, 'Loan Type:', $loanType);
addRow($pdf, 'Amount:', $amount, true); // Highlight amount
addRow($pdf, 'Repayment Period:', $repaymentPeriod);
addRow($pdf, 'Total Repayment:', $totalRepayment, true); // Highlight total
addRow($pdf, 'Daily Payment:', $dailyPayment);

// Add some space after the loan details
$pdf->Ln(4);

// Add decorative element
$pdf->SetDrawColor(100, 120, 150); // Soft blue-gray borders like admin
$pdf->SetLineWidth(0.3);
$pdf->Line(15, $pdf->GetY(), 65, $pdf->GetY());

// Thank you note with styled background
$pdf->Ln(4);
$pdf->SetFillColor(240, 245, 250); // Very light blue background matching admin style
$pdf->RoundedRect(10, $pdf->GetY(), 60, 12, 2, '1234', 'F');

// Footer text
$pdf->SetFont('Arial', 'I', 8);
$pdf->SetTextColor(40, 60, 90); // Dark blue text matching admin receipts
$pdf->Ln(3);
$pdf->Cell(0, 3, 'Thank you for your business!', 0, 1, 'C');
$pdf->SetFont('Arial', '', 7);
$pdf->SetTextColor(100, 100, 100); // Gray text
$pdf->Cell(0, 3, 'Keep this receipt for your records', 0, 1, 'C');

// Signature section with header matching admin style
$pdf->Ln(3);
$pdf->SetFillColor(40, 60, 90); // Dark blue to match design
$pdf->SetTextColor(255, 255, 255); // White text
$pdf->SetFont('Arial', 'B', 7);
$pdf->Cell(0, 4, 'SIGNATURES', 1, 1, 'C', true);
$pdf->SetTextColor(50, 50, 50); // Reset to dark gray text

// Create professional signature boxes side by side
$pdf->SetFillColor(245, 247, 250); // Very light blue-gray background
$leftX = 5;
$rightX = 45;
$boxWidth = 30;
$boxHeight = 15;

// Registrar signature box
$pdf->SetXY($leftX, $pdf->GetY() + 2);
$pdf->Cell($boxWidth, $boxHeight, '', 1, 0, 'C', true);
// Add signature line
$pdf->Line($leftX + 5, $pdf->GetY() + 10, $leftX + $boxWidth - 5, $pdf->GetY() + 10);

// Client signature box
$pdf->SetXY($rightX, $pdf->GetY());
$pdf->Cell($boxWidth, $boxHeight, '', 1, 1, 'C', true);
// Add signature line
$pdf->Line($rightX + 5, $pdf->GetY() - 5, $rightX + $boxWidth - 5, $pdf->GetY() - 5);

// Signature labels with proper styling
$pdf->SetTextColor(0, 0, 0); // Black text
$pdf->SetFont('Arial', 'B', 6);
$pdf->SetX($leftX);
$pdf->Cell($boxWidth, 3, 'Authorized Signature', 0, 0, 'C');
$pdf->SetX($rightX);
$pdf->Cell($boxWidth, 3, 'Client Signature', 0, 1, 'C');

// Output PDF
$pdf->Output('D', 'loan_receipt.pdf');
