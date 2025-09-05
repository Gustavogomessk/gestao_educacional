<?php
include '../../includes/header.php';

$aluno_id = $_SESSION['user_id'];

$query = "
    SELECT 
        m.nome as materia,
        AVG(n.valor) as media
    FROM materias m
    JOIN turma_materia tm ON m.id = tm.materia_id
    JOIN turma_aluno ta ON tm.turma_id = ta.turma_id
    LEFT JOIN notas n ON m.id = n.materia_id AND n.aluno_id = ta.aluno_id
    WHERE ta.aluno_id = $aluno_id
    GROUP BY m.id, m.nome
    ORDER BY m.nome
";

$result = $conn->query($query);

$labels = [];
$data = [];

while ($row = $result->fetch_assoc()) {
    $labels[] = $row['materia'];
    $data[] = round($row['media'], 1);
}

echo json_encode([
    'labels' => $labels,
    'data' => $data
]);
?> 