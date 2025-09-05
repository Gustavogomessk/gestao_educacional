<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 401 Unauthorized');
    exit('Não autorizado');
}

require_once '../../includes/db_connection.php';

// Verificar se é admin ou professor
$is_admin = $_SESSION['tipo'] === 'admin';
$professor_id = null;

if (!$is_admin) {
    if ($_SESSION['tipo'] !== 'professor') {
        header('HTTP/1.1 401 Unauthorized');
        exit('Não autorizado');
    }
    // Buscar ID do professor
    $stmt = $conn->prepare("SELECT id FROM professores WHERE usuario_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $professor = $result->fetch_assoc();
    $professor_id = $professor['id'];
}

// Verificar parâmetros necessários
if (!isset($_GET['turma_id']) || !isset($_GET['materia_id']) || !isset($_GET['bimestre']) || !isset($_GET['tipo_avaliacao'])) {
    header('HTTP/1.1 400 Bad Request');
    exit('Parâmetros inválidos');
}

$turma_id = $_GET['turma_id'];
$materia_id = $_GET['materia_id'];
$bimestre = $_GET['bimestre'];
$tipo_avaliacao = $_GET['tipo_avaliacao'];

// Verificar permissão do professor
if (!$is_admin) {
    $stmt = $conn->prepare("SELECT 1 FROM turma_materia WHERE turma_id = ? AND materia_id = ? AND professor_id = ?");
    $stmt->bind_param("iii", $turma_id, $materia_id, $professor_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        header('HTTP/1.1 403 Forbidden');
        exit('Sem permissão para esta matéria');
    }
}

try {
    // Buscar notas
    $stmt = $conn->prepare("SELECT n.id, n.aluno_id, n.valor, n.data_avaliacao 
                           FROM notas n
                           WHERE n.turma_id = ? 
                           AND n.materia_id = ? 
                           AND n.bimestre = ? 
                           AND n.tipo_avaliacao = ?");
    $stmt->bind_param("iiis", $turma_id, $materia_id, $bimestre, $tipo_avaliacao);
    $stmt->execute();
    $result = $stmt->get_result();

    $notas = [];
    while ($nota = $result->fetch_assoc()) {
        $notas[] = [
            'id' => $nota['id'],
            'aluno_id' => $nota['aluno_id'],
            'valor' => $nota['valor'],
            'data_avaliacao' => $nota['data_avaliacao']
        ];
    }

    header('Content-Type: application/json');
    echo json_encode($notas);
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode(['error' => $e->getMessage()]);
} 