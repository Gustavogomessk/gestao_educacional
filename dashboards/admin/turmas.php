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
    $ano_letivo = $_POST['ano_letivo'] ?? '';
    $periodo = $_POST['periodo'] ?? '';
    $id = $_POST['id'] ?? null;
    $materias = $_POST['materias'] ?? [];
    $professores = $_POST['professores'] ?? [];

    $conn->begin_transaction();
    try {
        if ($id) { // Edição
            $stmt = $conn->prepare("UPDATE turmas SET nome = ?, ano_letivo = ?, periodo = ? WHERE id = ?");
            $stmt->bind_param("sisi", $nome, $ano_letivo, $periodo, $id);
            $stmt->execute();
        } else { // Inserção
            $stmt = $conn->prepare("INSERT INTO turmas (nome, ano_letivo, periodo) VALUES (?, ?, ?)");
            $stmt->bind_param("sis", $nome, $ano_letivo, $periodo);
            $stmt->execute();
            $id = $conn->insert_id;
        }

        // Remover matérias antigas (apenas na edição)
        if ($id) {
            $stmt = $conn->prepare("DELETE FROM turma_materia WHERE turma_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }

        // Inserir novas matérias
        if (!empty($materias)) {
            $stmt = $conn->prepare("INSERT INTO turma_materia (turma_id, materia_id, professor_id) VALUES (?, ?, ?)");
            foreach ($materias as $index => $materia_id) {
                $professor_id = $professores[$index] ?? null;
                if ($professor_id) {
                    $stmt->bind_param("iii", $id, $materia_id, $professor_id);
                    $stmt->execute();
                }
            }
        }

        $conn->commit();
        $success_msg = $id ? "Turma atualizada com sucesso!" : "Turma criada com sucesso!";
    } catch (Exception $e) {
        $conn->rollback();
        $error_msg = "Erro ao " . ($id ? "atualizar" : "criar") . " turma: " . $e->getMessage();
    }
}

// Processar exclusão
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM turmas WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success_msg = "Turma excluída com sucesso!";
    } else {
        $error_msg = "Erro ao excluir turma: " . $conn->error;
    }
}

// Buscar turma para edição
$turma_edit = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM turmas WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $turma_edit = $result->fetch_assoc();
}

// Buscar todas as turmas
$query = "SELECT t.*, 
          COUNT(DISTINCT ta.aluno_id) as total_alunos,
          COUNT(DISTINCT tm.materia_id) as total_materias
          FROM turmas t
          LEFT JOIN turma_aluno ta ON t.id = ta.turma_id
          LEFT JOIN turma_materia tm ON t.id = tm.turma_id
          GROUP BY t.id
          ORDER BY t.ano_letivo DESC, t.nome";
$result = $conn->query($query);

// Buscar todas as matérias disponíveis
$materias_query = "SELECT * FROM materias ORDER BY nome";
$materias_result = $conn->query($materias_query);

// Buscar todos os professores
$professores_query = "SELECT * FROM professores ORDER BY nome";
$professores_result = $conn->query($professores_query);

