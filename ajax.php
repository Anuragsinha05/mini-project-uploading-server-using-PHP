<?php
ob_start();
date_default_timezone_set("Asia/Manila");

$action = isset($_GET['action']) ? $_GET['action'] : '';
include 'admin_class.php';
$crud = new Action();

// Who may call each action. Anything not listed here is refused.
// Rules about which project, task or user can be changed are in admin_class.php.
$managers = array(ROLE_ADMIN, ROLE_MANAGER);
$rules = array(
	'login' => null,  // null = works signed out: this is how a session starts
	'logout' => null, // only ends the caller's own session, which may already have expired
	'update_user' => ALL_ROLES,
	'save_progress' => ALL_ROLES,
	'delete_progress' => ALL_ROLES,
	'save_project' => $managers,
	'delete_project' => $managers,
	'save_task' => $managers,
	'delete_task' => $managers,
	'get_report' => $managers,
	'save_user' => array(ROLE_ADMIN),
	'delete_user' => array(ROLE_ADMIN),
);
$known = is_string($action) && array_key_exists($action, $rules);
if(!$known || ($rules[$action] !== null && !$crud->has_role($rules[$action]))){
	echo deny();
	exit;
}
if($action == 'login'){
	$login = $crud->login();
	if($login)
		echo $login;
}
if($action == 'logout'){
	$logout = $crud->logout();
	if($logout)
		echo $logout;
}
if($action == 'save_user'){
	$save = $crud->save_user();
	if($save)
		echo $save;
}
if($action == 'update_user'){
	$save = $crud->update_user();
	if($save)
		echo $save;
}
if($action == 'delete_user'){
	$save = $crud->delete_user();
	if($save)
		echo $save;
}
if($action == 'save_project'){
	$save = $crud->save_project();
	if($save)
		echo $save;
}
if($action == 'delete_project'){
	$save = $crud->delete_project();
	if($save)
		echo $save;
}
if($action == 'save_task'){
	$save = $crud->save_task();
	if($save)
		echo $save;
}
if($action == 'delete_task'){
	$save = $crud->delete_task();
	if($save)
		echo $save;
}
if($action == 'save_progress'){
	$save = $crud->save_progress();
	if($save)
		echo $save;
}
if($action == 'delete_progress'){
	$save = $crud->delete_progress();
	if($save)
		echo $save;
}
if($action == 'get_report'){
	$get = $crud->get_report();
	if($get)
		echo $get;
}
ob_end_flush();
?>
