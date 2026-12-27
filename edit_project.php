<?php
include 'db_connect.php';
$qry = db_query($conn, "SELECT * FROM project_list where id = ?", array((int)$_GET['id']))->fetch_array();
foreach($qry as $k => $v){
	$$k = $v;
}
include 'new_project.php';
?>