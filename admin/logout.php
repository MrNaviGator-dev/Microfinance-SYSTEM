<?php
    session_start();
    if(isset($_SESSION['Admin'])){
        session_destroy();
        unset($_SESSION['Admin']);
        header("location:../home_loan_dashboard.php");
    }
?>