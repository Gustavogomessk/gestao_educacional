<?php
session_start();

// Verificar se o usuário está logado e é um professor
if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] != 'professor') {
    header("Location: ../../index.php");
    exit();
}

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Buscar informações do professor
$professor_id = $_SESSION['user_id'];
$query = "SELECT p.* FROM professores p 
          JOIN usuarios u ON p.usuario_id = u.id 
          WHERE u.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$result = $stmt->get_result();
$professor = $result->fetch_assoc();

// Processar o formulário de notas
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $aluno_id = $_POST['aluno_id'];
    $turma_id = $_POST['turma_id'];
    $materia_id = $_POST['materia_id'];
    $nota = $_POST['nota'];
    $bimestre = $_POST['bimestre'];
    $tipo_avaliacao = $_POST['tipo_avaliacao'];
    
    // Verificar se já existe uma nota para este aluno/matéria/bimestre
    $check_query = "SELECT id FROM notas 
                   WHERE aluno_id = ? AND turma_id = ? AND materia_id = ? 
                   AND bimestre = ? AND tipo_avaliacao = ?";
    $check_stmt = $conn->prepare($check_query);
    $check_stmt->bind_param("iiiis", $aluno_id, $turma_id, $materia_id, $bimestre, $tipo_avaliacao);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Atualizar nota existente
        $update_query = "UPDATE notas SET valor = ?, data_avaliacao = CURRENT_DATE 
                        WHERE aluno_id = ? AND turma_id = ? AND materia_id = ? 
                        AND bimestre = ? AND tipo_avaliacao = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("diiiss", $nota, $aluno_id, $turma_id, $materia_id, $bimestre, $tipo_avaliacao);
        $update_stmt->execute();
    } else {
        // Inserir nova nota
        $insert_query = "INSERT INTO notas (aluno_id, turma_id, materia_id, valor, bimestre, tipo_avaliacao, data_avaliacao) 
                        VALUES (?, ?, ?, ?, ?, ?, CURRENT_DATE)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param("iiidis", $aluno_id, $turma_id, $materia_id, $nota, $bimestre, $tipo_avaliacao);
        $insert_stmt->execute();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Notas - Professor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">Sistema Educacional</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="notas.php">Gerenciar Notas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="avaliacoes.php">Avaliações</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="../../logout.php">Sair</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-12">
                <h2>Gerenciar Notas</h2>
                
                <!-- Seleção de Turma e Matéria -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form id="selectTurmaForm" class="row g-3">
                            <div class="col-md-5">
                                <label for="turma" class="form-label">Turma</label>
                                <select class="form-select" id="turma" name="turma" required>
                                    <option value="">Selecione uma turma</option>
                                    <?php
                                    $query = "SELECT DISTINCT t.id, t.nome
                                             FROM turma_materia tm
                                             JOIN turmas t ON tm.turma_id = t.id
                                             WHERE tm.professor_id = ?
                                             ORDER BY t.nome";
                                    $stmt = $conn->prepare($query);
                                    $stmt->bind_param("i", $professor['id']);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    
                                    while ($row = $result->fetch_assoc()) {
                                        echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['nome']) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label for="materia" class="form-label">Matéria</label>
                                <select class="form-select" id="materia" name="materia" required>
                                    <option value="">Selecione uma matéria</option>
                                    <?php
                                    $query = "SELECT DISTINCT m.id, m.nome
                                             FROM turma_materia tm
                                             JOIN materias m ON tm.materia_id = m.id
                                             WHERE tm.professor_id = ?
                                             ORDER BY m.nome";
                                    $stmt = $conn->prepare($query);
                                    $stmt->bind_param("i", $professor['id']);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    
                                    while ($row = $result->fetch_assoc()) {
                                        echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['nome']) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <button type="submit" class="btn btn-primary w-100">Buscar</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Lista de Alunos e Notas -->
                <div id="alunosContainer" style="display: none;">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Notas dos Alunos</h5>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Aluno</th>
                                            <th>1º Bimestre</th>
                                            <th>2º Bimestre</th>
                                            <th>3º Bimestre</th>
                                            <th>4º Bimestre</th>
                                            <th>Média</th>
                                            <th>Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody id="alunosTableBody">
                                        <!-- Preenchido via JavaScript -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Lançamento de Notas -->
    <div class="modal fade" id="notaModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Lançar Nota</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="notaForm">
                        <input type="hidden" id="aluno_id" name="aluno_id">
                        <input type="hidden" id="turma_id" name="turma_id">
                        <input type="hidden" id="materia_id" name="materia_id">
                        
                        <div class="mb-3">
                            <label for="bimestre" class="form-label">Bimestre</label>
                            <select class="form-select" id="bimestre" name="bimestre" required>
                                <option value="1">1º Bimestre</option>
                                <option value="2">2º Bimestre</option>
                                <option value="3">3º Bimestre</option>
                                <option value="4">4º Bimestre</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="tipo_avaliacao" class="form-label">Tipo de Avaliação</label>
                            <select class="form-select" id="tipo_avaliacao" name="tipo_avaliacao" required>
                                <option value="Prova">Prova</option>
                                <option value="Trabalho">Trabalho</option>
                                <option value="Atividade">Atividade</option>
                                <option value="Participação">Participação</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nota" class="form-label">Nota</label>
                            <input type="number" class="form-control" id="nota" name="nota" 
                                   min="0" max="10" step="0.1" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="salvarNota()">Salvar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const notaModal = new bootstrap.Modal(document.getElementById('notaModal'));
        
        document.getElementById('selectTurmaForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const turmaId = document.getElementById('turma').value;
            const materiaId = document.getElementById('materia').value;
            carregarAlunos(turmaId, materiaId);
        });

        function carregarAlunos(turmaId, materiaId) {
            fetch(`get_alunos_notas.php?turma_id=${turmaId}&materia_id=${materiaId}`)
                .then(response => response.json())
                .then(data => {
                    const tbody = document.getElementById('alunosTableBody');
                    tbody.innerHTML = '';
                    
                    data.forEach(aluno => {
                        const tr = document.createElement('tr');
                        tr.innerHTML = `
                            <td>${aluno.nome}</td>
                            <td>${aluno.notas[1] || '-'}</td>
                            <td>${aluno.notas[2] || '-'}</td>
                            <td>${aluno.notas[3] || '-'}</td>
                            <td>${aluno.notas[4] || '-'}</td>
                            <td>${aluno.media.toFixed(1)}</td>
                            <td>
                                <button class="btn btn-sm btn-primary" onclick="abrirModalNota(${aluno.id})">
                                    <i class="fas fa-edit"></i> Nota
                                </button>
                            </td>
                        `;
                        tbody.appendChild(tr);
                    });
                    
                    document.getElementById('alunosContainer').style.display = 'block';
                });
        }

        function abrirModalNota(alunoId) {
            document.getElementById('aluno_id').value = alunoId;
            document.getElementById('turma_id').value = document.getElementById('turma').value;
            document.getElementById('materia_id').value = document.getElementById('materia').value;
            notaModal.show();
        }

        function salvarNota() {
            const formData = new FormData(document.getElementById('notaForm'));
            
            fetch('salvar_nota.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    notaModal.hide();
                    carregarAlunos(
                        document.getElementById('turma').value,
                        document.getElementById('materia').value
                    );
                } else {
                    alert('Erro ao salvar a nota: ' + data.message);
                }
            });
        }
    </script>
</body>
</html> 