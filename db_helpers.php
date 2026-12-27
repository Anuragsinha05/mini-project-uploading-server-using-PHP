<?php
// Shared helpers, loaded by db_connect.php.

// Runs a prepared statement. $params are bound, in order, to the "?" placeholders.
// Returns a mysqli_result for SELECT, true for other statements, false on failure.
function db_query($conn, $sql, $params = array()){
	$stmt = $conn->prepare($sql);
	if(!$stmt)
		return false;
	if(!empty($params)){
		$params = array_values($params);
		$stmt->bind_param(str_repeat('s', count($params)), ...$params);
	}
	if(!$stmt->execute())
		return false;
	$result = $stmt->get_result();
	return $result === false ? true : $result;
}

// Inserts a row, or updates row $id when $id is not null.
// Column names cannot be bound, so the keys of $data must never come from the request.
function db_save($conn, $table, $data, $id = null){
	if(empty($data))
		return false;
	$set = implode(', ', array_map(function($col){ return "`$col` = ?"; }, array_keys($data)));
	$params = array_values($data);
	if($id === null)
		return db_query($conn, "INSERT INTO `$table` SET $set", $params);
	$params[] = $id;
	return db_query($conn, "UPDATE `$table` SET $set WHERE id = ?", $params);
}

// Turns a comma separated string or an array of ids into an array of integers.
function id_list($ids){
	if(!is_array($ids))
		$ids = explode(',', (string)$ids);
	return array_values(array_filter(array_map('intval', array_filter($ids, 'is_scalar'))));
}
