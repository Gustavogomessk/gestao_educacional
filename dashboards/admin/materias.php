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
    $descricao = $_POST['descricao'] ?? '';
    $carga_horaria = $_POST['carga_horaria'] ?? '';
    $id = $_POST['id'] ?? null;
    $turma_id = $_POST['turma_id'] ?? null;
    $professor_id = $_POST['professor_id'] ?? null;

    // Validar campos obrigatórios para nova matéria
    if (!$id && (!$turma_id || !$professor_id)) {
        $error_msg = "É necessário selecionar uma turma e um professor para cadastrar a matéria.";
    } else {
        if ($id) { // Edição
            $stmt = $conn->prepare("UPDATE materias SET nome = ?, descricao = ?, carga_horaria = ? WHERE id = ?");
            $stmt->bind_param("ssii", $nome, $descricao, $carga_horaria, $id);
        } else { // Inserção
            $conn->begin_transaction();
            try {
                // Inserir a matéria
                $stmt = $conn->prepare("INSERT INTO materias (nome, descricao, carga_horaria) VALUES (?, ?, ?)");
                $stmt->bind_param("ssi", $nome, $descricao, $carga_horaria);
                $stmt->execute();
                $materia_id = $conn->insert_id;

                // Inserir o relacionamento com a turma e professor (agora obrigatório)
                $stmt = $conn->prepare("INSERT INTO turma_materia (turma_id, materia_id, professor_id) VALUES (?, ?, ?)");
                $stmt->bind_param("iii", $turma_id, $materia_id, $professor_id);
                $stmt->execute();

                $conn->commit();
                $success_msg = "Matéria cadastrada com sucesso!";
            } catch (Exception $e) {
                $conn->rollback();
                $error_msg = "Erro ao cadastrar matéria: " . $e->getMessage();
            }
        }
    }
}

// Processar exclusão
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM materias WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success_msg = "Matéria excluída com sucesso!";
    } else {
        $error_msg = "Erro ao excluir matéria: " . $conn->error;
    }
}

// Buscar matéria para edição
$materia_edit = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM materias WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $materia_edit = $result->fetch_assoc();
}

// Buscar turmas e professores para o formulário
$turmas = $conn->query("SELECT * FROM turmas ORDER BY nome");
$professores = $conn->query("SELECT * FROM professores ORDER BY nome");

// Buscar todas as matérias
$query = "SELECT m.*, 
          (SELECT COUNT(DISTINCT turma_id) FROM turma_materia WHERE materia_id = m.id) as total_turmas
          FROM materias m
          ORDER BY m.nome";
$result = $conn->query($query);
?>

<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Painel Admin</h2>
                <p>Gerenciamento de Matérias</p>
            </div>
            <div class="sidebar-menu">
                <a href="index.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a href="alunos.php"><i class="fas fa-user-graduate"></i> Alunos</a>
                <a href="professores.php"><i class="fas fa-chalkboard-teacher"></i> Professores</a>
                <a href="turmas.php"><i class="fas fa-users"></i> Turmas</a>
                <a href="materias.php" class="active"><i class="fas fa-book"></i> Matérias</a>
                <a href="notas.php"><i class="fas fa-star"></i> Notas</a>
                <a href="../../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1><?php echo isset($_GET['edit']) ? 'Editar Matéria' : (isset($_GET['action']) && $_GET['action'] == 'new' ? 'Nova Matéria' : 'Gerenciar Matérias'); ?></h1>
                <?php if (!isset($_GET['edit']) && (!isset($_GET['action']) || $_GET['action'] != 'new')): ?>
                    <a href="?action=new" class="btn btn-primary"><i class="fas fa-plus"></i> Nova Matéria</a>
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
                    <form method="POST" action="materias.php">
                        <?php if ($materia_edit): ?>
                            <input type="hidden" name="id" value="<?php echo $materia_edit['id']; ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="nome">Nome da Matéria</label>
                            <input type="text" id="nome" name="nome" class="form-control" 
                                   value="<?php echo $materia_edit ? $materia_edit['nome'] : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="descricao">Descrição</label>
                            <textarea id="descricao" name="descricao" class="form-control" rows="4"><?php echo $materia_edit ? $materia_edit['descricao'] : ''; ?></textarea>
                        </div>

                        <div class="form-group">
                            <label for="carga_horaria">Carga Horária (horas)</label>
                            <input type="number" id="carga_horaria" name="carga_horaria" class="form-control" 
                                   value="<?php echo $materia_edit ? $materia_edit['carga_horaria'] : ''; ?>" required>
                        </div>

                        <?php if (!$materia_edit): ?>
                            <div class="form-group">
                                <label for="turma_id">Turma <span class="text-danger">*</span></label>
                                <select id="turma_id" name="turma_id" class="form-control" required>
                                    <option value="">Selecione uma turma</option>
                                    <?php while ($turma = $turmas->fetch_assoc()): ?>
                                        <option value="<?php echo $turma['id']; ?>">
                                            <?php echo htmlspecialchars($turma['nome'] . ' (' . $turma['periodo'] . ' - ' . $turma['ano_letivo'] . ')'); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="professor_id">Professor <span class="text-danger">*</span></label>
                                <select id="professor_id" name="professor_id" class="form-control" required>
                                    <option value="">Selecione um professor</option>
                                    <?php while ($professor = $professores->fetch_assoc()): ?>
                                        <option value="<?php echo $professor['id']; ?>">
                                            <?php echo htmlspecialchars($professor['nome']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> É necessário vincular a matéria a uma turma e um professor.
                            </div>
                        <?php endif; ?>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $materia_edit ? 'Atualizar Matéria' : 'Cadastrar Matéria'; ?>
                            </button>
                            <a href="materias.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Descrição</th>
                                <th>Carga Horária</th>
                                <th>Turmas</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['nome']); ?></td>
                                        <td><?php echo htmlspecialchars($row['descricao'] ?? '-'); ?></td>
                                        <td><?php echo $row['carga_horaria']; ?> horas</td>
                                        <td><?php echo $row['total_turmas']; ?></td>
                                        <td class="actions">
                                            <a href="?edit=<?php echo $row['id']; ?>" class="btn-icon" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="turma_materias.php?materia_id=<?php echo $row['id']; ?>" class="btn-icon text-primary" title="Gerenciar Turmas e Professores">
                                                <i class="fas fa-users"></i>
                                            </a>
                                            <a href="?delete=<?php echo $row['id']; ?>" class="btn-icon text-danger" 
                                               onclick="return confirm('Tem certeza que deseja excluir esta matéria?');" title="Excluir">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">Nenhuma matéria cadastrada.</td>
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

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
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