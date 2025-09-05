<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] !== 'aluno') {
    header('Location: ../../index.php');
    exit();
}

require_once '../../includes/header.php';

// Buscar informações do aluno
$aluno_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT a.*, u.email 
                       FROM alunos a
                       JOIN usuarios u ON a.usuario_id = u.id
                       WHERE u.id = ?");
$stmt->bind_param("i", $aluno_id);
$stmt->execute();
$aluno = $stmt->get_result()->fetch_assoc();

// Buscar turma atual do aluno
$stmt = $conn->prepare("SELECT t.* 
                       FROM turmas t
                       INNER JOIN turma_aluno ta ON t.id = ta.turma_id
                       WHERE ta.aluno_id = ? AND ta.status = 'ativo'
                       ORDER BY t.ano_letivo DESC LIMIT 1");
$stmt->bind_param("i", $aluno['id']);
$stmt->execute();
$turma = $stmt->get_result()->fetch_assoc();

// Buscar notas do aluno
if ($turma) {
    $query = "SELECT m.nome as materia, p.nome as professor,
              MAX(CASE WHEN n.bimestre = 1 AND n.tipo_avaliacao = 'AV1' THEN n.valor END) as nota_bim1_av1,
              MAX(CASE WHEN n.bimestre = 1 AND n.tipo_avaliacao = 'AV2' THEN n.valor END) as nota_bim1_av2,
              MAX(CASE WHEN n.bimestre = 1 AND n.tipo_avaliacao = 'AV3' THEN n.valor END) as nota_bim1_av3,
              MAX(CASE WHEN n.bimestre = 2 AND n.tipo_avaliacao = 'AV1' THEN n.valor END) as nota_bim2_av1,
              MAX(CASE WHEN n.bimestre = 2 AND n.tipo_avaliacao = 'AV2' THEN n.valor END) as nota_bim2_av2,
              MAX(CASE WHEN n.bimestre = 2 AND n.tipo_avaliacao = 'AV3' THEN n.valor END) as nota_bim2_av3,
              MAX(CASE WHEN n.bimestre = 3 AND n.tipo_avaliacao = 'AV1' THEN n.valor END) as nota_bim3_av1,
              MAX(CASE WHEN n.bimestre = 3 AND n.tipo_avaliacao = 'AV2' THEN n.valor END) as nota_bim3_av2,
              MAX(CASE WHEN n.bimestre = 3 AND n.tipo_avaliacao = 'AV3' THEN n.valor END) as nota_bim3_av3,
              MAX(CASE WHEN n.bimestre = 4 AND n.tipo_avaliacao = 'AV1' THEN n.valor END) as nota_bim4_av1,
              MAX(CASE WHEN n.bimestre = 4 AND n.tipo_avaliacao = 'AV2' THEN n.valor END) as nota_bim4_av2,
              MAX(CASE WHEN n.bimestre = 4 AND n.tipo_avaliacao = 'AV3' THEN n.valor END) as nota_bim4_av3
              FROM materias m
              INNER JOIN turma_materia tm ON m.id = tm.materia_id
              INNER JOIN professores p ON tm.professor_id = p.id
              LEFT JOIN notas n ON m.id = n.materia_id AND n.aluno_id = ?
              WHERE tm.turma_id = ?
              GROUP BY m.id, m.nome, p.nome
              ORDER BY m.nome";
              
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $aluno['id'], $turma['id']);
    $stmt->execute();
    $notas = $stmt->get_result();
}
?>

