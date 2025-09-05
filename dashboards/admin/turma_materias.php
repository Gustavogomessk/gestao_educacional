<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

require_once '../../includes/header.php';

// Verificar se foi fornecido um ID de turma
if (!isset($_GET['turma_id'])) {
    header('Location: turmas.php');
    exit();
}

$turma_id = $_GET['turma_id'];

// Buscar informações da turma
$stmt = $conn->prepare("SELECT * FROM turmas WHERE id = ?");
$stmt->bind_param("i", $turma_id);
$stmt->execute();
$turma = $stmt->get_result()->fetch_assoc();

if (!$turma) {
    header('Location: turmas.php');
    exit();
}

// Processar adição de matéria
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_materia'])) {
        $materia_id = $_POST['materia_id'];
        $professor_id = $_POST['professor_id'];
        
        // Verificar se já existe esta combinação de turma/matéria
        $stmt = $conn->prepare("SELECT id FROM turma_materia WHERE turma_id = ? AND materia_id = ?");
        $stmt->bind_param("ii", $turma_id, $materia_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error_msg = "Esta matéria já está atribuída a esta turma.";
        } else {
            $stmt = $conn->prepare("INSERT INTO turma_materia (turma_id, materia_id, professor_id) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $turma_id, $materia_id, $professor_id);
            
            if ($stmt->execute()) {
                $success_msg = "Matéria e professor atribuídos com sucesso!";
            } else {
                $error_msg = "Erro ao atribuir matéria e professor: " . $conn->error;
            }
        }
    }
    
    if (isset($_POST['remove_materia'])) {
        $materia_id = $_POST['remove_materia'];
        $stmt = $conn->prepare("DELETE FROM turma_materia WHERE turma_id = ? AND materia_id = ?");
        $stmt->bind_param("ii", $turma_id, $materia_id);
        
        if ($stmt->execute()) {
            $success_msg = "Matéria removida da turma com sucesso!";
        } else {
            $error_msg = "Erro ao remover matéria da turma.";
        }
    }

    if (isset($_POST['update_professor'])) {
        $materia_id = $_POST['materia_id'];
        $professor_id = $_POST['professor_id'];
        
        $stmt = $conn->prepare("UPDATE turma_materia SET professor_id = ? WHERE turma_id = ? AND materia_id = ?");
        $stmt->bind_param("iii", $professor_id, $turma_id, $materia_id);
        
        if ($stmt->execute()) {
            $success_msg = "Professor atualizado com sucesso!";
        } else {
            $error_msg = "Erro ao atualizar professor: " . $conn->error;
        }
    }
}

// Buscar matérias da turma
$query = "SELECT m.*, p.nome as professor_nome, p.id as professor_id, tm.id as turma_materia_id
          FROM materias m
          INNER JOIN turma_materia tm ON m.id = tm.materia_id
          INNER JOIN professores p ON tm.professor_id = p.id
          WHERE tm.turma_id = ?
          ORDER BY m.nome";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $turma_id);
$stmt->execute();
$materias_turma = $stmt->get_result();

// Buscar matérias disponíveis (que ainda não estão na turma)
$query = "SELECT m.*
          FROM materias m
          WHERE m.id NOT IN (
              SELECT materia_id 
              FROM turma_materia 
              WHERE turma_id = ?
          )
          ORDER BY m.nome";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $turma_id);
$stmt->execute();
$materias_disponiveis = $stmt->get_result();

// Buscar professores
$query = "SELECT * FROM professores ORDER BY nome";
$professores = $conn->query($query);
?>

