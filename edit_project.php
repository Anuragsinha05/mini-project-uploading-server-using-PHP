<?php
include 'db_connect.php';
include_once 'auth.php';
if(!page_allowed(has_role($conn, array(ROLE_ADMIN, ROLE_MANAGER)) && can_access_project($conn, isset($_GET['id']) ? $_GET['id'] : 0))) return;
$qry = db_query($conn, "SELECT * FROM project_list where id = ?", array((int)$_GET['id']))->fetch_array();
foreach($qry as $k => $v){
	$$k = $v;
}
include 'new_project.php';
?>