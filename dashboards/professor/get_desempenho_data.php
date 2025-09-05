<?php
include '../../includes/header.php';

$professor_id = $_SESSION['user_id'];

$query = "
    SELECT 
        t.nome as turma,
        AVG(n.valor) as media
    FROM turmas t
    LEFT JOIN notas n ON t.id = n.turma_id
    WHERE t.professor_id = $professor_id
    GROUP BY t.id, t.nome
    ORDER BY t.nome
";

$result = $conn->query($query);

$labels = [];
$data = [];

while ($row = $result->fetch_assoc()) {
    $labels[] = $row['turma'];
    $data[] = round($row['media'], 1);
}

echo json_encode([
    'labels' => $labels,
    'data' => $data
]);
?> 