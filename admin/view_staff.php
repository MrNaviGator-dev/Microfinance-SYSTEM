<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit();
}

require_once("../connect.php");

// Process staff update if form is submitted
if (isset($_POST['update_staff'])) {
    $staff_id = mysqli_real_escape_string($conn, $_POST['staff_id']);
    $fname = mysqli_real_escape_string($conn, $_POST['fname']);
    $lname = mysqli_real_escape_string($conn, $_POST['lname']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $phone = isset($_POST['phoneNumber']) ? mysqli_real_escape_string($conn, $_POST['phoneNumber']) : '';
    $user_type = isset($_POST['userType']) ? mysqli_real_escape_string($conn, $_POST['userType']) : '';
    
    // Format phone number with +255 prefix if needed
    if (!empty($phone)) {
        // Remove any existing prefix or formatting
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // If it starts with 0, remove the leading 0
        if (substr($phone, 0, 1) === '0') {
            $phone = substr($phone, 1);
        }
        
        // If it already has country code (e.g., 255), remove it
        if (substr($phone, 0, 3) === '255') {
            $phone = substr($phone, 3);
        }
        
        // Add the +255 prefix
        $phone = '+255' . $phone;
    }
    
    // Begin transaction to ensure consistency
    mysqli_begin_transaction($conn);
    $success = true;
    $debug_info = []; // For debugging
    
    // First, get the current team_member data to find corresponding records
    $get_team_member = "SELECT * FROM team_members WHERE id = '$staff_id'";
    $team_member_result = mysqli_query($conn, $get_team_member);
    
    if ($team_member_result && mysqli_num_rows($team_member_result) > 0) {
        $team_member_data = mysqli_fetch_assoc($team_member_result);
        $old_email = $team_member_data['email'];
        $old_fname = $team_member_data['fname'];
        $old_lname = $team_member_data['lname'];
        
        // Preserve the user type (admin or staff)
        $original_utype = $team_member_data['utype'];
        
        // Update the team_members table but keep the original user type
        $update_query = "UPDATE team_members SET 
                        fname = '$fname', 
                        lname = '$lname', 
                        email = '$email', 
                        utype = '$original_utype' 
                        WHERE id = '$staff_id'";
        
        if (!mysqli_query($conn, $update_query)) {
            $success = false;
            $update_error = "Error updating team_members: " . mysqli_error($conn);
        }
        
        // Update the appropriate secondary table based on user type
        if ($success) {
            if (strtolower($user_type) === 'admin') {
                // Try multiple approaches to find the admin record
                $admin_id = null;
                
                // 1. Try to find by ID if provided
                if (isset($_POST['adminId']) && !empty($_POST['adminId'])) {
                    $admin_id = mysqli_real_escape_string($conn, $_POST['adminId']);
                    $debug_info[] = "Found admin by ID: $admin_id";
                } 
                // 2. Try to find by email
                else {
                    $find_admin = "SELECT id FROM admin WHERE email = '$old_email'";
                    $admin_result = mysqli_query($conn, $find_admin);
                    
                    if ($admin_result && mysqli_num_rows($admin_result) > 0) {
                        $admin_data = mysqli_fetch_assoc($admin_result);
                        $admin_id = $admin_data['id'];
                        $debug_info[] = "Found admin by email: $admin_id";
                    } 
                    // 3. Try to find by name
                    else {
                        $find_admin_by_name = "SELECT id FROM admin WHERE fname = '$old_fname' AND lname = '$old_lname'";
                        $admin_name_result = mysqli_query($conn, $find_admin_by_name);
                        
                        if ($admin_name_result && mysqli_num_rows($admin_name_result) > 0) {
                            $admin_name_data = mysqli_fetch_assoc($admin_name_result);
                            $admin_id = $admin_name_data['id'];
                            $debug_info[] = "Found admin by name: $admin_id";
                        }
                    }
                }
                
                // If we found an admin ID, update the record
                if ($admin_id) {
                    $admin_update = "UPDATE admin SET 
                                    fname = '$fname', 
                                    lname = '$lname', 
                                    email = '$email'";
                    
                    // Add phone number to update if provided
                    if (!empty($phone)) {
                        $admin_update .= ", phoneNumber = '$phone'";
                    }
                    
                    $admin_update .= " WHERE id = '$admin_id'";
                    
                    if (!mysqli_query($conn, $admin_update)) {
                        $success = false;
                        $update_error = "Error updating admin: " . mysqli_error($conn);
                    } else {
                        $debug_info[] = "Updated admin ID: $admin_id";
                    }
                } else {
                    $debug_info[] = "No admin record found to update";
                }
            } else {
                // Try multiple approaches to find the staff record
                $staff_id_from_staffs = null;
                
                // 1. Try to find by ID if provided
                if (isset($_POST['staffId']) && !empty($_POST['staffId'])) {
                    $staff_id_from_staffs = mysqli_real_escape_string($conn, $_POST['staffId']);
                    $debug_info[] = "Found staff by ID: $staff_id_from_staffs";
                } 
                // 2. Try to find by email
                else {
                    $find_staff = "SELECT id FROM staffs WHERE email = '$old_email'";
                    $staff_result = mysqli_query($conn, $find_staff);
                    
                    if ($staff_result && mysqli_num_rows($staff_result) > 0) {
                        $staff_data = mysqli_fetch_assoc($staff_result);
                        $staff_id_from_staffs = $staff_data['id'];
                        $debug_info[] = "Found staff by email: $staff_id_from_staffs";
                    } 
                    // 3. Try to find by name
                    else {
                        $find_staff_by_name = "SELECT id FROM staffs WHERE fname = '$old_fname' AND lname = '$old_lname'";
                        $staff_name_result = mysqli_query($conn, $find_staff_by_name);
                        
                        if ($staff_name_result && mysqli_num_rows($staff_name_result) > 0) {
                            $staff_name_data = mysqli_fetch_assoc($staff_name_result);
                            $staff_id_from_staffs = $staff_name_data['id'];
                            $debug_info[] = "Found staff by name: $staff_id_from_staffs";
                        }
                    }
                }
                
                // If we found a staff ID, update the record
                if ($staff_id_from_staffs) {
                    $staff_update = "UPDATE staffs SET 
                                   fname = '$fname', 
                                   lname = '$lname', 
                                   email = '$email'";
                    
                    // Add phone number to update if provided
                    if (!empty($phone)) {
                        $staff_update .= ", phoneNumber = '$phone'";
                    }
                    
                    $staff_update .= " WHERE id = '$staff_id_from_staffs'";
                    
                    if (!mysqli_query($conn, $staff_update)) {
                        $success = false;
                        $update_error = "Error updating staff: " . mysqli_error($conn);
                    } else {
                        $debug_info[] = "Updated staff ID: $staff_id_from_staffs";
                    }
                } else {
                    $debug_info[] = "No staff record found to update";
                }
            }
        }
    } else {
        $success = false;
        $update_error = "Team member not found";
    }
    
    // For debugging
    $debug_str = implode(", ", $debug_info);
    
    // Commit or rollback transaction based on success
    if ($success) {
        mysqli_commit($conn);
        $update_success = true;
    } else {
        mysqli_rollback($conn);
        $update_error = isset($update_error) ? $update_error : "Error updating staff member: " . mysqli_error($conn);
    }
}

// Fetch all staff members
$query = "SELECT * FROM team_members ORDER BY fname ASC";
$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Staff Members</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Times New Roman', Times, serif;
        }

        body {
            background-color: #f5f5f5;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        h2 {
            color: #000080;
            margin-bottom: 20px;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .staff-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .staff-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            position: relative;
        }

        .staff-card:hover {
            transform: translateY(-5px);
        }

        .staff-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .staff-avatar {
            width: 60px;
            height: 60px;
            background: #e8f0ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .staff-avatar i {
            font-size: 30px;
            color: #000080;
        }

        .staff-details h3 {
            color: #000080;
            font-size: 18px;
            margin-bottom: 5px;
        }

        .staff-details p {
            color: #666;
            font-size: 14px;
            margin: 0;
        }

        .staff-contact {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        .staff-contact p {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #666;
            font-size: 14px;
            margin: 5px 0;
        }

        .staff-contact i {
            color: #000080;
            width: 20px;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background-color: #000080;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            transition: background-color 0.3s ease;
            margin-bottom: 20px;
        }

        .back-btn:hover {
            background-color: #000066;
        }

        .role-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
            margin-left: 10px;
        }

        .role-admin {
            background-color: #ffd700;
            color: #000;
        }

        .role-staff {
            background-color: #e8f0ff;
            color: #000080;
        }
        
        .edit-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            background-color: #000080;
            color: white;
            text-decoration: none;
            border-radius: 50%;
            font-size: 14px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            position: absolute;
            top: 10px;
            right: 10px;
        }
        
        .edit-btn:hover {
            background-color: #000066;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
        }
        
        .modal-content {
            background-color: #fefefe;
            margin: 10% auto;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            width: 80%;
            max-width: 500px;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: black;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #000080;
        }
        
        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .submit-btn {
            background-color: #000080;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }
        
        .submit-btn:hover {
            background-color: #000066;
        }
        
        .alert {
            padding: 10px 15px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (isset($update_success)): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> Staff member information updated successfully!
            </div>
        <?php endif; ?>
        
        <?php if (isset($update_error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $update_error; ?>
            </div>
        <?php endif; ?>
        <a href="admin_home_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>

        <h2><i class="fas fa-users"></i> Staff Members</h2>

        <div class="staff-grid">
            <?php while($row = mysqli_fetch_assoc($result)): ?>
                <div class="staff-card">
                    <div class="staff-info">
                        <div class="staff-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="staff-details">
                            <h3>
                                <?php echo htmlspecialchars($row['fname'] . ' ' . $row['lname']); ?>
                                <?php if(strtolower($row['utype']) === 'admin'): ?>
                                    <span class="role-badge role-admin">Admin</span>
                                <?php else: ?>
                                    <span class="role-badge role-staff">Staff</span>
                                <?php endif; ?>
                            </h3>
                            <p><?php echo htmlspecialchars($row['position'] ?? 'Staff Member'); ?></p>
                        </div>
                    </div>
                    <div class="staff-contact">
                        <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($row['email']); ?></p>
                        <?php if(!empty($row['phone'])): ?>
                            <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($row['phone']); ?></p>
                        <?php endif; ?>
                    </div>
                    <button class="edit-btn" onclick="fetchStaffData(<?php echo $row['id']; ?>)">
                        <i class="fas fa-pen"></i>
                    </button>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
    <!-- Edit Staff Modal -->
    <div id="editStaffModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h3 style="color: #000080; margin-bottom: 20px;">Edit Staff Member</h3>
            
            <!-- Loading indicator -->
            <div id="loadingIndicator" style="display: none; justify-content: center; align-items: center; height: 200px;">
                <div style="text-align: center;">
                    <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p style="margin-top: 15px; color: #000080;">Fetching staff information...</p>
                </div>
            </div>
            
            <div id="modalForm">
                <form action="" method="POST">
                <input type="hidden" id="staff_id" name="staff_id">
                <input type="hidden" id="userType" name="userType">
                <input type="hidden" id="adminId" name="adminId">
                <input type="hidden" id="staffId" name="staffId">
                
                <div class="form-group">
                    <label for="fname" class="form-label">First Name</label>
                    <input type="text" id="fname" name="fname" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="lname" class="form-label">Last Name</label>
                    <input type="text" id="lname" name="lname" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="phoneNumber" class="form-label">Phone Number</label>
                    <input type="text" id="phoneNumber" name="phoneNumber" class="form-control">
                    <small class="text-muted">Enter 9-digit phone number. The +255 prefix will be added automatically.</small>
                </div>
                
                <div class="form-group">
                    <label for="position" class="form-label">Position/Role</label>
                    <input type="text" id="position" name="position" class="form-control" disabled>
                    <small class="text-muted">Position is displayed for reference only and cannot be edited here.</small>
                </div>
                
                <button type="submit" name="update_staff" class="submit-btn">
                    <i class="fas fa-save"></i> Save Changes
                </button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Function to fetch staff data from the server and open the modal
        function fetchStaffData(staffId) {
            // Show loading indicator
            document.getElementById('editStaffModal').style.display = 'block';
            document.getElementById('modalForm').style.display = 'none';
            document.getElementById('loadingIndicator').style.display = 'flex';
            
            // Set the staff ID in the hidden field
            document.getElementById('staff_id').value = staffId;
            
            // Use AJAX to fetch staff data
            $.ajax({
                url: 'fetch_staff_data.php',
                type: 'POST',
                data: { staff_id: staffId },
                dataType: 'json',
                success: function(data) {
                    // Hide loading indicator
                    document.getElementById('loadingIndicator').style.display = 'none';
                    document.getElementById('modalForm').style.display = 'block';
                    
                    // Populate form fields with fetched data
                    document.getElementById('fname').value = data.fname;
                    document.getElementById('lname').value = data.lname;
                    document.getElementById('email').value = data.email;
                    document.getElementById('phoneNumber').value = data.phoneNumber || '';
                    document.getElementById('position').value = data.position || data.utype || '';
                    document.getElementById('userType').value = data.userType || data.utype || '';
                    
                    // Set admin or staff ID if available
                    if (data.adminId) {
                        document.getElementById('adminId').value = data.adminId;
                    }
                    if (data.staffId) {
                        document.getElementById('staffId').value = data.staffId;
                    }
                },
                error: function() {
                    // Hide loading indicator and show error message
                    document.getElementById('loadingIndicator').style.display = 'none';
                    document.getElementById('modalForm').style.display = 'block';
                    alert('Error fetching staff data. Please try again.');
                    closeEditModal();
                }
            });
        }
        
        // Function to close the edit modal
        function closeEditModal() {
            document.getElementById('editStaffModal').style.display = 'none';
        }
        
        // Close modal when clicking outside of it
        window.onclick = function(event) {
            var modal = document.getElementById('editStaffModal');
            if (event.target == modal) {
                closeEditModal();
            }
        }
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.getElementsByClassName('alert');
            for (var i = 0; i < alerts.length; i++) {
                alerts[i].style.display = 'none';
            }
        }, 5000);
    </script>
</body>
</html>
