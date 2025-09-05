<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

require_once '../../includes/header.php';

// Processar formulário de adição/edição
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';
    $cpf = $_POST['cpf'] ?? '';
    $data_nascimento = $_POST['data_nascimento'] ?? '';
    $telefone = $_POST['telefone'] ?? '';
    $formacao = $_POST['formacao'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $id = $_POST['id'] ?? null;

    if ($id) { // Edição
        if ($senha) {
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE usuarios SET email = ?, senha = ? WHERE id = ?");
            $stmt->bind_param("ssi", $email, $senha_hash, $id);
            $stmt->execute();
        }
        
        $stmt = $conn->prepare("UPDATE professores SET nome = ?, cpf = ?, data_nascimento = ?, telefone = ?, formacao = ? WHERE usuario_id = ?");
        $stmt->bind_param("sssssi", $nome, $cpf, $data_nascimento, $telefone, $formacao, $id);
    } else { // Inserção
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
        
        // Inserir usuário
        $stmt = $conn->prepare("INSERT INTO usuarios (email, senha, tipo) VALUES (?, ?, 'professor')");
        $stmt->bind_param("ss", $email, $senha_hash);
        $stmt->execute();
        $usuario_id = $conn->insert_id;
        
        // Inserir professor
        $stmt = $conn->prepare("INSERT INTO professores (nome, cpf, data_nascimento, telefone, formacao, usuario_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $nome, $cpf, $data_nascimento, $telefone, $formacao, $usuario_id);
    }

    if ($stmt->execute()) {
        $success_msg = $id ? "Professor atualizado com sucesso!" : "Professor cadastrado com sucesso!";
    } else {
        $error_msg = "Erro ao " . ($id ? "atualizar" : "cadastrar") . " professor: " . $conn->error;
    }
}

// Processar exclusão
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // Primeiro excluir o professor
    $stmt = $conn->prepare("DELETE FROM professores WHERE usuario_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    
    // Depois excluir o usuário
    $stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success_msg = "Professor excluído com sucesso!";
    } else {
        $error_msg = "Erro ao excluir professor: " . $conn->error;
    }
}

// Buscar professor para edição
$professor_edit = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $query = "SELECT p.*, u.email 
              FROM professores p 
              JOIN usuarios u ON p.usuario_id = u.id 
              WHERE u.id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $professor_edit = $result->fetch_assoc();
}

// Buscar todos os professores
$query = "SELECT p.*, u.email, u.id as usuario_id,
          (SELECT COUNT(DISTINCT turma_id) FROM turma_materia WHERE professor_id = p.id) as total_turmas
          FROM professores p
          JOIN usuarios u ON p.usuario_id = u.id
          ORDER BY p.nome";
$result = $conn->query($query);
?>

<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Painel Admin</h2>
                <p>Gerenciamento de Professores</p>
            </div>
            <div class="sidebar-menu">
                <a href="index.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a href="alunos.php"><i class="fas fa-user-graduate"></i> Alunos</a>
                <a href="professores.php" class="active"><i class="fas fa-chalkboard-teacher"></i> Professores</a>
                <a href="turmas.php"><i class="fas fa-users"></i> Turmas</a>
                <a href="materias.php"><i class="fas fa-book"></i> Matérias</a>
                <a href="notas.php"><i class="fas fa-star"></i> Notas</a>
                <a href="../../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1><?php echo isset($_GET['edit']) ? 'Editar Professor' : (isset($_GET['action']) && $_GET['action'] == 'new' ? 'Novo Professor' : 'Gerenciar Professores'); ?></h1>
                <?php if (!isset($_GET['edit']) && (!isset($_GET['action']) || $_GET['action'] != 'new')): ?>
                    <a href="?action=new" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Professor</a>
                <?php endif; ?>
            </div>

            <?php if (isset($success_msg)): ?>
                <div class="alert alert-success"><?php echo $success_msg; ?></div>
            <?php endif; ?>

            <?php if (isset($error_msg)): ?>
                <div class="alert alert-danger"><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <?php if (isset($_GET['edit']) || (isset($_GET['action']) && $_GET['action'] == 'new')): ?>
                <div class="form-container">
                    <form method="POST" action="professores.php">
                        <?php if ($professor_edit): ?>
                            <input type="hidden" name="id" value="<?php echo $professor_edit['usuario_id']; ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="nome">Nome Completo</label>
                            <input type="text" id="nome" name="nome" class="form-control" 
                                   value="<?php echo $professor_edit ? $professor_edit['nome'] : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo $professor_edit ? $professor_edit['email'] : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="cpf">CPF</label>
                            <input type="text" id="cpf" name="cpf" class="form-control" 
                                   value="<?php echo $professor_edit ? $professor_edit['cpf'] : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="data_nascimento">Data de Nascimento</label>
                            <input type="date" id="data_nascimento" name="data_nascimento" class="form-control" 
                                   value="<?php echo $professor_edit ? $professor_edit['data_nascimento'] : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="telefone">Telefone</label>
                            <input type="text" id="telefone" name="telefone" class="form-control" 
                                   value="<?php echo $professor_edit ? $professor_edit['telefone'] : ''; ?>">
                        </div>

                        <div class="form-group">
                            <label for="formacao">Formação Acadêmica</label>
                            <input type="text" id="formacao" name="formacao" class="form-control" 
                                   value="<?php echo $professor_edit ? $professor_edit['formacao'] : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="senha">Senha<?php echo $professor_edit ? ' (deixe em branco para manter a atual)' : ''; ?></label>
                            <input type="password" id="senha" name="senha" class="form-control" 
                                   <?php echo !$professor_edit ? 'required' : ''; ?>>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $professor_edit ? 'Atualizar Professor' : 'Cadastrar Professor'; ?>
                            </button>
                            <a href="professores.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Email</th>
                                <th>CPF</th>
                                <th>Formação</th>
                                <th>Telefone</th>
                                <th>Turmas</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['nome']); ?></td>
                                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                                        <td><?php echo htmlspecialchars($row['cpf']); ?></td>
                                        <td><?php echo htmlspecialchars($row['formacao']); ?></td>
                                        <td><?php echo htmlspecialchars($row['telefone'] ?? '-'); ?></td>
                                        <td><?php echo $row['total_turmas']; ?></td>
                                        <td class="actions">
                                            <a href="?edit=<?php echo $row['usuario_id']; ?>" class="btn-icon" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="professor_turmas.php?professor_id=<?php echo $row['id']; ?>" class="btn-icon" title="Gerenciar Turmas">
                                                <i class="fas fa-users"></i>
                                            </a>
                                            <a href="?delete=<?php echo $row['usuario_id']; ?>" class="btn-icon text-danger" 
                                               onclick="return confirm('Tem certeza que deseja excluir este professor?');" title="Excluir">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">Nenhum professor cadastrado.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <style>
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .form-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-control {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .form-actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
        }

        .btn {
            padding: 8px 15px;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .actions {
            display: flex;
            gap: 10px;
        }

        .btn-icon {
            color: #3498db;
            text-decoration: none;
            font-size: 1.1em;
        }

        .text-danger {
            color: #e74c3c;
        }

        .text-center {
            text-align: center;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</body>
</html> 