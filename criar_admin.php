<?php
// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Dados do administrador
$email = 'admin@escola.com';
$senha = 'admin123';
$tipo = 'admin';

// Gerar hash da senha
$hash = password_hash($senha, PASSWORD_DEFAULT);

// Remover admin existente
$conn->query("DELETE FROM usuarios WHERE email = '$email'");

// Inserir novo admin
$stmt = $conn->prepare("INSERT INTO usuarios (email, senha, tipo) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $email, $hash, $tipo);

if ($stmt->execute()) {
    echo "Administrador criado com sucesso!<br>";
    echo "Email: " . $email . "<br>";
    echo "Senha: " . $senha . "<br>";
    echo "Hash gerado: " . $hash . "<br>";
} else {
    echo "Erro ao criar administrador: " . $stmt->error;
}

$stmt->close();
$conn->close();
?> 