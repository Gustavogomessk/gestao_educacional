<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar se o usuário está logado e é um aluno
if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] != 'aluno') {
    header("Location: ../../index.php");
    exit();
}

require_once '../../includes/header.php';

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Buscar informações do aluno
$aluno_id = $_SESSION['user_id'];
$query = "SELECT a.*, u.email 
          FROM alunos a
          JOIN usuarios u ON a.usuario_id = u.id
          WHERE u.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $aluno_id);
$stmt->execute();
$result = $stmt->get_result();
$aluno = $result->fetch_assoc();

// Buscar turma atual do aluno
$query = "SELECT t.*, ta.status, ta.aluno_id
          FROM turmas t
          INNER JOIN turma_aluno ta ON t.id = ta.turma_id
          WHERE ta.aluno_id = (SELECT id FROM alunos WHERE usuario_id = ?) 
          AND ta.status = 'ativo'
          ORDER BY t.ano_letivo DESC LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $aluno_id);
$stmt->execute();
$turma_atual = $stmt->get_result()->fetch_assoc();

// Buscar matérias da turma atual
$materias = null;
$notas_bimestrais = [];
if ($turma_atual) {
    $query = "SELECT 
                m.id,
                m.nome as materia_nome,
                p.nome as professor_nome,
                GROUP_CONCAT(
                    DISTINCT CONCAT(
                        n.bimestre, ':', 
                        n.tipo_avaliacao, ':', 
                        n.valor, ':', 
                        COALESCE(n.data_avaliacao, '')
                    ) ORDER BY n.bimestre, n.tipo_avaliacao
                ) as notas_info
              FROM materias m
              INNER JOIN turma_materia tm ON m.id = tm.materia_id
              INNER JOIN professores p ON tm.professor_id = p.id
              LEFT JOIN notas n ON m.id = n.materia_id 
                AND n.aluno_id = ? 
                AND n.turma_id = ?
              WHERE tm.turma_id = ?
              GROUP BY m.id, m.nome, p.nome
              ORDER BY m.nome";
              
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iii", $turma_atual['aluno_id'], $turma_atual['id'], $turma_atual['id']);
    $stmt->execute();
    $materias = $stmt->get_result();

    // Processar as notas
    while ($materia = $materias->fetch_assoc()) {
        $notas_por_bimestre = [
            1 => ['AV1' => null, 'AV2' => null, 'AV3' => null, 'media' => null],
            2 => ['AV1' => null, 'AV2' => null, 'AV3' => null, 'media' => null],
            3 => ['AV1' => null, 'AV2' => null, 'AV3' => null, 'media' => null],
            4 => ['AV1' => null, 'AV2' => null, 'AV3' => null, 'media' => null]
        ];

        if ($materia['notas_info']) {
            $notas_list = explode(',', $materia['notas_info']);
            foreach ($notas_list as $nota_info) {
                list($bimestre, $tipo, $valor, $data) = explode(':', $nota_info);
                $notas_por_bimestre[$bimestre][$tipo] = floatval($valor);
            }

            // Calcular média por bimestre
            $total_bimestres = 0;
            $soma_medias = 0;

            foreach ($notas_por_bimestre as $bimestre => $notas) {
                if ($notas['AV3'] !== null) {
                    // Se tem AV3, usa a maior nota entre AV1 e AV2
                    $maior_nota = max($notas['AV1'] ?? 0, $notas['AV2'] ?? 0);
                    $notas_por_bimestre[$bimestre]['media'] = ($maior_nota + $notas['AV3']) / 2;
                } elseif ($notas['AV1'] !== null && $notas['AV2'] !== null) {
                    // Se tem AV1 e AV2, usa a média
                    $notas_por_bimestre[$bimestre]['media'] = ($notas['AV1'] + $notas['AV2']) / 2;
                } elseif ($notas['AV1'] !== null || $notas['AV2'] !== null) {
                    // Se tem apenas uma avaliação, usa ela
                    $notas_por_bimestre[$bimestre]['media'] = $notas['AV1'] ?? $notas['AV2'];
                }

                if ($notas_por_bimestre[$bimestre]['media'] !== null) {
                    $soma_medias += $notas_por_bimestre[$bimestre]['media'];
                    $total_bimestres++;
                }
            }

            $media_final = $total_bimestres > 0 ? $soma_medias / $total_bimestres : null;

            $notas_bimestrais[] = [
                'materia' => $materia['materia_nome'],
                'professor' => $materia['professor_nome'],
                'notas_bimestres' => $notas_por_bimestre,
                'media_final' => $media_final,
                'status' => $media_final !== null ? ($media_final >= 6 ? 'Aprovado' : 'Reprovado') : 'Em Andamento'
            ];
        } else {
            $notas_bimestrais[] = [
                'materia' => $materia['materia_nome'],
                'professor' => $materia['professor_nome'],
                'notas_bimestres' => $notas_por_bimestre,
                'media_final' => null,
                'status' => 'Sem Notas'
            ];
        }
    }
    $materias->data_seek(0);
}

