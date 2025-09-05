<?php
// Teste de geração e verificação de hash
$senha = 'admin123';
$hash = password_hash($senha, PASSWORD_DEFAULT);

echo "Teste de senha:<br>";
echo "Senha original: " . $senha . "<br>";
echo "Hash gerado: " . $hash . "<br>";
echo "Verificação da senha: " . (password_verify($senha, $hash) ? "SUCESSO" : "FALHA") . "<br><br>";

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Criar novo usuário de teste
$email = 'teste@escola.com';
$tipo = 'admin';

// Limpar usuário de teste anterior
$conn->query("DELETE FROM usuarios WHERE email = '$email'");

// Inserir novo usuário de teste
$stmt = $conn->prepare("INSERT INTO usuarios (email, senha, tipo) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $email, $hash, $tipo);

if ($stmt->execute()) {
    echo "Usuário de teste criado com sucesso!<br>";
    
    // Verificar se foi salvo corretamente
    $result = $conn->query("SELECT * FROM usuarios WHERE email = '$email'");
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        echo "Hash armazenado no banco: " . $user['senha'] . "<br>";
        echo "Verificação com hash do banco: " . (password_verify($senha, $user['senha']) ? "SUCESSO" : "FALHA") . "<br>";
    }
} else {
    echo "Erro ao criar usuário de teste: " . $stmt->error;
}

$stmt->close();
$conn->close();
?> 