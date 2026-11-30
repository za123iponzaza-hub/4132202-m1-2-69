<?php
$host = 'db';
$port = 3306;
$user = 'root';
$password = 'password';

try {
	$conn = new PDO(
		"mysql:host={$host};port={$port};dbname=app;charset=utf8mb4",
		$user,
		$password,
		[PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
	);
} catch (PDOException $e) {
	die('Database connection failed: ' . $e->getMessage());
}
