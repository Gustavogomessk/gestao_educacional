<?php
session_start();

// Verificar se o usuário está logado e é um professor
if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] != 'professor') {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Acesso não autorizado']);
    exit();
}

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Erro de conexão com o banco de dados']);
    exit();
}

// Receber parâmetros
$turma_id = $_GET['turma_id'] ?? 0;
$materia_id = $_GET['materia_id'] ?? 0;

// Buscar alunos da turma
$query = "SELECT a.id, a.nome
          FROM alunos a
          JOIN turma_aluno ta ON a.id = ta.aluno_id
          WHERE ta.turma_id = ? AND ta.status = 'ativo'
          ORDER BY a.nome";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $turma_id);
$stmt->execute();
$result = $stmt->get_result();

$alunos = [];

while ($aluno = $result->fetch_assoc()) {
    // Inicializar array de notas para cada bimestre
    $notas = [
        1 => null,
        2 => null,
        3 => null,
        4 => null
    ];
    
    // Buscar notas do aluno
    $query_notas = "SELECT bimestre, valor
                    FROM notas
                    WHERE aluno_id = ? AND turma_id = ? AND materia_id = ?";
    $stmt_notas = $conn->prepare($query_notas);
    $stmt_notas->bind_param("iii", $aluno['id'], $turma_id, $materia_id);
    $stmt_notas->execute();
    $result_notas = $stmt_notas->get_result();
    
    $total_notas = 0;
    $count_notas = 0;
    
    while ($nota = $result_notas->fetch_assoc()) {
        $notas[$nota['bimestre']] = floatval($nota['valor']);
        $total_notas += $nota['valor'];
        $count_notas++;
    }
    
    // Calcular média
    $media = $count_notas > 0 ? $total_notas / $count_notas : 0;
    
    $alunos[] = [
        'id' => $aluno['id'],
        'nome' => $aluno['nome'],
        'notas' => $notas,
        'media' => $media
    ];
}

// Retornar JSON
header('Content-Type: application/json');
echo json_encode($alunos);
?> 