<?php 

$conn= new mysqli('localhost','root','','tms_db')or die("Could not connect to mysql".mysqli_error($con));
include_once __DIR__.'/db_helpers.php';
