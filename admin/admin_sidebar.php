<div class="sidebar" style="width: 250px; position: fixed; top: 0; left: 0; height: 100%; background-color: #f8f9fa; box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1); padding-top: 70px; z-index: 1;">
    <ul class="sidebar-menu" style="list-style: none; padding: 0;">
        <li><a href="admin_home_dashboard.php" style="text-decoration: none; color: #555; display: block; padding: 12px 20px;"><i class="fas fa-home icon"></i> Dashboard</a></li>
        
        <li class="loan-menu">
            <a href="#" style="text-decoration: none; color: #555; display: block; padding: 12px 20px;"><i class="fas fa-address-book icon"></i> Team members <i class="fas fa-chevron-down"></i></a>
            <ul class="submenu" style="list-style: none; padding-left: 20px; display: none;">
                <li><a href="staff_register.php" style="text-decoration: none; color: #555; display: block; padding: 10px 15px;"><i class="fas fa-user-plus icon"></i> Add staff members</a></li>
                <li><a href="view_staff.php" style="text-decoration: none; color: #555; display: block; padding: 10px 15px;"><i class="fas fa-users icon"></i> View Staff Members</a></li>
                <li><a href="adm_register.php" style="text-decoration: none; color: #555; display: block; padding: 10px 15px;"><i class="fas fa-user-shield icon"></i> Extra admin</a></li>
            </ul>
        </li>
        <li><a href="remote_applications_dashboard.php" style="text-decoration: none; color: #555; display: block; padding: 12px 20px;"><i class="fas fa-users icon"></i> Clients Applications</a></li>
        <li><a href="view_collaterals.php" style="text-decoration: none; color: #555; display: block; padding: 12px 20px; background-color: #e0e0e0;"><i class="fas fa-shield-alt icon"></i> View Collaterals</a></li>

        <li><a href="admin_approval.php" style="text-decoration: none; color: #555; display: block; padding: 12px 20px;"><i class="fas fa-file-signature icon"></i> Loan Applications</a></li>

        <li><a href="#" style="text-decoration: none; color: #555; display: block; padding: 12px 20px;"><i class="fas fa-calendar-alt icon"></i> Payment Schedule</a></li>
        <li><a href="tracking_delays.php" style="text-decoration: none; color: #555; display: block; padding: 12px 20px;"><i class="fas fa-clock icon"></i> Tracking Delays</a></li>
        <li><a href="remaining_balance.php" style="text-decoration: none; color: #555; display: block; padding: 12px 20px;"><i class="fas fa-money-bill-wave icon"></i> Remaining Balance</a></li>
        <li><a href="#" style="text-decoration: none; color: #555; display: block; padding: 12px 20px;"><i class="fas fa-print icon"></i> Generate Report</a></li>
        <li><a href="edit_about_us.php" style="text-decoration: none; color: #555; display: block; padding: 12px 20px;"><i class="fas fa-info-circle icon"></i> About Us</a></li>
        <li><a href="view claims.php" style="text-decoration: none; color: #555; display: block; padding: 12px 20px;"><i class="fas fa-envelope icon"></i> View Claims</a></li>
        <li><a href="logout.php" style="text-decoration: none; color: #555; display: block; padding: 12px 20px;"><i class="fas fa-sign-out-alt icon"></i> Logout</a></li>
    </ul>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        // Highlight the current page in the sidebar
        const currentPage = window.location.pathname.split('/').pop();
        const sidebarLinks = document.querySelectorAll('.sidebar-menu a');
        
        sidebarLinks.forEach(link => {
            const linkPage = link.getAttribute('href');
            if (linkPage === currentPage) {
                link.style.backgroundColor = '#e0e0e0';
                link.style.borderLeft = '4px solid #00008B';
                link.style.color = '#00008B';
                link.style.fontWeight = 'bold';
                
                // If it's in a submenu, expand the parent menu
                const parentMenu = link.closest('.submenu');
                if (parentMenu) {
                    parentMenu.style.display = 'block';
                    const parentMenuItem = parentMenu.previousElementSibling;
                    if (parentMenuItem) {
                        const chevron = parentMenuItem.querySelector('.fa-chevron-down');
                        if (chevron) {
                            chevron.classList.remove('fa-chevron-down');
                            chevron.classList.add('fa-chevron-up');
                        }
                    }
                }
            }
        });
        
        // Toggle submenu
        const menuToggles = document.querySelectorAll('.loan-menu > a');
        menuToggles.forEach(toggle => {
            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                const submenu = this.nextElementSibling;
                if (submenu && submenu.classList.contains('submenu')) {
                    submenu.style.display = submenu.style.display === 'block' ? 'none' : 'block';
                    
                    const chevron = this.querySelector('.fa-chevron-down, .fa-chevron-up');
                    if (chevron) {
                        chevron.classList.toggle('fa-chevron-down');
                        chevron.classList.toggle('fa-chevron-up');
                    }
                }
            });
        });
    });
</script>
