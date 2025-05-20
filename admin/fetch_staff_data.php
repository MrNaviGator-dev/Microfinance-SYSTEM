<?php
session_start();
if (empty($_SESSION['Admin'])) {
    header("location:../home_loan_dashboard.php");
    exit();
}

require_once("../connect.php");

// Check if staff_id is provided
if (isset($_POST['staff_id'])) {
    $staff_id = mysqli_real_escape_string($conn, $_POST['staff_id']);
    
    // Fetch staff data from team_members table (common for all users)
    $query = "SELECT * FROM team_members WHERE id = '$staff_id'";
    $result = mysqli_query($conn, $query);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $staff_data = mysqli_fetch_assoc($result);
        $user_type = $staff_data['utype'];
        
        // Get position from team_members_about table if available
        $position_query = "SELECT position FROM team_members_about WHERE name LIKE '%{$staff_data['fname']}%{$staff_data['lname']}%' LIMIT 1";
        $position_result = mysqli_query($conn, $position_query);
        
        if ($position_result && mysqli_num_rows($position_result) > 0) {
            $position_data = mysqli_fetch_assoc($position_result);
            $staff_data['position'] = $position_data['position'];
        } else {
            $staff_data['position'] = $user_type; // Use utype as fallback
        }
        
        // Get the phone number based on user type
        $phone = '';
        $original_phone = '';
        
        // Check if user is admin or staff and fetch additional details from appropriate table
        if (strtolower($user_type) === 'admin') {
            // Try to find admin by email first
            $admin_query = "SELECT * FROM admin WHERE email = '{$staff_data['email']}' LIMIT 1";
            $admin_result = mysqli_query($conn, $admin_query);
            
            if ($admin_result && mysqli_num_rows($admin_result) > 0) {
                $admin_data = mysqli_fetch_assoc($admin_result);
                $staff_data['adminId'] = $admin_data['id']; // Store admin ID for reference
                
                if (isset($admin_data['phoneNumber']) && !empty($admin_data['phoneNumber'])) {
                    $phone = $admin_data['phoneNumber'];
                    $original_phone = $phone;
                }
            } else {
                // Try to find by name if email doesn't match
                $admin_query = "SELECT * FROM admin WHERE fname = '{$staff_data['fname']}' AND lname = '{$staff_data['lname']}' LIMIT 1";
                $admin_result = mysqli_query($conn, $admin_query);
                
                if ($admin_result && mysqli_num_rows($admin_result) > 0) {
                    $admin_data = mysqli_fetch_assoc($admin_result);
                    $staff_data['adminId'] = $admin_data['id']; // Store admin ID for reference
                    
                    if (isset($admin_data['phoneNumber']) && !empty($admin_data['phoneNumber'])) {
                        $phone = $admin_data['phoneNumber'];
                        $original_phone = $phone;
                    }
                }
            }
        } else {
            // Try to find staff by email first
            $staff_query = "SELECT * FROM staffs WHERE email = '{$staff_data['email']}' LIMIT 1";
            $staff_result = mysqli_query($conn, $staff_query);
            
            if ($staff_result && mysqli_num_rows($staff_result) > 0) {
                $staff_details = mysqli_fetch_assoc($staff_result);
                $staff_data['staffId'] = $staff_details['id']; // Store staff ID for reference
                
                if (isset($staff_details['phoneNumber']) && !empty($staff_details['phoneNumber'])) {
                    $phone = $staff_details['phoneNumber'];
                    $original_phone = $phone;
                }
            } else {
                // Try to find by name if email doesn't match
                $staff_query = "SELECT * FROM staffs WHERE fname = '{$staff_data['fname']}' AND lname = '{$staff_data['lname']}' LIMIT 1";
                $staff_result = mysqli_query($conn, $staff_query);
                
                if ($staff_result && mysqli_num_rows($staff_result) > 0) {
                    $staff_details = mysqli_fetch_assoc($staff_result);
                    $staff_data['staffId'] = $staff_details['id']; // Store staff ID for reference
                    
                    if (isset($staff_details['phoneNumber']) && !empty($staff_details['phoneNumber'])) {
                        $phone = $staff_details['phoneNumber'];
                        $original_phone = $phone;
                    }
                }
            }
        }
        
        // Format phone number for display (remove +255 prefix for editing)
        if (!empty($phone)) {
            // If it starts with +255, remove it
            if (substr($phone, 0, 4) === '+255') {
                $phone = substr($phone, 4);
            }
            // If it starts with 255 without +, remove it
            else if (substr($phone, 0, 3) === '255') {
                $phone = substr($phone, 3);
            }
            
            $staff_data['phoneNumber'] = $phone;
            $staff_data['originalPhoneNumber'] = $original_phone; // Store original for reference
        }
        
        // Add user type for reference
        $staff_data['userType'] = $user_type;
        
        // Return data as JSON
        header('Content-Type: application/json');
        echo json_encode($staff_data);
    } else {
        // Return error if staff not found
        header('HTTP/1.1 404 Not Found');
        echo json_encode(['error' => 'Staff member not found']);
    }
} else {
    // Return error if staff_id not provided
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Staff ID is required']);
}
?>
