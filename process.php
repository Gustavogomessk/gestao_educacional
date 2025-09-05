<?php
session_start();

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Receber dados do formulário
$email = trim($_POST['email']);
$senha = trim($_POST['senha']);
$tipo = $_POST['tipo'];

// Consulta específica com email e tipo
$query = "SELECT * FROM usuarios WHERE email = ? AND tipo = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $email, $tipo);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();
    
    // Verificação de senha
    if (password_verify($senha, $user['senha'])) {
        // Login bem-sucedido
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['tipo'] = $user['tipo'];
        
        // Redirecionar baseado no tipo de usuário
        switch($user['tipo']) {
            case 'admin':
                header("Location: dashboards/admin/index.php");
                break;
            case 'professor':
                header("Location: dashboards/professor/index.php");
                break;
            case 'aluno':
                header("Location: dashboards/aluno/index.php");
                break;
        }
        exit();
    } else {
        // Senha incorreta
        header("Location: index.php?error=senha_invalida");
        exit();
    }
} else {
    // Usuário não encontrado
    header("Location: index.php?error=usuario_nao_encontrado");
    exit();
}

$stmt->close();
$conn->close();
?>
