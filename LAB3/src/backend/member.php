<?php
header('Content-Type: application/json');
require 'condb.php';

function reply($code, $body) {
	http_response_code($code);
	exit(json_encode($body));
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
	reply(200, $conn->query('SELECT id, name, age FROM tb_member ORDER BY id')->fetchAll(PDO::FETCH_ASSOC));
}

// accept JSON body or form data
$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$id = trim($data['id'] ?? '');
$name = $data['name'] ?? null;
$age = ($data['age'] ?? '') === '' ? null : $data['age'];
$password = $data['password'] ?? '';

if ($id === '') reply(400, ['error' => 'id required']);
if ($age !== null && filter_var($age, FILTER_VALIDATE_INT) === false) reply(400, ['error' => 'age must be an integer']);

try {
	if ($method === 'POST') {
		if ($password === '') reply(400, ['error' => 'password required']);
		$stmt = $conn->prepare('INSERT INTO tb_member (id, name, age, password) VALUES (?, ?, ?, ?)');
		$stmt->execute([$id, $name, $age, password_hash($password, PASSWORD_DEFAULT)]);
		reply(201, ['message' => 'Member created', 'id' => $id]);
	}
	if ($method === 'PUT') {
		// empty password = keep the current one
		$stmt = $conn->prepare('UPDATE tb_member SET name = ?, age = ?, password = COALESCE(?, password) WHERE id = ?');
		$stmt->execute([$name, $age, $password === '' ? null : password_hash($password, PASSWORD_DEFAULT), $id]);
		$exists = $conn->prepare('SELECT 1 FROM tb_member WHERE id = ?');
		$exists->execute([$id]);
		$exists->fetch() ? reply(200, ['message' => 'Member updated']) : reply(404, ['error' => 'Member not found']);
	}
	if ($method === 'DELETE') {
		$stmt = $conn->prepare('DELETE FROM tb_member WHERE id = ?');
		$stmt->execute([$id]);
		$stmt->rowCount() ? reply(200, ['message' => 'Member deleted']) : reply(404, ['error' => 'Member not found']);
	}
	reply(405, ['error' => 'Method not allowed']);
} catch (PDOException $e) {
	$e->errorInfo[1] == 1062 ? reply(409, ['error' => 'id already exists']) : reply(500, ['error' => 'Database error']);
}