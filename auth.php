<?php
// Login and role checks, shared by index.php, ajax.php and every page.
// Needs db_connect.php (for db_query) to be loaded before the functions are called.

const ROLE_ADMIN = 1;
const ROLE_MANAGER = 2;
const ROLE_EMPLOYEE = 3;
const ALL_ROLES = array(ROLE_ADMIN, ROLE_MANAGER, ROLE_EMPLOYEE);

if(session_status() !== PHP_SESSION_ACTIVE)
	session_start();

// Role of the logged-in user, or 0 when nobody is logged in.
// Read from the database each time, so deleted users and role changes take effect at once.
function current_role($conn){
	if(empty($_SESSION['login_id']))
		return 0;
	$qry = db_query($conn, "SELECT type FROM users where id = ?", array((int)$_SESSION['login_id']));
	$user = $qry ? $qry->fetch_assoc() : null;
	if(!$user || !in_array((int)$user['type'], ALL_ROLES, true)){
		$_SESSION = array();
		return 0;
	}
	$_SESSION['login_type'] = (int)$user['type'];
	return $_SESSION['login_type'];
}

function has_role($conn, $roles){
	return in_array(current_role($conn), $roles, true);
}

// Same rule as the $where filters in project_list.php and task_list.php:
// admins see every project, managers the ones they manage, employees the ones they are a member of.
function can_access_project($conn, $project_id){
	$role = current_role($conn);
	if(!$role)
		return false;
	$project = db_query($conn, "SELECT manager_id,user_ids FROM project_list where id = ?", array((int)$project_id))->fetch_assoc();
	if(!$project)
		return false;
	if($role === ROLE_ADMIN)
		return true;
	if($role === ROLE_MANAGER)
		return (int)$project['manager_id'] === (int)$_SESSION['login_id'];
	return in_array((int)$_SESSION['login_id'], id_list($project['user_ids']), true);
}

// Project a task belongs to, or 0 when there is no such task.
function task_project($conn, $task_id){
	$task = db_query($conn, "SELECT project_id FROM task_list where id = ?", array((int)$task_id))->fetch_assoc();
	return $task ? (int)$task['project_id'] : 0;
}

// Progress entries can only be changed by the person who logged them, as in view_project.php.
function owns_progress($conn, $id){
	$row = db_query($conn, "SELECT project_id,user_id FROM user_productivity where id = ?", array((int)$id))->fetch_assoc();
	return $row && (int)$row['user_id'] === (int)$_SESSION['login_id'] && can_access_project($conn, $row['project_id']);
}

// Sets the error status and returns the message to show: 401 signed out, 403 signed in but not allowed.
function deny(){
	if(empty($_SESSION['login_id'])){
		http_response_code(401);
		return 'Please log in.';
	}
	http_response_code(403);
	return 'You are not allowed to do that.';
}

// For the top of a page: if(!page_allowed(...)) return;
function page_allowed($allowed){
	if(!$allowed)
		echo '<div class="alert alert-danger">'.deny().'</div>';
	return $allowed;
}
