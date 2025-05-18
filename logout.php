<?php
    session_start();
    if(isset($_SESSION['worker'])){
        session_destroy();
        unset($_SESSION['worker']);
        header("location:home_loan_dashboard.php");
    }
      
  
?>