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

// Gerar hash da senha usando o algoritmo padrão
$hash = password_hash($senha, PASSWORD_DEFAULT);

echo "<pre>";
echo "Gerando nova senha para o administrador...\n\n";
echo "Email: " . $email . "\n";
echo "Senha: " . $senha . "\n";
echo "Hash gerado: " . $hash . "\n\n";

// Verificar se o hash está funcionando
echo "Teste de verificação:\n";
echo "password_verify() retorna: " . (password_verify($senha, $hash) ? "VERDADEIRO" : "FALSO") . "\n\n";

// Atualizar a senha do administrador
$stmt = $conn->prepare("UPDATE usuarios SET senha = ? WHERE email = ? AND tipo = ?");
$stmt->bind_param("sss", $hash, $email, $tipo);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo "Senha do administrador atualizada com sucesso!\n";
        
        // Verificar se foi salvo corretamente
        $result = $conn->query("SELECT * FROM usuarios WHERE email = '$email'");
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            echo "\nVerificação final:\n";
            echo "Hash armazenado no banco: " . $user['senha'] . "\n";
            echo "Teste de verificação com hash do banco: " . 
                 (password_verify($senha, $user['senha']) ? "SUCESSO" : "FALHA") . "\n";
        }
    } else {
        echo "Nenhum usuário administrador encontrado com este email.\n";
        
        // Tentar criar um novo administrador
        echo "\nTentando criar novo usuário administrador...\n";
        $insert = $conn->prepare("INSERT INTO usuarios (email, senha, tipo) VALUES (?, ?, ?)");
        $insert->bind_param("sss", $email, $hash, $tipo);
        
        if ($insert->execute()) {
            echo "Novo administrador criado com sucesso!\n";
        } else {
            echo "Erro ao criar novo administrador: " . $insert->error . "\n";
        }
    }
} else {
    echo "Erro ao atualizar senha: " . $stmt->error . "\n";
}

echo "</pre>";

$stmt->close();
$conn->close();
?> 