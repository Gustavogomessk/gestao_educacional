<?php
// Não iniciar sessão aqui pois já é iniciada no header.php
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'gestao_educacional';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set character set
$conn->set_charset("utf8mb4");
?> 