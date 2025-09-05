<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] !== 'professor') {
    header('Location: ../../index.php');
    exit();
}

require_once '../../includes/header.php';

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Buscar ID do professor
$stmt = $conn->prepare("SELECT id, nome FROM professores WHERE usuario_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$professor = $stmt->get_result()->fetch_assoc();
$professor_id = $professor['id'];

// Buscar turmas do professor
$query = "SELECT DISTINCT t.*, COUNT(DISTINCT ta.aluno_id) as total_alunos
          FROM turmas t
          INNER JOIN turma_materia tm ON t.id = tm.turma_id
          LEFT JOIN turma_aluno ta ON t.id = ta.turma_id
          WHERE tm.professor_id = ?
          GROUP BY t.id
          ORDER BY t.ano_letivo DESC, t.nome";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$turmas = $stmt->get_result();

// Buscar matérias do professor
$query = "SELECT m.*, t.nome as turma_nome, t.periodo
          FROM materias m
          INNER JOIN turma_materia tm ON m.id = tm.materia_id
          INNER JOIN turmas t ON tm.turma_id = t.id
          WHERE tm.professor_id = ?
          ORDER BY t.nome, m.nome";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$materias = $stmt->get_result();

// Estatísticas
$stats = [
    'total_turmas' => $turmas->num_rows,
    'total_materias' => $materias->num_rows,
    'total_alunos' => 0
];

// Calcular total de alunos únicos
$query = "SELECT COUNT(DISTINCT ta.aluno_id) as total_alunos
          FROM turma_aluno ta
          INNER JOIN turma_materia tm ON ta.turma_id = tm.turma_id
          WHERE tm.professor_id = ? AND ta.status = 'ativo'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$result = $stmt->get_result()->fetch_assoc();
$stats['total_alunos'] = $result['total_alunos'];

// Buscar últimas notas lançadas
$query = "SELECT n.*, a.nome as aluno_nome, m.nome as materia_nome, t.nome as turma_nome
          FROM notas n
          INNER JOIN alunos a ON n.aluno_id = a.id
          INNER JOIN materias m ON n.materia_id = m.id
          INNER JOIN turma_materia tm ON m.id = tm.materia_id
          INNER JOIN turmas t ON tm.turma_id = t.id
          WHERE tm.professor_id = ?
          ORDER BY n.data_avaliacao DESC
          LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $professor_id);
$stmt->execute();
$ultimas_notas = $stmt->get_result();
?>

<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Painel Professor</h2>
                <p>Bem-vindo, <?php echo htmlspecialchars($professor['nome']); ?></p>
            </div>
            <div class="sidebar-menu">
                <a href="index.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a href="../admin/notas.php"><i class="fas fa-star"></i> Notas</a>
                <a href="../../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>

        <div class="main-content">
            <div class="page-header">
                <h1>Dashboard</h1>
            </div>

            <!-- Estatísticas -->
            <div class="stats-container">
                <div class="stat-card">
                    <i class="fas fa-users stat-icon"></i>
                    <div class="stat-info">
                        <h3>Total de Turmas</h3>
                        <div class="number"><?php echo $stats['total_turmas']; ?></div>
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
                    <i class="fas fa-user-graduate stat-icon"></i>
                    <div class="stat-info">
                        <h3>Total de Alunos</h3>
                        <div class="number"><?php echo $stats['total_alunos']; ?></div>
                    </div>
                </div>
            </div>

            <div class="content-grid">
                <!-- Turmas -->
                <div class="card">
                    <div class="card-header">
                        <h2>Minhas Turmas</h2>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Turma</th>
                                        <th>Período</th>
                                        <th>Ano Letivo</th>
                                        <th>Alunos</th>
                                        <th>Ações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($turmas->num_rows > 0): ?>
                                        <?php while ($turma = $turmas->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($turma['nome']); ?></td>
                                                <td><?php echo htmlspecialchars($turma['periodo']); ?></td>
                                                <td><?php echo $turma['ano_letivo']; ?></td>
                                                <td><?php echo $turma['total_alunos']; ?></td>
                                                <td>
                                                    <a href="../admin/notas.php?turma_id=<?php echo $turma['id']; ?>" 
                                                       class="btn-icon" title="Gerenciar Notas">
                                                        <i class="fas fa-star"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center">Nenhuma turma encontrada.</td>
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
                                        <th>Aluno</th>
                                        <th>Matéria</th>
                                        <th>Turma</th>
                                        <th>Nota</th>
                                        <th>Data</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($ultimas_notas->num_rows > 0): ?>
                                        <?php while ($nota = $ultimas_notas->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($nota['aluno_nome']); ?></td>
                                                <td><?php echo htmlspecialchars($nota['materia_nome']); ?></td>
                                                <td><?php echo htmlspecialchars($nota['turma_nome']); ?></td>
                                                <td class="<?php echo $nota['valor'] >= 6 ? 'text-success' : 'text-danger'; ?>">
                                                    <?php echo number_format($nota['valor'], 1); ?>
                                                </td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($nota['data_avaliacao'])); ?></td>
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
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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

        .btn-icon {
            color: #3498db;
            text-decoration: none;
            font-size: 1.1em;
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

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html> 