<?php
include_once 'auth.php';
ini_set('display_errors', 1);
Class Action {
	const MAX_UPLOAD_BYTES = 5242880; // 5 MB

	private $db;

	public function __construct() {
		ob_start();
   	include 'db_connect.php';
    
    $this->db = $conn;
	}
	function __destruct() {
	    $this->db->close();
	    ob_end_flush();
	}

	function has_role($roles){
		return has_role($this->db, $roles);
	}

	// Request value as a string; missing or non-scalar input becomes ''.
	private function post($key){
		return isset($_POST[$key]) && is_scalar($_POST[$key]) ? (string)$_POST[$key] : '';
	}

	// Row id from the request, or null when the form is creating a new row.
	private function post_id(){
		$id = $this->post('id');
		return empty($id) ? null : (int)$id;
	}

	// Picks the listed columns out of the request; anything else posted is ignored.
	private function post_fields($columns){
		$data = array();
		foreach($columns as $col){
			if(isset($_POST[$col]))
				$data[$col] = $this->post($col);
		}
		return $data;
	}

	// Same encoding the editor fields have always been stored with.
	private function encode_html($v){
		return htmlentities(str_replace("'","&#x2019;",$v));
	}

	private function email_taken($email, $id){
		return db_query($this->db, "SELECT id FROM users where email = ? and id != ?", array($email, (int)$id))->num_rows > 0;
	}

	// Checks a password and moves old MD5 hashes to password_hash() when it matches.
	private function check_password($user, $password){
		$hash = $user['password'];
		if(preg_match('/^[a-f0-9]{32}$/i', $hash)){
			if(!hash_equals(strtolower($hash), md5($password)))
				return false;
		}elseif(!password_verify($password, $hash)){
			return false;
		}
		if(password_needs_rehash($hash, PASSWORD_DEFAULT))
			db_save($this->db, 'users', array('password' => password_hash($password, PASSWORD_DEFAULT)), $user['id']);
		return true;
	}

	private function has_upload($field){
		return isset($_FILES[$field]) && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE;
	}

	// Stores an uploaded image and returns its new file name, or false if it is rejected.
	// The name and extension are generated here; nothing from the client's file name is used.
	private function store_image($field){
		$file = $_FILES[$field];
		if($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']))
			return false;
		if($file['size'] <= 0 || $file['size'] > self::MAX_UPLOAD_BYTES)
			return false;
		$types = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif', IMAGETYPE_WEBP => 'webp');
		$info = @getimagesize($file['tmp_name']);
		if(!$info || !isset($types[$info[2]]))
			return false;
		$fname = time().'_'.bin2hex(random_bytes(8)).'.'.$types[$info[2]];
		return move_uploaded_file($file['tmp_name'], 'assets/uploads/'.$fname) ? $fname : false;
	}

	function login(){
		$qry = db_query($this->db, "SELECT *,concat(firstname,' ',lastname) as name FROM users where email = ?", array($this->post('email')));
		while($user = $qry->fetch_assoc()){
			if(!$this->check_password($user, $this->post('password')))
				continue;
			session_regenerate_id(true);
			foreach ($user as $key => $value) {
				if($key != 'password')
					$_SESSION['login_'.$key] = $value;
			}
			return 1;
		}
		return 2;
	}
	function logout(){
		session_destroy();
		foreach ($_SESSION as $key => $value) {
			unset($_SESSION[$key]);
		}
		header("location:login.php");
	}
	function login2(){
		$qry = db_query($this->db, "SELECT *,concat(lastname,', ',firstname,' ',middlename) as name FROM students where student_code = ?", array($this->post('student_code')));
		if($qry->num_rows > 0){
			foreach ($qry->fetch_assoc() as $key => $value) {
				if($key != 'password')
					$_SESSION['rs_'.$key] = $value;
			}
				return 1;
		}else{
			return 3;
		}
	}
	function save_user(){
		$id = $this->post_id();
		$data = $this->post_fields(array('firstname','lastname','email','type'));
		if($this->post('password') !== '')
			$data['password'] = password_hash($this->post('password'), PASSWORD_DEFAULT);
		if($this->email_taken($this->post('email'), $id))
			return 2;
		if($this->has_upload('img')){
			$fname = $this->store_image('img');
			if(!$fname)
				return 3;
			$data['avatar'] = $fname;
		}
		$save = db_save($this->db, 'users', $data, $id);
		if($save){
			return 1;
		}
	}
	function signup(){
		$id = $this->post_id();
		$data = $this->post_fields(array('firstname','lastname','email'));
		if($this->post('password') !== '')
			$data['password'] = password_hash($this->post('password'), PASSWORD_DEFAULT);
		if($this->email_taken($this->post('email'), $id))
			return 2;
		if($this->has_upload('img')){
			$fname = $this->store_image('img');
			if(!$fname)
				return 3;
			$data['avatar'] = $fname;
		}
		$save = db_save($this->db, 'users', $data, $id);
		if($save){
			if($id === null)
				$id = $this->db->insert_id;
			foreach (array('firstname','lastname','email','avatar') as $key) {
				if(isset($data[$key]))
					$_SESSION['login_'.$key] = $data[$key];
			}
			$_SESSION['login_id'] = $id;
			return 1;
		}
	}

	// Own profile only; admins change other users, and roles, through save_user().
	function update_user(){
		$id = $this->post_id();
		if($id !== (int)$_SESSION['login_id'])
			return deny();
		$data = $this->post_fields(array('firstname','lastname','email'));
		if($this->post('password') !== '')
			$data['password'] = password_hash($this->post('password'), PASSWORD_DEFAULT);
		if($this->email_taken($this->post('email'), $id))
			return 2;
		if($this->has_upload('img')){
			$fname = $this->store_image('img');
			if(!$fname)
				return 3;
			$data['avatar'] = $fname;
		}
		$save = db_save($this->db, 'users', $data, $id);
		if($save){
			foreach (array('firstname','lastname','email','avatar') as $key) {
				if(isset($data[$key]))
					$_SESSION['login_'.$key] = $data[$key];
			}
			return 1;
		}
	}
	function delete_user(){
		$delete = db_query($this->db, "DELETE FROM users where id = ?", array((int)$this->post('id')));
		if($delete){
			return 1;
		}
	}
	function save_system_settings(){
		$data = $this->post_fields(array('name','email','contact','address'));
		if($this->has_upload('cover')){
			$fname = $this->store_image('cover');
			if(!$fname)
				return 3;
			$data['cover_img'] = $fname;
		}
		$chk = $this->db->query("SELECT id FROM system_settings");
		$id = $chk->num_rows > 0 ? $chk->fetch_assoc()['id'] : null;
		$save = db_save($this->db, 'system_settings', $data, $id);
		if($save){
			foreach($data as $k => $v){
				$_SESSION['system'][$k] = $v;
			}
			return 1;
		}
	}
	function save_image(){
		if($this->has_upload('file')){
			$fname = $this->store_image('file');
			$protocol = strtolower(substr($_SERVER["SERVER_PROTOCOL"],0,5))=='https'?'https':'http';
			$hostName = $_SERVER['HTTP_HOST'];
			$path =explode('/',$_SERVER['PHP_SELF']);
			$currentPath = '/'.$path[1]; 
			if($fname){
				return $protocol.'://'.$hostName.$currentPath.'/assets/uploads/'.$fname;
			}
		}
	}
	function save_project(){
		$id = $this->post_id();
		if($id !== null && !can_access_project($this->db, $id))
			return deny();
		$data = $this->post_fields(array('name','description','status','start_date','end_date','manager_id'));
		// Only admins choose the manager; a manager's projects are always their own.
		if($_SESSION['login_type'] != ROLE_ADMIN)
			$data['manager_id'] = $_SESSION['login_id'];
		if(isset($data['description']))
			$data['description'] = $this->encode_html($data['description']);
		if(isset($_POST['user_ids']))
			$data['user_ids'] = implode(',', id_list($_POST['user_ids']));
		$save = db_save($this->db, 'project_list', $data, $id);
		if($save){
			return 1;
		}
	}
	function delete_project(){
		if(!can_access_project($this->db, $this->post('id')))
			return deny();
		$delete = db_query($this->db, "DELETE FROM project_list where id = ?", array((int)$this->post('id')));
		if($delete){
			return 1;
		}
	}
	function save_task(){
		$id = $this->post_id();
		$data = $this->post_fields(array('project_id','task','description','status'));
		if($id !== null && !can_access_project($this->db, task_project($this->db, $id)))
			return deny();
		if($id === null || isset($data['project_id'])){
			$data['project_id'] = (int)$this->post('project_id'); // store exactly the id that was checked
			if(!can_access_project($this->db, $data['project_id']))
				return deny();
		}
		if(isset($data['description']))
			$data['description'] = $this->encode_html($data['description']);
		$save = db_save($this->db, 'task_list', $data, $id);
		if($save){
			return 1;
		}
	}
	function delete_task(){
		if(!can_access_project($this->db, task_project($this->db, $this->post('id'))))
			return deny();
		$delete = db_query($this->db, "DELETE FROM task_list where id = ?", array((int)$this->post('id')));
		if($delete){
			return 1;
		}
	}
	function save_progress(){
		$id = $this->post_id();
		if($id !== null && !owns_progress($this->db, $id))
			return deny();
		$data = $this->post_fields(array('subject','date','start_time','end_time','comment'));
		$data['project_id'] = (int)$this->post('project_id');
		$data['task_id'] = (int)$this->post('task_id');
		if(!can_access_project($this->db, $data['project_id']) || task_project($this->db, $data['task_id']) !== $data['project_id'])
			return deny();
		if(isset($data['comment']))
			$data['comment'] = $this->encode_html($data['comment']);
		$dur = abs(strtotime("2020-01-01 ".$this->post('end_time'))) - abs(strtotime("2020-01-01 ".$this->post('start_time')));
		$data['time_rendered'] = $dur / (60 * 60);
		if($id === null)
			$data['user_id'] = $_SESSION['login_id'];
		$save = db_save($this->db, 'user_productivity', $data, $id);
		if($save){
			return 1;
		}
	}
	function delete_progress(){
		if(!owns_progress($this->db, $this->post('id')))
			return deny();
		$delete = db_query($this->db, "DELETE FROM user_productivity where id = ?", array((int)$this->post('id')));
		if($delete){
			return 1;
		}
	}
	function get_report(){
		$data = array();
		$get = db_query($this->db, "SELECT t.*,p.name as ticket_for FROM ticket_list t inner join pricing p on p.id = t.pricing_id where date(t.date_created) between ? and ? order by unix_timestamp(t.date_created) desc ", array($this->post('date_from'), $this->post('date_to')));
		while($row= $get->fetch_assoc()){
			$row['date_created'] = date("M d, Y",strtotime($row['date_created']));
			$row['name'] = ucwords($row['name']);
			$row['adult_price'] = number_format($row['adult_price'],2);
			$row['child_price'] = number_format($row['child_price'],2);
			$row['amount'] = number_format($row['amount'],2);
			$data[]=$row;
		}
		return json_encode($data);

	}
}