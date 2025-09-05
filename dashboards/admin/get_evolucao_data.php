<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] !== 'admin') {
    header('HTTP/1.1 403 Forbidden');
    exit('Acesso negado');
}

require_once '../../includes/db_connection.php';

// Buscar evolução das notas nos últimos 6 meses
$query = "SELECT 
            DATE_FORMAT(n.data_avaliacao, '%m/%Y') as mes,
            m.nome as materia,
            ROUND(AVG(n.valor), 2) as media
          FROM notas n
          JOIN materias m ON n.materia_id = m.id
          WHERE n.data_avaliacao >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
          GROUP BY DATE_FORMAT(n.data_avaliacao, '%Y-%m'), m.id, m.nome
          ORDER BY n.data_avaliacao, m.nome";

$result = $conn->query($query);

$data = [];
$labels = [];
$datasets = [];
$materias = [];

while ($row = $result->fetch_assoc()) {
    if (!in_array($row['mes'], $labels)) {
        $labels[] = $row['mes'];
    }
    if (!in_array($row['materia'], $materias)) {
        $materias[] = $row['materia'];
    }
    $data[$row['materia']][$row['mes']] = $row['media'];
}

foreach ($materias as $materia) {
    $dataset = [
        'label' => $materia,
        'data' => []
    ];
    
    foreach ($labels as $mes) {
        $dataset['data'][] = $data[$materia][$mes] ?? null;
    }
    
    $datasets[] = $dataset;
}

header('Content-Type: application/json');
echo json_encode([
    'labels' => $labels,
    'datasets' => $datasets
]); 