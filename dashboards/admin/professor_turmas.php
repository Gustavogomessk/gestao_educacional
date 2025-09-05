<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

require_once '../../includes/header.php';

// Verificar se foi fornecido um ID de professor
if (!isset($_GET['professor_id'])) {
    header('Location: professores.php');
    exit();
}

$professor_id = $_GET['professor_id'];

// Buscar informações do professor
$stmt = $conn->prepare("SELECT p.*, u.email FROM professores p JOIN usuarios u ON p.usuario_id = u.id WHERE p.id = ?");
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$professor = $stmt->get_result()->fetch_assoc();

if (!$professor) {
    header('Location: professores.php');
    exit();
}

// Processar adição de turma/matéria
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_turma_materia'])) {
        $turma_id = $_POST['turma_id'];
        $materia_id = $_POST['materia_id'];
        
        $stmt = $conn->prepare("INSERT IGNORE INTO turma_materia (turma_id, materia_id, professor_id) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $turma_id, $materia_id, $professor_id);
        
        if ($stmt->execute()) {
            $success_msg = "Turma e matéria atribuídas com sucesso!";
        } else {
            $error_msg = "Erro ao atribuir turma e matéria: " . $conn->error;
        }
    }
    
    if (isset($_POST['remove_turma_materia'])) {
        list($turma_id, $materia_id) = explode('_', $_POST['remove_turma_materia']);
        $stmt = $conn->prepare("DELETE FROM turma_materia WHERE turma_id = ? AND materia_id = ? AND professor_id = ?");
        $stmt->bind_param("iii", $turma_id, $materia_id, $professor_id);
        
        if ($stmt->execute()) {
            $success_msg = "Atribuição removida com sucesso!";
        } else {
            $error_msg = "Erro ao remover atribuição.";
        }
    }
}

// Buscar turmas e matérias atribuídas ao professor
$query = "SELECT tm.*, t.nome as turma_nome, t.periodo, m.nome as materia_nome, m.carga_horaria
          FROM turma_materia tm
          JOIN turmas t ON tm.turma_id = t.id
          JOIN materias m ON tm.materia_id = m.id
          WHERE tm.professor_id = ?
          ORDER BY t.nome, m.nome";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$atribuicoes = $stmt->get_result();

// Buscar turmas disponíveis
$query = "SELECT * FROM turmas ORDER BY nome";
$turmas = $conn->query($query);

// Buscar matérias disponíveis
$query = "SELECT * FROM materias ORDER BY nome";
$materias = $conn->query($query);
?>

<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Painel Admin</h2>
                <p>Gerenciamento de Turmas do Professor</p>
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
                <h1>Gerenciar Turmas - <?php echo htmlspecialchars($professor['nome']); ?></h1>
                <a href="professores.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Voltar para Professores
                </a>
            </div>

            <?php if (isset($success_msg)): ?>
                <div class="alert alert-success"><?php echo $success_msg; ?></div>
            <?php endif; ?>

            <?php if (isset($error_msg)): ?>
                <div class="alert alert-danger"><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <div class="content-grid">
                <!-- Lista de Turmas Atribuídas -->
                <div class="table-container">
                    <h2>Turmas e Matérias Atribuídas</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Turma</th>
                                <th>Período</th>
                                <th>Matéria</th>
                                <th>Carga Horária</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($atribuicoes->num_rows > 0): ?>
                                <?php while ($atribuicao = $atribuicoes->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($atribuicao['turma_nome']); ?></td>
                                        <td><?php echo htmlspecialchars($atribuicao['periodo']); ?></td>
                                        <td><?php echo htmlspecialchars($atribuicao['materia_nome']); ?></td>
                                        <td><?php echo $atribuicao['carga_horaria']; ?> horas</td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="remove_turma_materia" 
                                                       value="<?php echo $atribuicao['turma_id'] . '_' . $atribuicao['materia_id']; ?>">
                                                <button type="submit" class="btn-icon text-danger" 
                                                        onclick="return confirm('Tem certeza que deseja remover esta atribuição?');">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center">Nenhuma turma atribuída a este professor.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Formulário para Adicionar Turma/Matéria -->
                <div class="form-container">
                    <h2>Adicionar Turma e Matéria</h2>
                    <?php if ($turmas->num_rows > 0 && $materias->num_rows > 0): ?>
                        <form method="POST">
                            <div class="form-group">
                                <label for="turma_id">Turma</label>
                                <select name="turma_id" id="turma_id" class="form-control" required>
                                    <option value="">Selecione uma turma</option>
                                    <?php while ($turma = $turmas->fetch_assoc()): ?>
                                        <option value="<?php echo $turma['id']; ?>">
                                            <?php echo htmlspecialchars($turma['nome'] . ' (' . $turma['periodo'] . ')'); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="materia_id">Matéria</label>
                                <select name="materia_id" id="materia_id" class="form-control" required>
                                    <option value="">Selecione uma matéria</option>
                                    <?php while ($materia = $materias->fetch_assoc()): ?>
                                        <option value="<?php echo $materia['id']; ?>">
                                            <?php echo htmlspecialchars($materia['nome'] . ' (' . $materia['carga_horaria'] . 'h)'); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <button type="submit" name="add_turma_materia" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Adicionar Atribuição
                            </button>
                        </form>
                    <?php else: ?>
                        <?php if ($turmas->num_rows === 0): ?>
                            <p class="text-center">Não há turmas disponíveis para atribuir.</p>
                        <?php endif; ?>
                        <?php if ($materias->num_rows === 0): ?>
                            <p class="text-center">Não há matérias disponíveis para atribuir.</p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <style>
        .content-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }

        .form-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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

        .btn-icon {
            color: #3498db;
            text-decoration: none;
            font-size: 1.1em;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0;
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

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html> 