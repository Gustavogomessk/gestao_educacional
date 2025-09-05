<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../index.php');
    exit();
}

require_once '../../includes/header.php';

// Verificar se é admin ou professor
$is_admin = $_SESSION['tipo'] === 'admin';
$professor_id = null;

if (!$is_admin) {
    if ($_SESSION['tipo'] !== 'professor') {
        header('Location: ../../index.php');
        exit();
    }
    // Buscar ID do professor
    $stmt = $conn->prepare("SELECT id FROM professores WHERE usuario_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $professor = $result->fetch_assoc();
    $professor_id = $professor['id'];
}

// Processar o lançamento/atualização de nota
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lancar_nota'])) {
    $turma_id = $_POST['turma_id'];
    $materia_id = $_POST['materia_id'];
    $bimestre = $_POST['bimestre'];
    $tipo_avaliacao = $_POST['tipo_avaliacao'];
    $data_avaliacao = $_POST['data_avaliacao'];
    $alunos = $_POST['alunos'] ?? [];
    $notas = $_POST['notas'] ?? [];
    $nota_ids = $_POST['nota_ids'] ?? [];
    
    // Verificar se o professor tem permissão para esta matéria
    if (!$is_admin) {
        $stmt = $conn->prepare("SELECT 1 FROM turma_materia WHERE turma_id = ? AND materia_id = ? AND professor_id = ?");
        $stmt->bind_param("iii", $turma_id, $materia_id, $professor_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $error_msg = "Você não tem permissão para lançar notas nesta matéria.";
        }
    }
    
    if (!isset($error_msg)) {
        $conn->begin_transaction();
        try {
            foreach ($alunos as $aluno_id) {
                if (!isset($notas[$aluno_id]) || $notas[$aluno_id] === '') continue;
                
                $nota = floatval($notas[$aluno_id]);
                
                // Se tiver ID da nota, atualizar
                if (isset($nota_ids[$aluno_id]) && $nota_ids[$aluno_id] !== '') {
                    $nota_id = $nota_ids[$aluno_id];
                    $stmt = $conn->prepare("UPDATE notas SET valor = ?, data_avaliacao = ? WHERE id = ?");
                    $stmt->bind_param("dsi", $nota, $data_avaliacao, $nota_id);
                } else {
                    // Verificar se já existe uma nota para este aluno/matéria/bimestre/tipo
                    $stmt = $conn->prepare("SELECT id FROM notas WHERE aluno_id = ? AND turma_id = ? AND materia_id = ? AND bimestre = ? AND tipo_avaliacao = ?");
                    $stmt->bind_param("iiiis", $aluno_id, $turma_id, $materia_id, $bimestre, $tipo_avaliacao);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        // Atualizar nota existente
                        $nota_existente = $result->fetch_assoc();
                        $nota_id = $nota_existente['id'];
                        $stmt = $conn->prepare("UPDATE notas SET valor = ?, data_avaliacao = ? WHERE id = ?");
                        $stmt->bind_param("dsi", $nota, $data_avaliacao, $nota_id);
                    } else {
                        // Inserir nova nota
                        $stmt = $conn->prepare("INSERT INTO notas (aluno_id, turma_id, materia_id, valor, bimestre, tipo_avaliacao, data_avaliacao) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $stmt->bind_param("iiidiss", $aluno_id, $turma_id, $materia_id, $nota, $bimestre, $tipo_avaliacao, $data_avaliacao);
                    }
                }
                
                if (!$stmt->execute()) {
                    throw new Exception("Erro ao salvar nota: " . $stmt->error);
                }
            }
            
            $conn->commit();
            $success_msg = "Notas lançadas com sucesso!";
            
            // Se for uma requisição AJAX, retornar resposta JSON
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => $success_msg]);
                exit;
            }
            
        } catch (Exception $e) {
            $conn->rollback();
            $error_msg = "Erro ao lançar notas: " . $e->getMessage();
            
            // Se for uma requisição AJAX, retornar resposta JSON
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $error_msg]);
                exit;
            }
        }
    }
}

