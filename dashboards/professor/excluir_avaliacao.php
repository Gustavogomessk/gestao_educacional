<?php
session_start();

// Verificar se o usuário está logado e é um professor
if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] != 'professor') {
    header("Location: ../../index.php");
    exit();
}

// Verificar se foi fornecido um ID válido
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: avaliacoes.php");
    exit();
}

// Conexão com o banco de dados
$conn = new mysqli("localhost", "root", "", "gestao_educacional");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$avaliacao_id = $_GET['id'];
$professor_id = $_SESSION['user_id'];

// Verificar se o professor tem permissão para excluir esta avaliação
$query = "SELECT COUNT(*) as count
          FROM avaliacoes a
          JOIN turma_materia tm ON (tm.turma_id = a.turma_id AND tm.materia_id = a.materia_id)
          JOIN professores p ON tm.professor_id = p.id
          JOIN usuarios u ON p.usuario_id = u.id
          WHERE a.id = ? AND u.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $avaliacao_id, $professor_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if ($row['count'] > 0) {
    // Excluir a avaliação
    $delete_query = "DELETE FROM avaliacoes WHERE id = ?";
    $delete_stmt = $conn->prepare($delete_query);
    $delete_stmt->bind_param("i", $avaliacao_id);
    
    if ($delete_stmt->execute()) {
        header("Location: avaliacoes.php?success=2");
    } else {
        header("Location: avaliacoes.php?error=1");
    }
} else {
    header("Location: avaliacoes.php?error=2");
}

$conn->close();
?> 