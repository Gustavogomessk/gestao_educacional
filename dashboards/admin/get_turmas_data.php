<?php
require_once '../../includes/header.php';

// Buscar dados das turmas
$query = "SELECT t.nome as nome_turma, COALESCE(AVG(n.valor), 0) as media
          FROM turmas t
          LEFT JOIN turma_aluno ta ON t.id = ta.turma_id
          LEFT JOIN notas n ON ta.aluno_id = n.aluno_id AND ta.turma_id = n.turma_id
          GROUP BY t.id, t.nome
          ORDER BY t.nome";

$result = $conn->query($query);

$data = [
    'labels' => [],
    'data' => []
];

while ($row = $result->fetch_assoc()) {
    $data['labels'][] = $row['nome_turma'];
    $data['data'][] = round($row['media'], 2);
}

header('Content-Type: application/json');
echo json_encode($data);

$conn->close();
?> 