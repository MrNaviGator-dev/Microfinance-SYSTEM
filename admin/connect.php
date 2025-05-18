<?php
define("webserver","localhost");
define("username","root");
define("password","");
define("database","2025");

$conn=mysqli_connect(webserver,username,password,database) or die("fails to connect database");
?>