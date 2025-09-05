<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

require_once '../../includes/header.php';

// Buscar nome do administrador
$admin_id = $_SESSION['user_id'];
$admin_query = $conn->prepare("SELECT email FROM usuarios WHERE id = ?");
$admin_query->bind_param("i", $admin_id);
$admin_query->execute();
$result = $admin_query->get_result();
$admin_data = $result->fetch_assoc();
$admin_nome = 'Administrador';
$admin_email = $admin_data['email'] ?? $_SESSION['email'];
?>

<body>
    <div class="dashboard-container">
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Painel Admin</h2>
                <p>Bem-vindo(a), <?php echo htmlspecialchars($admin_nome); ?></p>
                <p class="email-info"><?php echo htmlspecialchars($admin_email); ?></p>
            </div>
            <div class="sidebar-menu">
                <a href="index.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a>
                <a href="alunos.php"><i class="fas fa-user-graduate"></i> Alunos</a>
                <a href="professores.php"><i class="fas fa-chalkboard-teacher"></i> Professores</a>
                <a href="turmas.php"><i class="fas fa-users"></i> Turmas</a>
                <a href="materias.php"><i class="fas fa-book"></i> Matérias</a>
                <a href="notas.php"><i class="fas fa-star"></i> Notas</a>
                <a href="../../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Sair</a>
            </div>
        </div>

        <div class="main-content">
            <div class="dashboard-header">
                <h1>Dashboard Administrativo</h1>
                <p class="current-date"><?php echo date('d/m/Y H:i'); ?></p>
            </div>

            <div class="quick-actions">
                <h3>Ações Rápidas</h3>
                <div class="action-buttons">
                    <a href="alunos.php?action=new" class="action-btn"><i class="fas fa-user-graduate"></i> Novo Aluno</a>
                    <a href="professores.php?action=new" class="action-btn"><i class="fas fa-chalkboard-teacher"></i> Novo Professor</a>
                    <a href="turmas.php?action=new" class="action-btn"><i class="fas fa-users"></i> Nova Turma</a>
                    <a href="materias.php?action=new" class="action-btn"><i class="fas fa-book"></i> Nova Matéria</a>
                </div>
            </div>

            <div class="stats-container">
                <?php
                // Total de alunos
                $result = $conn->query("SELECT COUNT(*) as total FROM alunos");
                $alunos = $result->fetch_assoc()['total'];

                // Total de professores
                $result = $conn->query("SELECT COUNT(*) as total FROM professores");
                $professores = $result->fetch_assoc()['total'];

                // Total de turmas
                $result = $conn->query("SELECT COUNT(*) as total FROM turmas");
                $turmas = $result->fetch_assoc()['total'];

                // Total de matérias
                $result = $conn->query("SELECT COUNT(*) as total FROM materias");
                $materias = $result->fetch_assoc()['total'];
                ?>

                <div class="stat-card">
                    <i class="fas fa-user-graduate stat-icon"></i>
                    <div class="stat-info">
                        <h3>Total de Alunos</h3>
                        <div class="number"><?php echo $alunos; ?></div>
                    </div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-chalkboard-teacher stat-icon"></i>
                    <div class="stat-info">
                        <h3>Total de Professores</h3>
                        <div class="number"><?php echo $professores; ?></div>
                    </div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-users stat-icon"></i>
                    <div class="stat-info">
                        <h3>Total de Turmas</h3>
                        <div class="number"><?php echo $turmas; ?></div>
                    </div>
                </div>

                <div class="stat-card">
                    <i class="fas fa-book stat-icon"></i>
                    <div class="stat-info">
                        <h3>Total de Matérias</h3>
                        <div class="number"><?php echo $materias; ?></div>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
               

                <div class="chart-container">
                    <h2>Média de Notas por Matéria</h2>
                    <canvas id="materiasChart"></canvas>
                </div>

                <div class="chart-container">
                    <h2>Evolução de Notas</h2>
                    <canvas id="evolucaoChart"></canvas>
                </div>
            </div>

            <div class="ai-insights-section">
                <div class="insights-header">
                    <h2><i class="fas fa-robot"></i> Insights por IA</h2>
                    <button id="refreshInsights" class="refresh-btn">
                        <i class="fas fa-sync-alt"></i> Atualizar Insights
                    </button>
                </div>
                <div id="insightsContainer" class="insights-container">
                    <div class="loading-insights">
                        <i class="fas fa-spinner fa-spin"></i> Gerando insights...
                    </div>
                </div>
            </div>

            <style>
                .ai-insights-section {
                    background: #fff;
                    border-radius: 8px;
                    padding: 20px;
                    margin: 20px 0;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                }

                .insights-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    margin-bottom: 20px;
                    border-bottom: 2px solid #f0f0f0;
                    padding-bottom: 15px;
                }

                .insights-header h2 {
                    margin: 0;
                    color: #2c3e50;
                    font-size: 1.5em;
                }

                .insights-header h2 i {
                    color: #3498db;
                    margin-right: 10px;
                }

                .refresh-btn {
                    background: #3498db;
                    color: white;
                    border: none;
                    padding: 8px 15px;
                    border-radius: 4px;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    transition: all 0.3s ease;
                    font-weight: 500;
                }

                .refresh-btn:hover {
                    background: #2980b9;
                    transform: translateY(-1px);
                    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
                }

                .refresh-btn:active {
                    transform: translateY(0);
                }

                .refresh-btn i {
                    transition: transform 0.5s ease;
                }

                .refresh-btn:hover i {
                    transform: rotate(180deg);
                }

                .insights-container {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
                    gap: 20px;
                    padding: 10px;
                }

                .insight-card {
                    background: #f8f9fa;
                    border-left: 4px solid #3498db;
                    padding: 20px;
                    border-radius: 6px;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
                    transition: all 0.3s ease;
                    position: relative;
                    overflow: hidden;
                }

                .insight-card::before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
                    transform: translateX(-100%);
                    transition: transform 0.5s ease;
                }

                .insight-card:hover::before {
                    transform: translateX(100%);
                }

                .insight-card:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
                }

                .insight-card.warning {
                    border-left-color: #e74c3c;
                    background: linear-gradient(to right, rgba(231, 76, 60, 0.05), #f8f9fa);
                }

                .insight-card.success {
                    border-left-color: #2ecc71;
                    background: linear-gradient(to right, rgba(46, 204, 113, 0.05), #f8f9fa);
                }

                .loading-insights {
                    text-align: center;
                    padding: 30px;
                    color: #7f8c8d;
                    grid-column: 1 / -1;
                    background: #f8f9fa;
                    border-radius: 6px;
                    font-size: 1.1em;
                }

                .loading-insights i {
                    margin-right: 10px;
                    color: #3498db;
                }

                @keyframes pulse {
                    0% { opacity: 1; transform: scale(1); }
                    50% { opacity: 0.5; transform: scale(0.98); }
                    100% { opacity: 1; transform: scale(1); }
                }

                .loading-insights {
                    animation: pulse 1.5s infinite;
                }

                @media (max-width: 768px) {
                    .insights-container {
                        grid-template-columns: 1fr;
                    }

                    .insights-header {
                        flex-direction: column;
                        gap: 15px;
                        text-align: center;
                    }

                    .refresh-btn {
                        width: 100%;
                        justify-content: center;
                    }
                }

                .error-message {
                    margin: 10px 0;
                    font-size: 0.95em;
                }

                .error-help {
                    margin-top: 15px;
                    font-size: 0.9em;
                    color: #666;
                }

                .error-help ul {
                    margin: 8px 0 0 20px;
                    padding: 0;
                }

                .error-help li {
                    margin: 5px 0;
                }

                .insight-card.warning i {
                    font-size: 1.2em;
                    margin-right: 10px;
                    color: #e74c3c;
                }
            </style>

            <div class="recent-activities">
                <h2>Atividades Recentes</h2>
                <div class="activities-list">
                    <?php
                    // Buscar últimas atividades (exemplo: últimas notas cadastradas)
                    $query = "SELECT a.nome as aluno, m.nome as materia, n.valor as nota, n.data_avaliacao
                              FROM notas n
                              JOIN alunos a ON n.aluno_id = a.id
                              JOIN materias m ON n.materia_id = m.id
                              ORDER BY n.data_avaliacao DESC LIMIT 5";
                    $result = $conn->query($query);
                    
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<div class='activity-item'>";
                            echo "<i class='fas fa-star'></i>";
                            echo "<span>Nota {$row['nota']} lançada para {$row['aluno']} em {$row['materia']}</span>";
                            echo "<span class='activity-date'>" . date('d/m/Y', strtotime($row['data_avaliacao'])) . "</span>";
                            echo "</div>";
                        }
                    } else {
                        echo "<p>Nenhuma atividade recente.</p>";
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Configuração de cores para os gráficos
        const colors = {
            primary: '#3498db',
            secondary: '#2ecc71',
            tertiary: '#e74c3c',
            quaternary: '#f1c40f'
        };

        // Gráfico de desempenho por turma
        fetch('get_turmas_data.php')
            .then(response => response.json())
            .then(data => {
                new Chart(document.getElementById('turmasChart'), {
                    type: 'bar',
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: 'Média da Turma',
                            data: data.data,
                            backgroundColor: colors.primary,
                            borderColor: colors.primary,
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top',
                            },
                            title: {
                                display: true,
                                text: 'Média de Notas por Turma'
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 10,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });
            });
        
            
        // Gráfico de distribuição de alunos
        fetch('get_alunos_data.php')
            .then(response => response.json())
            .then(data => {
                new Chart(document.getElementById('alunosChart'), {
                    type: 'bar',
                    data: {
                        labels: data.labels,
                        datasets: [
                            {
                                label: 'Total de Alunos',
                                data: data.data,
                                backgroundColor: colors.primary,
                                borderColor: colors.primary,
                                borderWidth: 1
                            },
                            {
                                label: 'Alunos Ativos',
                                data: data.data_ativos,
                                backgroundColor: colors.secondary,
                                borderColor: colors.secondary,
                                borderWidth: 1
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top'
                            },
                            title: {
                                display: true,
                                text: 'Distribuição de Alunos por Turma'
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });
            });

        // Gráfico de médias por matéria
        fetch('get_materias_data.php')
            .then(response => response.json())
            .then(data => {
                new Chart(document.getElementById('materiasChart'), {
                    type: 'radar',
                    data: {
                        labels: data.labels,
                        datasets: [{
                            label: 'Média Geral',
                            data: data.data,
                            backgroundColor: `${colors.tertiary}44`,
                            borderColor: colors.tertiary,
                            borderWidth: 2,
                            pointBackgroundColor: colors.tertiary
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top'
                            },
                            title: {
                                display: true,
                                text: 'Desempenho por Matéria'
                            }
                        },
                        scales: {
                            r: {
                                beginAtZero: true,
                                max: 10,
                                ticks: {
                                    stepSize: 2
                                }
                            }
                        }
                    }
                });
            });

        // Gráfico de evolução de notas
        fetch('get_evolucao_data.php')
            .then(response => response.json())
            .then(data => {
                new Chart(document.getElementById('evolucaoChart'), {
                    type: 'line',
                    data: {
                        labels: data.labels,
                        datasets: data.datasets.map((dataset, index) => ({
                            label: dataset.label,
                            data: dataset.data,
                            borderColor: Object.values(colors)[index % 4],
                            backgroundColor: `${Object.values(colors)[index % 4]}44`,
                            tension: 0.4,
                            fill: true
                        }))
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'top'
                            },
                            title: {
                                display: true,
                                text: 'Evolução das Notas ao Longo do Tempo'
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                max: 10,
                                ticks: {
                                    stepSize: 1
                                }
                            }
                        }
                    }
                });
            });

        // Função para carregar os insights com animação de rotação do ícone
        function loadInsights() {
            const container = document.getElementById('insightsContainer');
            const refreshBtn = document.getElementById('refreshInsights');
            const refreshIcon = refreshBtn.querySelector('i');
            
            // Adiciona classe de rotação ao ícone
            refreshIcon.style.transform = 'rotate(360deg)';
            
            container.innerHTML = `
                <div class="loading-insights">
                    <i class="fas fa-spinner fa-spin"></i> Gerando insights...
                </div>
            `;

            fetch('get_insights_data.php')
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(err => {
                            throw new Error(err.error || 'Erro no servidor');
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success && data.insights && data.insights.length > 0) {
                        container.innerHTML = '';
                        data.insights.forEach((insight, index) => {
                            // Determina o tipo de insight baseado em palavras-chave
                            let type = 'neutral';
                            const lowerInsight = insight.toLowerCase();
                            
                            if (lowerInsight.includes('preocupa') || 
                                lowerInsight.includes('atenção') ||
                                lowerInsight.includes('baixo') ||
                                lowerInsight.includes('risco') ||
                                lowerInsight.includes('crítico')) {
                                type = 'warning';
                            } else if (lowerInsight.includes('positiv') || 
                                     lowerInsight.includes('melhor') ||
                                     lowerInsight.includes('bom') ||
                                     lowerInsight.includes('excelente') ||
                                     lowerInsight.includes('ótim')) {
                                type = 'success';
                            }

                            const card = document.createElement('div');
                            card.className = `insight-card ${type}`;
                            card.textContent = insight;
                            
                            // Adiciona animação de entrada
                            card.style.opacity = '0';
                            card.style.transform = 'translateY(20px)';
                            container.appendChild(card);
                            
                            // Força um reflow
                            card.offsetHeight;
                            
                            // Anima a entrada
                            card.style.transition = 'all 0.5s ease';
                            card.style.opacity = '1';
                            card.style.transform = 'translateY(0)';
                        });
                    } else {
                        throw new Error('Não foi possível gerar insights');
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    container.innerHTML = `
                        <div class="insight-card warning">
                            <i class="fas fa-exclamation-circle"></i>
                            <div class="error-message">
                                <strong>Erro ao carregar insights:</strong><br>
                                ${error.message}
                            </div>
                            <div class="error-help">
                                Por favor, verifique se:
                                <ul>
                                    <li>Você está conectado como administrador</li>
                                    <li>Existem dados de desempenho no sistema</li>
                                    <li>A conexão com a internet está estável</li>
                                </ul>
                            </div>
                        </div>
                    `;
                })
                .finally(() => {
                    // Reset da rotação do ícone
                    setTimeout(() => {
                        refreshIcon.style.transform = '';
                    }, 500);
                });
        }

        // Carrega os insights quando a página carrega
        document.addEventListener('DOMContentLoaded', loadInsights);

        // Configura o botão de atualizar
        document.getElementById('refreshInsights').addEventListener('click', loadInsights);
    </script>
</body>
</html> 