<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Painel Admin</h2>
                <p>Gerenciamento de Matérias da Turma</p>
            </div>
            <div class="sidebar-menu">
                <a href="index.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a href="alunos.php"><i class="fas fa-user-graduate"></i> Alunos</a>
                <a href="professores.php"><i class="fas fa-chalkboard-teacher"></i> Professores</a>
                <a href="turmas.php" class="active"><i class="fas fa-users"></i> Turmas</a>
                <a href="materias.php"><i class="fas fa-book"></i> Matérias</a>
                <a href="notas.php"><i class="fas fa-star"></i> Notas</a>
                <a href="../../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1>Gerenciar Matérias - <?php echo htmlspecialchars($turma['nome']); ?></h1>
                <div class="header-actions">
                    <span class="turma-info">
                        <strong>Período:</strong> <?php echo htmlspecialchars($turma['periodo']); ?> |
                        <strong>Ano Letivo:</strong> <?php echo $turma['ano_letivo']; ?>
                    </span>
                    <a href="turmas.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar para Turmas
                    </a>
                </div>
            </div>

            <?php if (isset($success_msg)): ?>
                <div class="alert alert-success"><?php echo $success_msg; ?></div>
            <?php endif; ?>

            <?php if (isset($error_msg)): ?>
                <div class="alert alert-danger"><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <div class="content-grid">
                <!-- Lista de Matérias da Turma -->
                <div class="table-container">
                    <div class="card">
                        <div class="card-header">
                            <h2>Matérias e Professores Atribuídos</h2>
                        </div>
                        <div class="card-body">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Matéria</th>
                                        <th>Professor</th>
                                        <th>Carga Horária</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($materias_turma->num_rows > 0): ?>
                                        <?php while ($materia = $materias_turma->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($materia['nome']); ?></td>
                                                <td>
                                                    <form method="POST" class="inline-form">
                                                        <input type="hidden" name="materia_id" value="<?php echo $materia['id']; ?>">
                                                        <select name="professor_id" class="form-control form-control-sm" 
                                                                onchange="this.form.submit()" style="width: auto;">
                                                            <?php 
                                                            $professores->data_seek(0);
                                                            while ($professor = $professores->fetch_assoc()): 
                                                            ?>
                                                                <option value="<?php echo $professor['id']; ?>"
                                                                        <?php echo $professor['id'] == $materia['professor_id'] ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars($professor['nome']); ?>
                                                                </option>
                                                            <?php endwhile; ?>
                                                        </select>
                                                        <input type="hidden" name="update_professor" value="1">
                                                    </form>
                                                </td>
                                                <td><?php echo $materia['carga_horaria']; ?> horas</td>
                                                <td>
                                                    <form method="POST" style="display: inline;">
                                                        <input type="hidden" name="remove_materia" value="<?php echo $materia['id']; ?>">
                                                        <button type="submit" class="btn-icon text-danger" 
                                                                onclick="return confirm('Tem certeza que deseja remover esta matéria da turma?');">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center">Nenhuma matéria atribuída a esta turma.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Formulário para Adicionar Matérias -->
                <div class="form-container">
                    <div class="card">
                        <div class="card-header">
                            <h2>Adicionar Matéria</h2>
                        </div>
                        <div class="card-body">
                            <?php if ($materias_disponiveis->num_rows > 0 && $professores->num_rows > 0): ?>
                                <form method="POST">
                                    <div class="form-group">
                                        <label for="materia_id">Matéria</label>
                                        <select name="materia_id" id="materia_id" class="form-control" required>
                                            <option value="">Selecione uma matéria</option>
                                            <?php while ($materia = $materias_disponiveis->fetch_assoc()): ?>
                                                <option value="<?php echo $materia['id']; ?>">
                                                    <?php echo htmlspecialchars($materia['nome']); ?> 
                                                    (<?php echo $materia['carga_horaria']; ?>h)
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="professor_id">Professor</label>
                                        <select name="professor_id" id="professor_id" class="form-control" required>
                                            <option value="">Selecione um professor</option>
                                            <?php 
                                            $professores->data_seek(0);
                                            while ($professor = $professores->fetch_assoc()): 
                                            ?>
                                                <option value="<?php echo $professor['id']; ?>">
                                                    <?php echo htmlspecialchars($professor['nome']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>

                                    <button type="submit" name="add_materia" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Adicionar Matéria
                                    </button>
                                </form>
                            <?php else: ?>
                                <?php if ($materias_disponiveis->num_rows === 0): ?>
                                    <div class="alert alert-info">
                                        Não há matérias disponíveis para adicionar.
                                        <a href="materias.php" class="alert-link">Cadastrar nova matéria</a>
                                    </div>
                                <?php endif; ?>
                                <?php if ($professores->num_rows === 0): ?>
                                    <div class="alert alert-info">
                                        Não há professores cadastrados no sistema.
                                        <a href="professores.php" class="alert-link">Cadastrar novo professor</a>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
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

        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .card-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.2em;
            color: #2c3e50;
        }

        .card-body {
            padding: 20px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .turma-info {
            font-size: 0.9em;
            color: #666;
        }

        .form-control-sm {
            padding: 4px 8px;
            font-size: 0.9em;
        }

        .inline-form {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 15px;
        }

        .alert-link {
            color: #0c5460;
            font-weight: bold;
            text-decoration: none;
        }

        .alert-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .header-actions {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</body>
</html> 