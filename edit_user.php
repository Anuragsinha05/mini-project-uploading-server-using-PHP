<?php
include 'db_connect.php';
include_once 'auth.php';
if(!page_allowed(has_role($conn, array(ROLE_ADMIN)))) return;
$qry = db_query($conn, "SELECT * FROM users where id = ?", array((int)$_GET['id']))->fetch_array();
foreach($qry as $k => $v){
	$$k = $v;
}
include 'new_user.php';
?>