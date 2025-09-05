<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] !== 'admin') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Acesso não autorizado']);
    exit();
}

include '../../includes/db_connection.php';
require_once '../../includes/header.php';

header('Content-Type: application/json');

try {
    $query = "
        SELECT 
            t.nome,
            COUNT(DISTINCT ta.aluno_id) as total_alunos,
            COUNT(DISTINCT CASE WHEN ta.status = 'ativo' THEN ta.aluno_id END) as alunos_ativos
        FROM turmas t
        LEFT JOIN turma_aluno ta ON t.id = ta.turma_id
        GROUP BY t.id, t.nome
        ORDER BY t.nome
    ";

    $result = $conn->query($query);

    if (!$result) {
        throw new Exception("Erro ao buscar dados: " . $conn->error);
    }

    $data = [
        'labels' => [],
        'data' => [],
        'data_ativos' => []
    ];

    while ($row = $result->fetch_assoc()) {
        $data['labels'][] = $row['nome'];
        $data['data'][] = (int)$row['total_alunos'];
        $data['data_ativos'][] = (int)$row['alunos_ativos'];
    }

    echo json_encode($data);

} catch (Exception $e) {
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}

$conn->close();
?> 