<?php
session_start();

// Verificar se o usuário está logado e é um aluno
if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] != 'aluno') {
    header("Location: ../../index.php");
    exit();
}

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Buscar informações do aluno
$aluno_id = $_SESSION['user_id'];
$query = "SELECT a.* FROM alunos a
          JOIN usuarios u ON a.usuario_id = u.id
          WHERE u.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $aluno_id);
$stmt->execute();
$result = $stmt->get_result();
$aluno = $result->fetch_assoc();

// Buscar turma atual do aluno
$query = "SELECT t.* 
          FROM turmas t
          JOIN turma_aluno ta ON t.id = ta.turma_id
          WHERE ta.aluno_id = ? AND ta.status = 'ativo'
          LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $aluno['id']);
$stmt->execute();
$result = $stmt->get_result();
$turma = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Avaliações - Aluno</title>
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
                        <a class="nav-link" href="notas.php">Minhas Notas</a>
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
                <h2>Avaliações</h2>
                <p class="text-muted">Turma: <?php echo htmlspecialchars($turma['nome']); ?></p>
            </div>
        </div>

        <div class="row mt-4">
            <!-- Próximas Avaliações -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Próximas Avaliações</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Matéria</th>
                                        <th>Professor</th>
                                        <th>Tipo</th>
                                        <th>Descrição</th>
                                        <th>Valor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $query = "SELECT a.*, m.nome as materia_nome, p.nome as professor_nome
                                             FROM avaliacoes a
                                             JOIN materias m ON a.materia_id = m.id
                                             JOIN turma_materia tm ON (tm.turma_id = a.turma_id AND tm.materia_id = a.materia_id)
                                             JOIN professores p ON tm.professor_id = p.id
                                             WHERE a.turma_id = ? AND a.data >= CURRENT_DATE
                                             ORDER BY a.data ASC";
                                    $stmt = $conn->prepare($query);
                                    $stmt->bind_param("i", $turma['id']);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    
                                    if ($result->num_rows > 0) {
                                        while ($avaliacao = $result->fetch_assoc()) {
                                            echo "<tr>";
                                            echo "<td>" . date('d/m/Y', strtotime($avaliacao['data'])) . "</td>";
                                            echo "<td>" . htmlspecialchars($avaliacao['materia_nome']) . "</td>";
                                            echo "<td>" . htmlspecialchars($avaliacao['professor_nome']) . "</td>";
                                            echo "<td>" . htmlspecialchars($avaliacao['tipo']) . "</td>";
                                            echo "<td>" . htmlspecialchars($avaliacao['descricao']) . "</td>";
                                            echo "<td>" . number_format($avaliacao['valor_max'], 1) . "</td>";
                                            echo "</tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='6' class='text-center'>Não há avaliações agendadas.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <!-- Avaliações Passadas -->
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Avaliações Passadas</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Matéria</th>
                                        <th>Professor</th>
                                        <th>Tipo</th>
                                        <th>Descrição</th>
                                        <th>Valor</th>
                                        <th>Nota</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $query = "SELECT a.*, m.nome as materia_nome, p.nome as professor_nome,
                                                    n.valor as nota_obtida
                                             FROM avaliacoes a
                                             JOIN materias m ON a.materia_id = m.id
                                             JOIN turma_materia tm ON (tm.turma_id = a.turma_id AND tm.materia_id = a.materia_id)
                                             JOIN professores p ON tm.professor_id = p.id
                                             LEFT JOIN notas n ON (n.aluno_id = ? AND n.materia_id = a.materia_id 
                                                                  AND n.turma_id = a.turma_id AND n.tipo_avaliacao = a.tipo
                                                                  AND DATE(n.data_avaliacao) = a.data)
                                             WHERE a.turma_id = ? AND a.data < CURRENT_DATE
                                             ORDER BY a.data DESC";
                                    $stmt = $conn->prepare($query);
                                    $stmt->bind_param("ii", $aluno['id'], $turma['id']);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    
                                    if ($result->num_rows > 0) {
                                        while ($avaliacao = $result->fetch_assoc()) {
                                            echo "<tr>";
                                            echo "<td>" . date('d/m/Y', strtotime($avaliacao['data'])) . "</td>";
                                            echo "<td>" . htmlspecialchars($avaliacao['materia_nome']) . "</td>";
                                            echo "<td>" . htmlspecialchars($avaliacao['professor_nome']) . "</td>";
                                            echo "<td>" . htmlspecialchars($avaliacao['tipo']) . "</td>";
                                            echo "<td>" . htmlspecialchars($avaliacao['descricao']) . "</td>";
                                            echo "<td>" . number_format($avaliacao['valor_max'], 1) . "</td>";
                                            echo "<td>" . ($avaliacao['nota_obtida'] !== null ? 
                                                         number_format($avaliacao['nota_obtida'], 1) : 
                                                         '<span class="text-muted">Pendente</span>') . "</td>";
                                            echo "</tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='7' class='text-center'>Não há avaliações passadas.</td></tr>";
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