<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Painel Aluno</h2>
                <p>Bem-vindo(a), <?php echo htmlspecialchars($aluno['nome']); ?></p>
            </div>
            <div class="sidebar-menu">
                <a href="index.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a href="boletim.php" class="active"><i class="fas fa-book"></i> Boletim</a>
                <a href="../../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1>Boletim Escolar</h1>
                <?php if ($turma): ?>
                    <div class="turma-info">
                        <strong>Turma:</strong> <?php echo htmlspecialchars($turma['nome']); ?> |
                        <strong>Período:</strong> <?php echo htmlspecialchars($turma['periodo']); ?> |
                        <strong>Ano Letivo:</strong> <?php echo $turma['ano_letivo']; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($turma && $notas && $notas->num_rows > 0): ?>
                <div class="card">
                    <div class="card-header">
                        <h2>Notas por Matéria</h2>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th rowspan="2">Matéria</th>
                                        <th rowspan="2">Professor</th>
                                        <?php for ($i = 1; $i <= 4; $i++): ?>
                                            <th colspan="4"><?php echo $i; ?>º Bimestre</th>
                                        <?php endfor; ?>
                                        <th rowspan="2">Média Final</th>
                                        <th rowspan="2">Status</th>
                                    </tr>
                                    <tr>
                                        <?php for ($i = 1; $i <= 4; $i++): ?>
                                            <th>AV1</th>
                                            <th>AV2</th>
                                            <th>AV3</th>
                                            <th>Média</th>
                                        <?php endfor; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($materia = $notas->fetch_assoc()): 
                                        $medias_bimestrais = [];
                                        $total_medias = 0;
                                        $soma_medias = 0;
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($materia['materia']); ?></td>
                                            <td><?php echo htmlspecialchars($materia['professor']); ?></td>
                                            <?php for ($bimestre = 1; $bimestre <= 4; $bimestre++): 
                                                $av1 = $materia["nota_bim{$bimestre}_av1"];
                                                $av2 = $materia["nota_bim{$bimestre}_av2"];
                                                $av3 = $materia["nota_bim{$bimestre}_av3"];
                                                
                                                // Calcular média do bimestre
                                                if ($av3 !== null) {
                                                    $media_bimestre = ($av3 + max($av1 ?? 0, $av2 ?? 0)) / 2;
                                                } elseif ($av1 !== null && $av2 !== null) {
                                                    $media_bimestre = ($av1 + $av2) / 2;
                                                } elseif ($av1 !== null || $av2 !== null) {
                                                    $media_bimestre = $av1 ?? $av2;
                                                } else {
                                                    $media_bimestre = null;
                                                }

                                                if ($media_bimestre !== null) {
                                                    $soma_medias += $media_bimestre;
                                                    $total_medias++;
                                                }
                                            ?>
                                                <td class="<?php echo $av1 !== null ? ($av1 >= 6 ? 'text-success' : 'text-danger') : ''; ?>">
                                                    <?php echo $av1 !== null ? number_format($av1, 1) : '-'; ?>
                                                </td>
                                                <td class="<?php echo $av2 !== null ? ($av2 >= 6 ? 'text-success' : 'text-danger') : ''; ?>">
                                                    <?php echo $av2 !== null ? number_format($av2, 1) : '-'; ?>
                                                </td>
                                                <td class="<?php echo $av3 !== null ? ($av3 >= 6 ? 'text-success' : 'text-danger') : ''; ?>">
                                                    <?php echo $av3 !== null ? number_format($av3, 1) : '-'; ?>
                                                </td>
                                                <td class="<?php echo $media_bimestre !== null ? ($media_bimestre >= 6 ? 'text-success' : 'text-danger') : ''; ?>">
                                                    <?php echo $media_bimestre !== null ? number_format($media_bimestre, 1) : '-'; ?>
                                                </td>
                                            <?php endfor; 
                                            
                                            $media_final = $total_medias > 0 ? $soma_medias / $total_medias : null;
                                            $status = $media_final !== null ? ($media_final >= 6 ? 'Aprovado' : 'Reprovado') : 'Em Andamento';
                                            $status_class = $media_final !== null ? ($media_final >= 6 ? 'text-success' : 'text-danger') : 'text-warning';
                                            ?>
                                            <td class="<?php echo $media_final !== null ? ($media_final >= 6 ? 'text-success' : 'text-danger') : ''; ?>">
                                                <?php echo $media_final !== null ? number_format($media_final, 1) : '-'; ?>
                                            </td>
                                            <td class="<?php echo $status_class; ?>">
                                                <?php echo $status; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    Nenhuma nota registrada para o período atual.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <style>
        .page-header {
            margin-bottom: 20px;
        }

        .turma-info {
            font-size: 0.9em;
            color: #666;
            margin-top: 10px;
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
            margin-bottom: 0;
        }

        .table th,
        .table td {
            padding: 12px;
            text-align: center;
            border: 1px solid #eee;
        }

        .table th {
            background-color: #f8f9fa;
            font-weight: 600;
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

        @media print {
            .sidebar {
                display: none;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .card {
                box-shadow: none;
            }
        }
    </style>
</body>
</html> 