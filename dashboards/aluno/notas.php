<?php
session_start();

// Verificar se o usuário está logado e é um aluno
if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] != 'aluno') {
    header("Location: ../../index.php");
    exit();
}

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Buscar informações do aluno
$aluno_id = $_SESSION['user_id'];
$query = "SELECT a.* FROM alunos a
          JOIN usuarios u ON a.usuario_id = u.id
          WHERE u.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $aluno_id);
$stmt->execute();
$result = $stmt->get_result();
$aluno = $result->fetch_assoc();

// Buscar turma atual do aluno
$query = "SELECT t.* 
          FROM turmas t
          JOIN turma_aluno ta ON t.id = ta.turma_id
          WHERE ta.aluno_id = ? AND ta.status = 'ativo'
          LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $aluno['id']);
$stmt->execute();
$result = $stmt->get_result();
$turma = $result->fetch_assoc();

// Buscar todas as matérias da turma
$query = "SELECT m.* 
          FROM materias m
          JOIN turma_materia tm ON m.id = tm.materia_id
          WHERE tm.turma_id = ?
          ORDER BY m.nome";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $turma['id']);
$stmt->execute();
$result = $stmt->get_result();
$materias = [];
while ($materia = $result->fetch_assoc()) {
    $materias[] = $materia;
}

// Função para calcular média
function calcularMedia($notas) {
    if (empty($notas)) return 0;
    return array_sum($notas) / count($notas);
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minhas Notas - Aluno</title>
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
                <a href="index.php"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a href="notas.php" class="active"><i class="fas fa-star"></i> Minhas Notas</a>
                <a href="../../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1>Minhas Notas</h1>
                <?php if ($turma): ?>
                    <div class="turma-info">
                        <strong>Turma:</strong> <?php echo htmlspecialchars($turma['nome']); ?> |
                        <strong>Período:</strong> <?php echo htmlspecialchars($turma['periodo']); ?> |
                        <strong>Ano Letivo:</strong> <?php echo $turma['ano_letivo']; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>Boletim Escolar</h2>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Matéria</th>
                                    <th>1º Bimestre</th>
                                    <th>2º Bimestre</th>
                                    <th>3º Bimestre</th>
                                    <th>4º Bimestre</th>
                                    <th>Média Final</th>
                                    <th>Situação</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($materias as $materia): 
                                    // Buscar notas da matéria com tipo de avaliação
                                    $query = "SELECT bimestre, tipo_avaliacao, valor
                                             FROM notas
                                             WHERE aluno_id = ? AND materia_id = ? AND turma_id = ?
                                             ORDER BY bimestre, tipo_avaliacao";
                                    $stmt = $conn->prepare($query);
                                    $stmt->bind_param("iii", $aluno['id'], $materia['id'], $turma['id']);
                                    $stmt->execute();
                                    $result = $stmt->get_result();
                                    
                                    $notas = [
                                        1 => ['AV1' => null, 'AV2' => null, 'AV3' => null],
                                        2 => ['AV1' => null, 'AV2' => null, 'AV3' => null],
                                        3 => ['AV1' => null, 'AV2' => null, 'AV3' => null],
                                        4 => ['AV1' => null, 'AV2' => null, 'AV3' => null]
                                    ];
                                    
                                    while ($nota = $result->fetch_assoc()) {
                                        $notas[$nota['bimestre']][$nota['tipo_avaliacao']] = $nota['valor'];
                                    }
                                    
                                    // Calcular médias por bimestre
                                    $medias_bimestre = [];
                                    $total_media = 0;
                                    $count_media = 0;
                                    
                                    for ($bimestre = 1; $bimestre <= 4; $bimestre++) {
                                        $notas_bim = $notas[$bimestre];
                                        if ($notas_bim['AV3'] !== null) {
                                            // Se tem AV3, usa a maior nota entre AV1 e AV2
                                            $maior_nota = max($notas_bim['AV1'] ?? 0, $notas_bim['AV2'] ?? 0);
                                            $medias_bimestre[$bimestre] = ($maior_nota + $notas_bim['AV3']) / 2;
                                        } elseif ($notas_bim['AV1'] !== null && $notas_bim['AV2'] !== null) {
                                            // Se tem AV1 e AV2, usa a média
                                            $medias_bimestre[$bimestre] = ($notas_bim['AV1'] + $notas_bim['AV2']) / 2;
                                        } elseif ($notas_bim['AV1'] !== null || $notas_bim['AV2'] !== null) {
                                            // Se tem apenas uma avaliação, usa ela
                                            $medias_bimestre[$bimestre] = $notas_bim['AV1'] ?? $notas_bim['AV2'];
                                        }

                                        if (isset($medias_bimestre[$bimestre])) {
                                            $total_media += $medias_bimestre[$bimestre];
                                            $count_media++;
                                        }
                                    }
                                    
                                    $media_final = $count_media > 0 ? $total_media / $count_media : null;
                                ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($materia['nome']); ?></td>
                                        <?php for ($bimestre = 1; $bimestre <= 4; $bimestre++): ?>
                                            <td>
                                                <?php
                                                foreach (['AV1', 'AV2', 'AV3'] as $tipo) {
                                                    if ($notas[$bimestre][$tipo] !== null) {
                                                        $classe = $notas[$bimestre][$tipo] >= 6 ? 'text-success' : 'text-danger';
                                                        echo "<div class='nota-item {$classe}'>";
                                                        echo $tipo . ': ' . number_format($notas[$bimestre][$tipo], 1);
                                                        echo '</div>';
                                                    }
                                                }
                                                if (isset($medias_bimestre[$bimestre])) {
                                                    $classe = $medias_bimestre[$bimestre] >= 6 ? 'text-success' : 'text-danger';
                                                    echo "<div class='nota-item media {$classe}'>";
                                                    echo 'Média: ' . number_format($medias_bimestre[$bimestre], 1);
                                                    echo '</div>';
                                                }
                                                ?>
                                            </td>
                                        <?php endfor; ?>
                                        <td class="<?php echo $media_final !== null ? ($media_final >= 6 ? 'text-success' : 'text-danger') : ''; ?> fw-bold">
                                            <?php echo $media_final !== null ? number_format($media_final, 1) : '-'; ?>
                                        </td>
                                        <td class="<?php 
                                            if ($media_final !== null) {
                                                echo $media_final >= 6 ? 'text-success' : 'text-danger';
                                            }
                                            ?> fw-bold">
                                            <?php
                                            if ($media_final !== null) {
                                                echo $media_final >= 6 ? 'Aprovado' : 'Reprovado';
                                            } else {
                                                echo 'Em Andamento';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 