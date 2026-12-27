<?php
// Sets the password of the admin account from database/tms_db.sql.
// Run it in a terminal, in this folder: php set_admin_password.php
if(PHP_SAPI !== 'cli'){
	http_response_code(403);
	exit('This script only runs from the command line.');
}

// Reads one line without showing it, where the terminal allows that.
function ask($label){
	$hide = DIRECTORY_SEPARATOR === '/' && stream_isatty(STDIN);
	echo $label;
	if($hide)
		shell_exec('stty -echo');
	$line = fgets(STDIN);
	if($hide)
		shell_exec('stty echo');
	echo "\n";
	return $line === false ? '' : rtrim($line, "\r\n");
}

function fail($message){
	fwrite(STDERR, $message."\n");
	exit(1);
}

include __DIR__.'/db_connect.php';
$admin = $conn->query("SELECT id,email FROM users where id = 1 and type = 1")->fetch_assoc();
if(!$admin)
	fail('There is no admin account with id 1. Import database/tms_db.sql first.');

echo "Setting the password for {$admin['email']}\n";
$password = ask('New password (at least 8 characters): ');
if(strlen($password) < 8)
	fail('The password is too short. Nothing was changed.');
if($password !== ask('Repeat the password: '))
	fail('The passwords do not match. Nothing was changed.');
if(!db_save($conn, 'users', array('password' => password_hash($password, PASSWORD_DEFAULT)), $admin['id']))
	fail('The password could not be saved.');
echo "Done. You can now log in as {$admin['email']}.\n";
