<?php
// Habilitar exibição de erros
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<pre>";
echo "=== INÍCIO DO PROCESSO DE CORREÇÃO ===\n\n";

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Dados do administrador
$nome = 'Administrador';
$email = 'admin@escola.com';
$senha = 'admin123';
$tipo = 'admin';

echo "1. Removendo usuário admin existente...\n";
$stmt = $conn->prepare("DELETE FROM usuarios WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
echo "Registros removidos: " . $stmt->affected_rows . "\n\n";
$stmt->close();

echo "2. Gerando novo hash...\n";
$hash = password_hash($senha, PASSWORD_DEFAULT);
echo "Senha original: " . $senha . "\n";
echo "Hash gerado: " . $hash . "\n";

echo "\n3. Testando hash antes de salvar...\n";
$teste = password_verify($senha, $hash);
echo "Teste de verificação: " . ($teste ? "SUCESSO" : "FALHA") . "\n\n";

echo "4. Inserindo novo usuário admin...\n";
$stmt = $conn->prepare("INSERT INTO usuarios (nome, email, senha, tipo) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $nome, $email, $hash, $tipo);

if ($stmt->execute()) {
    echo "Usuário inserido com sucesso!\n";
    $novo_id = $stmt->insert_id;
    
    echo "\n5. Verificando dados inseridos...\n";
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $novo_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        echo "ID: " . $user['id'] . "\n";
        echo "Nome: " . $user['nome'] . "\n";
        echo "Email: " . $user['email'] . "\n";
        echo "Tipo: " . $user['tipo'] . "\n";
        echo "Hash armazenado: " . $user['senha'] . "\n";
        
        echo "\n6. Teste final de verificação...\n";
        $verificacao_final = password_verify($senha, $user['senha']);
        echo "Resultado: " . ($verificacao_final ? "SUCESSO" : "FALHA") . "\n";
        
        if ($verificacao_final) {
            echo "\nTUDO PRONTO! Você pode fazer login com:\n";
            echo "Nome: " . $user['nome'] . "\n";
            echo "Email: " . $user['email'] . "\n";
            echo "Senha: " . $senha . "\n";
            echo "Tipo: Administrador\n";
        } else {
            echo "\nALERTA: Algo deu errado na verificação final!\n";
        }
    }
} else {
    echo "Erro ao inserir usuário: " . $stmt->error . "\n";
}

echo "\n=== FIM DO PROCESSO DE CORREÇÃO ===</pre>";

$stmt->close();
$conn->close();
?> 