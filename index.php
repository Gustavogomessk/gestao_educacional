<?php
session_start();

// Se já estiver logado, redireciona para o dashboard apropriado
if (isset($_SESSION['user_id'])) {
    switch($_SESSION['tipo']) {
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
}

// Função para gerar URLs corretos
function asset($path) {
    return "/gestao_educacional/assets/" . ltrim($path, '/');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Gestão Educacional</title>
    <link rel="stylesheet" href="<?php echo asset('css/style.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="login-container">
        <form action="process.php" method="POST" class="login-form">
            <h1>Login</h1>
            
            <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger">
                <?php
                switch($_GET['error']) {
                    case 'senha_invalida':
                        echo "Senha incorreta. Por favor, tente novamente.";
                        break;
                    case 'usuario_nao_encontrado':
                        echo "Usuário não encontrado. Verifique o email e tipo de usuário.";
                        break;
                    default:
                        echo "Erro ao fazer login. Por favor, tente novamente.";
                }
                ?>
            </div>
            <?php endif; ?>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label for="senha">Senha</label>
                <div class="password-container">
                    <input type="password" id="senha" name="senha" class="form-control" required>
                    <i class="toggle-password fas fa-eye" onclick="togglePassword()"></i>
                </div>
            </div>

            <div class="form-group">
                <label for="tipo">Tipo de Usuário</label>
                <select id="tipo" name="tipo" class="form-control" required>
                    <option value="" disabled selected>Selecione o tipo</option>
                    <option value="professor">Professor</option>
                    <option value="admin">Administrador</option>
                    <option value="aluno">Aluno</option>
                </select>
            </div>

            <button type="submit" class="btn">Entrar</button>
        </form>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('senha');
            const toggleIcon = document.querySelector('.toggle-password');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