// Calcular estatísticas gerais
$stats = [
    'media_geral' => 0,
    'total_materias' => 0,
    'aprovadas' => 0,
    'reprovadas' => 0
];

if (!empty($notas_bimestrais)) {
    $stats['total_materias'] = count($notas_bimestrais);
    $soma_medias = 0;
    
    foreach ($notas_bimestrais as $nota) {
        $soma_medias += $nota['media_final'];
        if ($nota['media_final'] >= 6) {
            $stats['aprovadas']++;
        } else {
            $stats['reprovadas']++;
        }
    }
    
    $stats['media_geral'] = $soma_medias / $stats['total_materias'];
}

// Buscar últimas notas
$query = "SELECT n.*, m.nome as materia_nome, p.nome as professor_nome
          FROM notas n
          INNER JOIN materias m ON n.materia_id = m.id
          INNER JOIN turma_materia tm ON m.id = tm.materia_id
          INNER JOIN professores p ON tm.professor_id = p.id
          WHERE n.aluno_id = ?
          ORDER BY n.data_avaliacao DESC
          LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $aluno_id);
$stmt->execute();
$ultimas_notas = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard do Aluno</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <link href="../../assets/css/aluno.css" rel="stylesheet">
</head>
<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Painel Aluno</h2>
                <p>Bem-vindo, <?php echo htmlspecialchars($aluno['nome']); ?></p>
            </div>
            <div class="sidebar-menu">
                <a href="index.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a href="notas.php"><i class="fas fa-star"></i> Minhas Notas</a>
                <a href="../../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1>Dashboard</h1>
                <?php if ($turma_atual): ?>
                    <div class="turma-info">
                        <strong>Turma Atual:</strong> <?php echo htmlspecialchars($turma_atual['nome']); ?> |
                        <strong>Período:</strong> <?php echo htmlspecialchars($turma_atual['periodo']); ?> |
                        <strong>Ano Letivo:</strong> <?php echo $turma_atual['ano_letivo']; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Estatísticas -->
            <div class="stats-container">
                <div class="stat-card">
                    <i class="fas fa-chart-line stat-icon"></i>
                    <div class="stat-info">
                        <h3>Média Geral</h3>
                        <div class="number"><?php echo number_format($stats['media_geral'], 1); ?></div>
                    </div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-book stat-icon"></i>
                    <div class="stat-info">
                        <h3>Total de Matérias</h3>
                        <div class="number"><?php echo $stats['total_materias']; ?></div>
                    </div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-check-circle stat-icon"></i>
                    <div class="stat-info">
                        <h3>Matérias Aprovadas</h3>
                        <div class="number"><?php echo $stats['aprovadas']; ?></div>
                    </div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-times-circle stat-icon"></i>
                    <div class="stat-info">
                        <h3>Matérias Reprovadas</h3>
                        <div class="number"><?php echo $stats['reprovadas']; ?></div>
                    </div>
                </div>
            </div>

            <div class="content-grid">
                <!-- Matérias e Notas -->
                <div class="card">
                    <div class="card-header">
                        <h2>Minhas Matérias e Notas</h2>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Matéria</th>
                                        <th>Professor</th>
                                        <th>1º Bimestre</th>
                                        <th>2º Bimestre</th>
                                        <th>3º Bimestre</th>
                                        <th>4º Bimestre</th>
                                        <th>Média Final</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($materias && $materias->num_rows > 0): ?>
                                        <?php foreach ($notas_bimestrais as $nota): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($nota['materia']); ?></td>
                                                <td><?php echo htmlspecialchars($nota['professor']); ?></td>
                                                <?php for ($bimestre = 1; $bimestre <= 4; $bimestre++): ?>
                                                    <td>
                                                        <?php
                                                        $notas_bim = $nota['notas_bimestres'][$bimestre];
                                                        foreach (['AV1', 'AV2', 'AV3'] as $tipo) {
                                                            if ($notas_bim[$tipo] !== null) {
                                                                $classe = $notas_bim[$tipo] >= 6 ? 'text-success' : 'text-danger';
                                                                echo "<div class='nota-item {$classe}'>";
                                                                echo $tipo . ': ' . number_format($notas_bim[$tipo], 1);
                                                                echo '</div>';
                                                            }
                                                        }
                                                        if ($notas_bim['media'] !== null) {
                                                            $classe = $notas_bim['media'] >= 6 ? 'text-success' : 'text-danger';
                                                            echo "<div class='nota-item media {$classe}'>";
                                                            echo 'Média: ' . number_format($notas_bim['media'], 1);
                                                            echo '</div>';
                                                        }
                                                        ?>
                                                    </td>
                                                <?php endfor; ?>
                                                <td class="<?php echo $nota['media_final'] !== null ? ($nota['media_final'] >= 6 ? 'text-success' : 'text-danger') : ''; ?> fw-bold">
                                                    <?php echo $nota['media_final'] !== null ? number_format($nota['media_final'], 1) : '-'; ?>
                                                </td>
                                                <td class="<?php echo $nota['status'] === 'Aprovado' ? 'text-success' : ($nota['status'] === 'Reprovado' ? 'text-danger' : 'text-warning'); ?> fw-bold">
                                                    <?php echo $nota['status']; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">Nenhuma matéria encontrada.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Últimas Notas -->
                <div class="card">
                    <div class="card-header">
                        <h2>Últimas Notas Lançadas</h2>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Data</th>
                                        <th>Matéria</th>
                                        <th>Professor</th>
                                        <th>Bimestre</th>
                                        <th>Nota</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($ultimas_notas->num_rows > 0): ?>
                                        <?php while ($nota = $ultimas_notas->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo date('d/m/Y H:i', strtotime($nota['data_avaliacao'])); ?></td>
                                                <td><?php echo htmlspecialchars($nota['materia_nome']); ?></td>
                                                <td><?php echo htmlspecialchars($nota['professor_nome']); ?></td>
                                                <td><?php echo $nota['bimestre'] . 'º Bimestre'; ?></td>
                                                <td class="<?php echo $nota['nota'] >= 6 ? 'text-success' : 'text-danger'; ?>">
                                                    <?php echo number_format($nota['nota'], 1); ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center">Nenhuma nota lançada recentemente.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .page-header {
            margin-bottom: 30px;
        }

        .turma-info {
            font-size: 0.9em;
            color: #666;
            margin-top: 10px;
        }

        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .stat-icon {
            font-size: 2em;
            color: #3498db;
        }

        .stat-info h3 {
            margin: 0;
            font-size: 0.9em;
            color: #666;
        }

        .stat-info .number {
            font-size: 1.8em;
            font-weight: bold;
            color: #2c3e50;
        }

        .content-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .card-header {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }

        .card-header h2 {
            margin: 0;
            font-size: 1.2em;
            color: #2c3e50;
        }

        .card-body {
            padding: 20px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .text-center {
            text-align: center;
        }

        .text-success {
            color: #27ae60;
        }

        .text-danger {
            color: #e74c3c;
        }

        .text-warning {
            color: #f39c12;
        }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }

            .stats-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html> 