// Buscar matérias e professores da turma (para edição)
$materias_turma = [];
if ($turma_edit) {
    $stmt = $conn->prepare("
        SELECT tm.materia_id, tm.professor_id 
        FROM turma_materia tm
        WHERE tm.turma_id = ?
    ");
    $stmt->bind_param("i", $turma_edit['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $materias_turma[] = $row;
    }
}
?>

<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Painel Admin</h2>
                <p>Gerenciamento de Turmas</p>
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
                <h1><?php echo isset($_GET['edit']) ? 'Editar Turma' : (isset($_GET['action']) && $_GET['action'] == 'new' ? 'Nova Turma' : 'Gerenciar Turmas'); ?></h1>
                <?php if (!isset($_GET['edit']) && (!isset($_GET['action']) || $_GET['action'] != 'new')): ?>
                    <a href="?action=new" class="btn btn-primary"><i class="fas fa-plus"></i> Nova Turma</a>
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
                    <form method="POST" action="turmas.php">
                        <?php if ($turma_edit): ?>
                            <input type="hidden" name="id" value="<?php echo $turma_edit['id']; ?>">
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="nome">Nome da Turma</label>
                            <input type="text" id="nome" name="nome" class="form-control" 
                                   value="<?php echo $turma_edit ? $turma_edit['nome'] : ''; ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="ano_letivo">Ano Letivo</label>
                            <input type="number" id="ano_letivo" name="ano_letivo" class="form-control" 
                                   value="<?php echo $turma_edit ? $turma_edit['ano_letivo'] : date('Y'); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="periodo">Período</label>
                            <select id="periodo" name="periodo" class="form-control" required>
                                <option value="">Selecione o período</option>
                                <option value="Matutino" <?php echo $turma_edit && $turma_edit['periodo'] == 'Matutino' ? 'selected' : ''; ?>>Matutino</option>
                                <option value="Vespertino" <?php echo $turma_edit && $turma_edit['periodo'] == 'Vespertino' ? 'selected' : ''; ?>>Vespertino</option>
                                <option value="Noturno" <?php echo $turma_edit && $turma_edit['periodo'] == 'Noturno' ? 'selected' : ''; ?>>Noturno</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Matérias e Professores</label>
                            <div id="materias-container">
                                <?php if ($materias_turma): ?>
                                    <?php foreach ($materias_turma as $mt): ?>
                                        <div class="materia-row">
                                            <select name="materias[]" class="form-control materia-select" required>
                                                <option value="">Selecione uma matéria</option>
                                                <?php 
                                                $materias_result->data_seek(0);
                                                while ($materia = $materias_result->fetch_assoc()): 
                                                ?>
                                                    <option value="<?php echo $materia['id']; ?>" 
                                                            <?php echo $materia['id'] == $mt['materia_id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($materia['nome']); ?>
                                                    </option>
                                                <?php endwhile; ?>
                                            </select>
                                            <select name="professores[]" class="form-control professor-select" required>
                                                <option value="">Selecione um professor</option>
                                                <?php 
                                                $professores_result->data_seek(0);
                                                while ($professor = $professores_result->fetch_assoc()): 
                                                ?>
                                                    <option value="<?php echo $professor['id']; ?>"
                                                            <?php echo $professor['id'] == $mt['professor_id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($professor['nome']); ?>
                                                    </option>
                                                <?php endwhile; ?>
                                            </select>
                                            <button type="button" class="btn btn-danger remove-materia">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <button type="button" class="btn btn-success" id="add-materia">
                                <i class="fas fa-plus"></i> Adicionar Matéria
                            </button>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <?php echo $turma_edit ? 'Atualizar Turma' : 'Criar Turma'; ?>
                            </button>
                            <a href="turmas.php" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>

                <template id="materia-template">
                    <div class="materia-row">
                        <select name="materias[]" class="form-control materia-select" required>
                            <option value="">Selecione uma matéria</option>
                            <?php 
                            $materias_result->data_seek(0);
                            while ($materia = $materias_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $materia['id']; ?>">
                                    <?php echo htmlspecialchars($materia['nome']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <select name="professores[]" class="form-control professor-select" required>
                            <option value="">Selecione um professor</option>
                            <?php 
                            $professores_result->data_seek(0);
                            while ($professor = $professores_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $professor['id']; ?>">
                                    <?php echo htmlspecialchars($professor['nome']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <button type="button" class="btn btn-danger remove-materia">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </template>

                <style>
                    .materia-row {
                        display: flex;
                        gap: 10px;
                        margin-bottom: 10px;
                        align-items: center;
                    }

                    .materia-select,
                    .professor-select {
                        flex: 1;
                    }

                    #add-materia {
                        margin-top: 10px;
                    }

                    .remove-materia {
                        padding: 8px;
                        border-radius: 4px;
                    }
                </style>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const container = document.getElementById('materias-container');
                        const template = document.getElementById('materia-template');
                        const addButton = document.getElementById('add-materia');

                        // Adicionar matéria
                        addButton.addEventListener('click', function() {
                            const clone = template.content.cloneNode(true);
                            container.appendChild(clone);
                        });

                        // Remover matéria
                        container.addEventListener('click', function(e) {
                            if (e.target.closest('.remove-materia')) {
                                e.target.closest('.materia-row').remove();
                            }
                        });

                        // Adicionar primeira linha se não houver nenhuma
                        if (container.children.length === 0) {
                            addButton.click();
                        }
                    });
                </script>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th>Ano Letivo</th>
                                <th>Período</th>
                                <th>Alunos</th>
                                <th>Matérias</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['nome']); ?></td>
                                        <td><?php echo $row['ano_letivo']; ?></td>
                                        <td><?php echo htmlspecialchars($row['periodo']); ?></td>
                                        <td><?php echo $row['total_alunos']; ?></td>
                                        <td><?php echo $row['total_materias']; ?></td>
                                        <td class="actions">
                                            <a href="?edit=<?php echo $row['id']; ?>" class="btn-icon" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="turma_materias.php?turma_id=<?php echo $row['id']; ?>" class="btn-icon" title="Gerenciar Matérias">
                                                <i class="fas fa-book"></i>
                                            </a>
                                            <a href="?delete=<?php echo $row['id']; ?>" class="btn-icon text-danger" 
                                               onclick="return confirm('Tem certeza que deseja excluir esta turma?');" title="Excluir">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">Nenhuma turma cadastrada.</td>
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

        .btn-primary {
            background: #3498db;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            margin-left: 10px;
        }

        .form-actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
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
    </style>
</body>
</html> 