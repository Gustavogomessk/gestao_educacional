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

// Processar formulário de nova avaliação
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $turma_id = $_POST['turma_id'];
    $materia_id = $_POST['materia_id'];
    $tipo = $_POST['tipo'];
    $descricao = $_POST['descricao'];
    $data = $_POST['data'];
    $valor_max = $_POST['valor_max'];
    
    $query = "INSERT INTO avaliacoes (turma_id, materia_id, tipo, descricao, data, valor_max) 
              VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iisssd", $turma_id, $materia_id, $tipo, $descricao, $data, $valor_max);
    
    if ($stmt->execute()) {
        $success_message = "Avaliação cadastrada com sucesso!";
    } else {
        $error_message = "Erro ao cadastrar avaliação: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avaliações - Professor</title>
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
                        <a class="nav-link" href="notas.php">Gerenciar Notas</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="avaliacoes.php">Avaliações</a>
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
                <h2>Gerenciar Avaliações</h2>

                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success"><?php echo $success_message; ?></div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                <?php endif; ?>

                <!-- Formulário de Nova Avaliação -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5>Nova Avaliação</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-4">
                                <label for="turma_id" class="form-label">Turma</label>
                                <select class="form-select" id="turma_id" name="turma_id" required>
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

                            <div class="col-md-4">
                                <label for="materia_id" class="form-label">Matéria</label>
                                <select class="form-select" id="materia_id" name="materia_id" required>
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

                            <div class="col-md-4">
                                <label for="tipo" class="form-label">Tipo de Avaliação</label>
                                <select class="form-select" id="tipo" name="tipo" required>
                                    <option value="Prova">Prova</option>
                                    <option value="Trabalho">Trabalho</option>
                                    <option value="Atividade">Atividade</option>
                                    <option value="Participação">Participação</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="descricao" class="form-label">Descrição</label>
                                <textarea class="form-control" id="descricao" name="descricao" rows="3" required></textarea>
                            </div>

                            <div class="col-md-3">
                                <label for="data" class="form-label">Data</label>
                                <input type="date" class="form-control" id="data" name="data" required>
                            </div>

                            <div class="col-md-3">
                                <label for="valor_max" class="form-label">Valor Máximo</label>
                                <input type="number" class="form-control" id="valor_max" name="valor_max" 
                                       min="0" max="10" step="0.1" value="10" required>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">Cadastrar Avaliação</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Lista de Avaliações -->
                <div class="card">
                    <div class="card-header">
                        <h5>Avaliações Cadastradas</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Turma</th>
                                        <th>Matéria</th>
                                        <th>Tipo</th>
                                        <th>Descrição</th>
                                        <th>Valor</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $query = "SELECT a.*, t.nome as turma_nome, m.nome as materia_nome
                                             FROM avaliacoes a
                                             JOIN turmas t ON a.turma_id = t.id
                                             JOIN materias m ON a.materia_id = m.id
                                             JOIN turma_materia tm ON (tm.turma_id = t.id AND tm.materia_id = m.id)
                                             WHERE tm.professor_id = ?
                                             ORDER BY a.data DESC";
                                    $stmt = $conn->prepare($query);
                                    $stmt->bind_param("i", $professor['id']);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    
                                    while ($row = $result->fetch_assoc()) {
                                        echo "<tr>";
                                        echo "<td>" . date('d/m/Y', strtotime($row['data'])) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['turma_nome']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['materia_nome']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['tipo']) . "</td>";
                                        echo "<td>" . htmlspecialchars($row['descricao']) . "</td>";
                                        echo "<td>" . number_format($row['valor_max'], 1) . "</td>";
                                        echo "<td>
                                                <a href='editar_avaliacao.php?id=" . $row['id'] . "' class='btn btn-sm btn-primary'>
                                                    <i class='fas fa-edit'></i>
                                                </a>
                                                <a href='excluir_avaliacao.php?id=" . $row['id'] . "' class='btn btn-sm btn-danger' 
                                                   onclick='return confirm(\"Tem certeza que deseja excluir esta avaliação?\")'>
                                                    <i class='fas fa-trash'></i>
                                                </a>
                                              </td>";
                                        echo "</tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 