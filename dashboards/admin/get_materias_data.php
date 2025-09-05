<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit('Acesso negado');
}

require_once '../../includes/db_connection.php';

// Buscar média geral por matéria
$query = "SELECT m.nome as materia,
          COALESCE(AVG(n.valor), 0) as media
          FROM materias m
          LEFT JOIN notas n ON n.materia_id = m.id
          GROUP BY m.id, m.nome
          ORDER BY m.nome";

$result = $conn->query($query);

$labels = [];
$data = [];

while ($row = $result->fetch_assoc()) {
    $labels[] = $row['materia'];
    $data[] = round($row['media'], 2);
}

header('Content-Type: application/json');
echo json_encode([
    'labels' => $labels,
    'data' => $data
]); 