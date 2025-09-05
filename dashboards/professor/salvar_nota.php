<?php
session_start();

// Verificar se o usuário está logado e é um professor
if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] != 'professor') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Acesso não autorizado']);
    exit();
}

// Verificar se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Método não permitido']);
    exit();
}

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erro de conexão com o banco de dados']);
    exit();
}

// Receber e validar dados
$aluno_id = $_POST['aluno_id'] ?? 0;
$turma_id = $_POST['turma_id'] ?? 0;
$materia_id = $_POST['materia_id'] ?? 0;
$bimestre = $_POST['bimestre'] ?? 0;
$tipo_avaliacao = $_POST['tipo_avaliacao'] ?? '';
$nota = $_POST['nota'] ?? 0;

// Validações básicas
if (!$aluno_id || !$turma_id || !$materia_id || !$bimestre || !$tipo_avaliacao || !is_numeric($nota)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
    exit();
}

// Validar se o professor tem permissão para esta turma/matéria
$query = "SELECT COUNT(*) as count 
          FROM turma_materia tm
          JOIN professores p ON tm.professor_id = p.id
          JOIN usuarios u ON p.usuario_id = u.id
          WHERE tm.turma_id = ? AND tm.materia_id = ? AND u.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("iii", $turma_id, $materia_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row['count'] == 0) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Você não tem permissão para esta turma/matéria']);
    exit();
}

// Verificar se já existe uma nota para este aluno/matéria/bimestre/tipo
$check_query = "SELECT id FROM notas 
                WHERE aluno_id = ? AND turma_id = ? AND materia_id = ? 
                AND bimestre = ? AND tipo_avaliacao = ?";
$check_stmt = $conn->prepare($check_query);
$check_stmt->bind_param("iiiis", $aluno_id, $turma_id, $materia_id, $bimestre, $tipo_avaliacao);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

try {
    if ($check_result->num_rows > 0) {
        // Atualizar nota existente
        $nota_id = $check_result->fetch_assoc()['id'];
        $update_query = "UPDATE notas 
                        SET valor = ?, data_avaliacao = CURRENT_DATE 
                        WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("di", $nota, $nota_id);
        $update_stmt->execute();
    } else {
        // Inserir nova nota
        $insert_query = "INSERT INTO notas 
                        (aluno_id, turma_id, materia_id, valor, bimestre, tipo_avaliacao, data_avaliacao) 
                        VALUES (?, ?, ?, ?, ?, ?, CURRENT_DATE)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param("iiidis", $aluno_id, $turma_id, $materia_id, $nota, $bimestre, $tipo_avaliacao);
        $insert_stmt->execute();
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Nota salva com sucesso']);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erro ao salvar a nota: ' . $e->getMessage()]);
}

$conn->close();
?> 