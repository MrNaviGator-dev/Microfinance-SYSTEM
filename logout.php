<?php

session_start();
session_unset(); // Ondoa variables zote
session_destroy(); // Haribu session
header("Location: home_loan_dashboard.php");
exit();


?>