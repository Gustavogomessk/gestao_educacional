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

// Verificar se foi fornecido um ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: avaliacoes.php");
    exit();
}

$avaliacao_id = $_GET['id'];

// Verificar se o professor tem permissão para editar esta avaliação
$query = "SELECT a.*, t.nome as turma_nome, m.nome as materia_nome
          FROM avaliacoes a
          JOIN turmas t ON a.turma_id = t.id
          JOIN materias m ON a.materia_id = m.id
          JOIN turma_materia tm ON (tm.turma_id = t.id AND tm.materia_id = m.id)
          WHERE a.id = ? AND tm.professor_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $avaliacao_id, $professor['id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: avaliacoes.php");
    exit();
}

$avaliacao = $result->fetch_assoc();

// Processar formulário de edição
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tipo = $_POST['tipo'];
    $descricao = $_POST['descricao'];
    $data = $_POST['data'];
    $valor_max = $_POST['valor_max'];
    
    $query = "UPDATE avaliacoes 
              SET tipo = ?, descricao = ?, data = ?, valor_max = ? 
              WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssdi", $tipo, $descricao, $data, $valor_max, $avaliacao_id);
    
    if ($stmt->execute()) {
        header("Location: avaliacoes.php?success=1");
        exit();
    } else {
        $error_message = "Erro ao atualizar avaliação: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Avaliação - Professor</title>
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
                <h2>Editar Avaliação</h2>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger"><?php echo $error_message; ?></div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Turma</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($avaliacao['turma_nome']); ?>" readonly>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Matéria</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($avaliacao['materia_nome']); ?>" readonly>
                            </div>

                            <div class="col-md-4">
                                <label for="tipo" class="form-label">Tipo de Avaliação</label>
                                <select class="form-select" id="tipo" name="tipo" required>
                                    <option value="Prova" <?php echo $avaliacao['tipo'] == 'Prova' ? 'selected' : ''; ?>>Prova</option>
                                    <option value="Trabalho" <?php echo $avaliacao['tipo'] == 'Trabalho' ? 'selected' : ''; ?>>Trabalho</option>
                                    <option value="Atividade" <?php echo $avaliacao['tipo'] == 'Atividade' ? 'selected' : ''; ?>>Atividade</option>
                                    <option value="Participação" <?php echo $avaliacao['tipo'] == 'Participação' ? 'selected' : ''; ?>>Participação</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="data" class="form-label">Data</label>
                                <input type="date" class="form-control" id="data" name="data" 
                                       value="<?php echo $avaliacao['data']; ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label for="valor_max" class="form-label">Valor Máximo</label>
                                <input type="number" class="form-control" id="valor_max" name="valor_max" 
                                       min="0" max="10" step="0.1" value="<?php echo $avaliacao['valor_max']; ?>" required>
                            </div>

                            <div class="col-12">
                                <label for="descricao" class="form-label">Descrição</label>
                                <textarea class="form-control" id="descricao" name="descricao" rows="3" required><?php echo htmlspecialchars($avaliacao['descricao']); ?></textarea>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">Salvar Alterações</button>
                                <a href="avaliacoes.php" class="btn btn-secondary">Cancelar</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 