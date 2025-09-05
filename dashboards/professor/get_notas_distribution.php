<?php
include '../../includes/header.php';

$professor_id = $_SESSION['user_id'];

$query = "
    SELECT 
        CASE
            WHEN valor >= 0 AND valor < 2 THEN '0-2'
            WHEN valor >= 2 AND valor < 4 THEN '2-4'
            WHEN valor >= 4 AND valor < 6 THEN '4-6'
            WHEN valor >= 6 AND valor < 8 THEN '6-8'
            WHEN valor >= 8 AND valor <= 10 THEN '8-10'
        END as faixa,
        COUNT(*) as total
    FROM notas n
    JOIN turmas t ON n.turma_id = t.id
    WHERE t.professor_id = $professor_id
    GROUP BY faixa
    ORDER BY faixa
";

$result = $conn->query($query);

$distribution = array_fill(0, 5, 0); // Initialize with zeros for all ranges

while ($row = $result->fetch_assoc()) {
    switch($row['faixa']) {
        case '0-2': $distribution[0] = (int)$row['total']; break;
        case '2-4': $distribution[1] = (int)$row['total']; break;
        case '4-6': $distribution[2] = (int)$row['total']; break;
        case '6-8': $distribution[3] = (int)$row['total']; break;
        case '8-10': $distribution[4] = (int)$row['total']; break;
    }
}

echo json_encode([
    'distribution' => $distribution
]);
?> 