// Buscar turmas (filtradas por professor se não for admin)
if ($is_admin) {
    $query = "SELECT DISTINCT t.* FROM turmas t ORDER BY t.ano_letivo DESC, t.nome";
    $turmas = $conn->query($query);
} else {
    $stmt = $conn->prepare("SELECT DISTINCT t.* 
                           FROM turmas t 
                           INNER JOIN turma_materia tm ON t.id = tm.turma_id 
                           WHERE tm.professor_id = ?
                           ORDER BY t.ano_letivo DESC, t.nome");
    $stmt->bind_param("i", $professor_id);
    $stmt->execute();
    $turmas = $stmt->get_result();
}

// Buscar matérias se uma turma foi selecionada
$materias = null;
if (isset($_GET['turma_id'])) {
    $turma_id = $_GET['turma_id'];
    if ($is_admin) {
        $stmt = $conn->prepare("SELECT m.*, p.nome as professor_nome 
                               FROM materias m
                               INNER JOIN turma_materia tm ON m.id = tm.materia_id
                               INNER JOIN professores p ON tm.professor_id = p.id
                               WHERE tm.turma_id = ?
                               ORDER BY m.nome");
        $stmt->bind_param("i", $turma_id);
    } else {
        $stmt = $conn->prepare("SELECT m.* 
                               FROM materias m
                               INNER JOIN turma_materia tm ON m.id = tm.materia_id
                               WHERE tm.turma_id = ? AND tm.professor_id = ?
                               ORDER BY m.nome");
        $stmt->bind_param("ii", $turma_id, $professor_id);
    }
    $stmt->execute();
    $materias = $stmt->get_result();
}

// Buscar alunos e notas se turma e matéria foram selecionadas
$alunos_notas = null;
if (isset($_GET['turma_id']) && isset($_GET['materia_id'])) {
    $materia_id = $_GET['materia_id'];
    
    $query = "SELECT a.id, a.nome, u.email,
              GROUP_CONCAT(DISTINCT CONCAT(n.bimestre, ':', n.tipo_avaliacao, ':', n.valor) ORDER BY n.bimestre, n.tipo_avaliacao) as notas_info
              FROM alunos a
              INNER JOIN usuarios u ON a.usuario_id = u.id
              INNER JOIN turma_aluno ta ON a.id = ta.aluno_id
              LEFT JOIN notas n ON a.id = n.aluno_id AND n.materia_id = ?
              WHERE ta.turma_id = ? AND ta.status = 'ativo'
              GROUP BY a.id
              ORDER BY a.nome";
              
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $materia_id, $turma_id);
    $stmt->execute();
    $alunos_notas = $stmt->get_result();
}
?>

<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Painel <?php echo $is_admin ? 'Admin' : 'Professor'; ?></h2>
                <p>Gerenciamento de Notas</p>
            </div>
            <div class="sidebar-menu">
                <a href="index.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                <?php if ($is_admin): ?>
                    <a href="alunos.php"><i class="fas fa-user-graduate"></i> Alunos</a>
                    <a href="professores.php"><i class="fas fa-chalkboard-teacher"></i> Professores</a>
                    <a href="turmas.php"><i class="fas fa-users"></i> Turmas</a>
                    <a href="materias.php"><i class="fas fa-book"></i> Matérias</a>
                <?php endif; ?>
                <a href="notas.php" class="active"><i class="fas fa-star"></i> Notas</a>
                <a href="../../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1>Gerenciamento de Notas</h1>
            </div>

            <?php if (isset($success_msg)): ?>
                <div class="alert alert-success"><?php echo $success_msg; ?></div>
            <?php endif; ?>

            <?php if (isset($error_msg)): ?>
                <div class="alert alert-danger"><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <div class="filters-container card">
                <div class="card-header">
                    <h2>Filtros</h2>
                </div>
                <div class="card-body">
                    <form method="GET" class="filters-form">
                        <div class="form-group">
                            <label for="turma_id">Turma</label>
                            <select name="turma_id" id="turma_id" class="form-control" onchange="this.form.submit()">
                                <option value="">Selecione uma turma</option>
                                <?php while ($turma = $turmas->fetch_assoc()): ?>
                                    <option value="<?php echo $turma['id']; ?>" 
                                            <?php echo (isset($_GET['turma_id']) && $_GET['turma_id'] == $turma['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($turma['nome'] . ' (' . $turma['periodo'] . ' - ' . $turma['ano_letivo'] . ')'); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <?php if (isset($_GET['turma_id']) && $materias && $materias->num_rows > 0): ?>
                            <div class="form-group">
                                <label for="materia_id">Matéria</label>
                                <select name="materia_id" id="materia_id" class="form-control" onchange="this.form.submit()">
                                    <option value="">Selecione uma matéria</option>
                                    <?php while ($materia = $materias->fetch_assoc()): ?>
                                        <option value="<?php echo $materia['id']; ?>"
                                                <?php echo (isset($_GET['materia_id']) && $_GET['materia_id'] == $materia['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($materia['nome']); ?>
                                            <?php echo $is_admin ? ' - Prof. ' . htmlspecialchars($materia['professor_nome']) : ''; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <?php if (isset($_GET['turma_id']) && isset($_GET['materia_id']) && $alunos_notas && $alunos_notas->num_rows > 0): ?>
                <div class="card mt-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h2>Lançamento de Notas</h2>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#lancamentoModal">
                            <i class="fas fa-plus"></i> Novo Lançamento
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Aluno</th>
                                        <th>Notas</th>
                                        <th>Média</th>
                                        <th>Status</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($aluno = $alunos_notas->fetch_assoc()): 
                                        $notas_array = [];
                                        $total_notas = 0;
                                        $soma_notas = 0;
                                        
                                        if ($aluno['notas_info']) {
                                            $notas_list = explode(',', $aluno['notas_info']);
                                            foreach ($notas_list as $nota_info) {
                                                list($bimestre, $tipo, $valor) = explode(':', $nota_info);
                                                $notas_array[$bimestre][$tipo] = $valor;
                                            }
                                        }
                                        
                                        // Calcular média
                                        for ($bimestre = 1; $bimestre <= 4; $bimestre++) {
                                            if (isset($notas_array[$bimestre])) {
                                                $av1 = $notas_array[$bimestre]['AV1'] ?? null;
                                                $av2 = $notas_array[$bimestre]['AV2'] ?? null;
                                                $av3 = $notas_array[$bimestre]['AV3'] ?? null;
                                                
                                                if ($av3 !== null) {
                                                    $nota_bimestre = ($av3 + max($av1 ?? 0, $av2 ?? 0)) / 2;
                                                } elseif ($av1 !== null && $av2 !== null) {
                                                    $nota_bimestre = ($av1 + $av2) / 2;
                                                } elseif ($av1 !== null || $av2 !== null) {
                                                    $nota_bimestre = $av1 ?? $av2;
                                                } else {
                                                    continue;
                                                }
                                                
                                                $soma_notas += $nota_bimestre;
                                                $total_notas++;
                                            }
                                        }
                                        
                                        $media = $total_notas > 0 ? $soma_notas / $total_notas : null;
                                        $status = $media !== null ? ($media >= 6 ? 'Aprovado' : 'Reprovado') : 'Em Andamento';
                                        $status_class = $media !== null ? ($media >= 6 ? 'text-success' : 'text-danger') : 'text-warning';
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($aluno['nome']); ?></td>
                                            <td>
                                                <?php for ($bimestre = 1; $bimestre <= 4; $bimestre++): ?>
                                                    <div class="bimestre-notas">
                                                        <strong><?php echo $bimestre; ?>º Bim:</strong>
                                                        <?php if (isset($notas_array[$bimestre])): ?>
                                                            <?php foreach ($notas_array[$bimestre] as $tipo => $valor): ?>
                                                                <span class="nota-item <?php echo $valor >= 6 ? 'text-success' : 'text-danger'; ?>">
                                                                    <?php echo $tipo . ': ' . number_format($valor, 1); ?>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endfor; ?>
                                            </td>
                                            <td class="<?php echo $media !== null ? ($media >= 6 ? 'text-success' : 'text-danger') : ''; ?>">
                                                <?php echo $media !== null ? number_format($media, 1) : '-'; ?>
                                            </td>
                                            <td class="<?php echo $status_class; ?>"><?php echo $status; ?></td>
                                            <td>
                                                <button type="button" class="btn btn-sm btn-warning" 
                                                        onclick="editarNotas(<?php echo $aluno['id']; ?>, '<?php echo htmlspecialchars($aluno['nome']); ?>')">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Modal de Lançamento de Notas -->
                <div class="modal fade" id="lancamentoModal" tabindex="-1" aria-labelledby="lancamentoModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="lancamentoModalLabel">Lançamento de Notas</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <form method="POST" id="formLancamentoNotas">
                                    <input type="hidden" name="turma_id" value="<?php echo $_GET['turma_id']; ?>">
                                    <input type="hidden" name="materia_id" value="<?php echo $_GET['materia_id']; ?>">
                                    
                                    <div class="row mb-3">
                                        <div class="col-md-4">
                                            <label for="bimestre" class="form-label">Bimestre</label>
                                            <select name="bimestre" id="bimestre" class="form-control" required>
                                                <option value="">Selecione o bimestre</option>
                                                <?php for ($i = 1; $i <= 4; $i++): ?>
                                                    <option value="<?php echo $i; ?>"><?php echo $i; ?>º Bimestre</option>
                                                <?php endfor; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="tipo_avaliacao" class="form-label">Tipo de Avaliação</label>
                                            <select name="tipo_avaliacao" id="tipo_avaliacao" class="form-control" required>
                                                <option value="">Selecione o tipo</option>
                                                <option value="AV1">AV1</option>
                                                <option value="AV2">AV2</option>
                                                <option value="AV3">AV3</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label for="data_avaliacao" class="form-label">Data da Avaliação</label>
                                            <input type="date" name="data_avaliacao" id="data_avaliacao" class="form-control" required>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Alunos</label>
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="checkbox" id="checkAll">
                                                                <label class="form-check-label" for="checkAll">Todos</label>
                                                            </div>
                                                        </th>
                                                        <th>Nome</th>
                                                        <th>Nota</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php 
                                                    $alunos_notas->data_seek(0);
                                                    while ($aluno = $alunos_notas->fetch_assoc()): 
                                                    ?>
                                                        <tr>
                                                            <td>
                                                                <div class="form-check">
                                                                    <input class="form-check-input aluno-check" type="checkbox" 
                                                                           name="alunos[]" value="<?php echo $aluno['id']; ?>"
                                                                           id="aluno<?php echo $aluno['id']; ?>">
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <label class="form-check-label" for="aluno<?php echo $aluno['id']; ?>">
                                                                    <?php echo htmlspecialchars($aluno['nome']); ?>
                                                                </label>
                                                            </td>
                                                            <td>
                                                                <input type="number" name="notas[<?php echo $aluno['id']; ?>]" 
                                                                       class="form-control nota-input" min="0" max="10" step="0.1"
                                                                       disabled required>
                                                            </td>
                                                        </tr>
                                                    <?php endwhile; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <input type="hidden" name="lancar_nota" value="1">
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="submit" form="formLancamentoNotas" class="btn btn-primary">Lançar Notas</button>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        // Checkbox "Selecionar Todos"
                        const checkAll = document.getElementById('checkAll');
                        const alunoChecks = document.querySelectorAll('.aluno-check');
                        const notaInputs = document.querySelectorAll('.nota-input');

                        checkAll.addEventListener('change', function() {
                            alunoChecks.forEach((check, index) => {
                                check.checked = this.checked;
                                notaInputs[index].disabled = !this.checked;
                                if (!this.checked) {
                                    notaInputs[index].value = '';
                                    const hiddenInput = document.querySelector(`input[name="nota_ids[${check.value}]"]`);
                                    if (hiddenInput) hiddenInput.value = '';
                                }
                            });
                        });

                        // Habilitar/desabilitar input de nota ao selecionar aluno
                        alunoChecks.forEach((check, index) => {
                            check.addEventListener('change', function() {
                                notaInputs[index].disabled = !this.checked;
                                if (!this.checked) {
                                    notaInputs[index].value = '';
                                    const hiddenInput = document.querySelector(`input[name="nota_ids[${check.value}]"]`);
                                    if (hiddenInput) hiddenInput.value = '';
                                }
                            });
                        });

                        // Validar formulário antes de enviar
                        document.getElementById('formLancamentoNotas').addEventListener('submit', function(e) {
                            const alunosSelecionados = document.querySelectorAll('.aluno-check:checked');
                            if (alunosSelecionados.length === 0) {
                                e.preventDefault();
                                alert('Selecione pelo menos um aluno para lançar nota.');
                                return;
                            }

                            let notasValidas = true;
                            alunosSelecionados.forEach(check => {
                                const nota = document.querySelector(`input[name="notas[${check.value}]"]`).value;
                                if (nota === '' || isNaN(nota) || nota < 0 || nota > 10) {
                                    notasValidas = false;
                                }
                            });

                            if (!notasValidas) {
                                e.preventDefault();
                                alert('Todas as notas devem estar entre 0 e 10.');
                            }
                        });

                        // Adicionar evento para atualizar a tabela após o envio do formulário
                        document.getElementById('formLancamentoNotas').addEventListener('submit', function(e) {
                            e.preventDefault();
                            
                            const formData = new FormData(this);
                            
                            fetch('notas.php', {
                                method: 'POST',
                                body: formData
                            })
                            .then(response => response.text())
                            .then(() => {
                                // Recarregar a página para atualizar os dados
                                window.location.reload();
                            })
                            .catch(error => {
                                console.error('Erro ao salvar notas:', error);
                                alert('Erro ao salvar as notas. Por favor, tente novamente.');
                            });
                        });
                    });

                    // Função para atualizar a tabela de notas
                    function atualizarTabelaNotas() {
                        const turmaId = document.querySelector('input[name="turma_id"]').value;
                        const materiaId = document.querySelector('input[name="materia_id"]').value;
                        
                        // Recarregar a página com os parâmetros atuais
                        window.location.href = `notas.php?turma_id=${turmaId}&materia_id=${materiaId}`;
                    }

                    function editarNotas(alunoId, alunoNome) {
                        // Limpar seleções anteriores
                        document.querySelectorAll('.aluno-check').forEach(check => {
                            check.checked = false;
                            const input = document.querySelector(`input[name="notas[${check.value}]"]`);
                            input.disabled = true;
                            input.value = '';
                            // Limpar campos hidden de IDs
                            const hiddenInput = document.querySelector(`input[name="nota_ids[${check.value}]"]`);
                            if (hiddenInput) hiddenInput.value = '';
                        });

                        // Buscar notas existentes
                        const bimestre = document.getElementById('bimestre').value;
                        const tipoAvaliacao = document.getElementById('tipo_avaliacao').value;
                        
                        if (!bimestre || !tipoAvaliacao) {
                            alert('Selecione o bimestre e o tipo de avaliação para editar as notas.');
                            return;
                        }

                        // Buscar notas existentes via AJAX
                        const turmaId = document.querySelector('input[name="turma_id"]').value;
                        const materiaId = document.querySelector('input[name="materia_id"]').value;

                        fetch(`get_notas.php?turma_id=${turmaId}&materia_id=${materiaId}&bimestre=${bimestre}&tipo_avaliacao=${tipoAvaliacao}`)
                            .then(response => {
                                if (!response.ok) {
                                    throw new Error('Erro na resposta do servidor');
                                }
                                return response.json();
                            })
                            .then(data => {
                                if (data.error) {
                                    throw new Error(data.error);
                                }

                                data.forEach(nota => {
                                    const checkbox = document.querySelector(`input[name="alunos[]"][value="${nota.aluno_id}"]`);
                                    const input = document.querySelector(`input[name="notas[${nota.aluno_id}]"]`);
                                    
                                    if (checkbox && input) {
                                        checkbox.checked = true;
                                        input.disabled = false;
                                        input.value = nota.valor;
                                        
                                        // Adicionar campo hidden para o ID da nota
                                        let hiddenInput = document.querySelector(`input[name="nota_ids[${nota.aluno_id}]"]`);
                                        if (!hiddenInput) {
                                            hiddenInput = document.createElement('input');
                                            hiddenInput.type = 'hidden';
                                            hiddenInput.name = `nota_ids[${nota.aluno_id}]`;
                                            checkbox.parentNode.appendChild(hiddenInput);
                                        }
                                        hiddenInput.value = nota.id;
                                    }
                                });

                                if (data.length > 0 && data[0].data_avaliacao) {
                                    document.getElementById('data_avaliacao').value = data[0].data_avaliacao.split('T')[0];
                                }

                                // Abrir o modal
                                const modal = new bootstrap.Modal(document.getElementById('lancamentoModal'));
                                modal.show();

                                // Atualizar título do modal
                                document.getElementById('lancamentoModalLabel').textContent = `Editar Notas - ${alunoNome}`;
                            })
                            .catch(error => {
                                console.error('Erro ao carregar notas:', error);
                                alert('Erro ao carregar as notas: ' + error.message);
                            });
                    }

                    // Adicionar evento para fechar o modal e atualizar a tabela
                    document.getElementById('lancamentoModal').addEventListener('hidden.bs.modal', function () {
                        atualizarTabelaNotas();
                    });
                </script>

                <style>
                    .bimestre-notas {
                        margin-bottom: 5px;
                    }
                    .nota-item {
                        margin-right: 10px;
                        padding: 2px 5px;
                        border-radius: 3px;
                        background-color: #f8f9fa;
                    }
                    .nota-item:last-child {
                        margin-right: 0;
                    }
                </style>
            <?php elseif (isset($_GET['turma_id']) && isset($_GET['materia_id'])): ?>
                <div class="alert alert-info mt-4">
                    Nenhum aluno encontrado para esta turma.
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> 