<?php
// Ativa exibição de erros para debug
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Função para log personalizado
function debug_log($message, $data = null) {
    $log = date('Y-m-d H:i:s') . " - " . $message;
    if ($data !== null) {
        $log .= "\nData: " . print_r($data, true);
    }
    error_log($log);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['tipo'] !== 'admin') {
    debug_log("Acesso negado - USER_ID: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'não definido') . 
              ", TIPO: " . (isset($_SESSION['tipo']) ? $_SESSION['tipo'] : 'não definido'));
    header('HTTP/1.1 403 Forbidden');
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Acesso negado']);
    exit();
}

require_once '../../includes/db_connection.php';

// Configuração da API key da Cohere
define('COHERE_API_KEY', 'API DA COHERE AQUI');

function getPerformanceData() {
    global $conn;
    
    try {
        debug_log("Iniciando busca de dados de desempenho");
        
        // Buscar dados de desempenho com a estrutura correta das tabelas
        $query = "SELECT 
            t.nome as turma,
            ROUND(AVG(NULLIF(n.valor, 0)), 2) as media,
            COUNT(DISTINCT ta.aluno_id) as total_alunos,
            COUNT(DISTINCT CASE WHEN n.valor >= 7 THEN ta.aluno_id END) as aprovados,
            MIN(NULLIF(n.valor, 0)) as menor_nota,
            MAX(n.valor) as maior_nota
        FROM turmas t
        LEFT JOIN turma_aluno ta ON t.id = ta.turma_id
        LEFT JOIN notas n ON n.aluno_id = ta.aluno_id
        GROUP BY t.id, t.nome
        ORDER BY t.nome";
        
        debug_log("Executando query", $query);
        
        $result = $conn->query($query);
        
        if (!$result) {
            throw new Exception("Erro na consulta: " . $conn->error);
        }
        
        $data = [];
        while ($row = $result->fetch_assoc()) {
            // Garante que não temos valores nulos
            $row['media'] = $row['media'] ?? 0;
            $row['menor_nota'] = $row['menor_nota'] ?? 0;
            $row['maior_nota'] = $row['maior_nota'] ?? 0;
            $row['total_alunos'] = $row['total_alunos'] ?? 0;
            $row['aprovados'] = $row['aprovados'] ?? 0;
            $data[] = $row;
        }
        
        if (empty($data)) {
            debug_log("Nenhum dado encontrado nas turmas");
            throw new Exception("Não há dados de desempenho disponíveis. Verifique se existem turmas com alunos e notas cadastradas.");
        }
        
        debug_log("Dados recuperados com sucesso", $data);
        return $data;
    } catch (Exception $e) {
        debug_log("Erro ao buscar dados de desempenho: " . $e->getMessage());
        throw $e;
    }
}

function generateInsightPrompt($data) {
    try {
        debug_log("Gerando prompt para insights");
        
        $prompt = "Como um especialista em análise educacional, analise os seguintes dados de desempenho escolar e forneça 3 insights importantes em português:\n\n";
        
        foreach ($data as $turma) {
            $aprovacao = $turma['total_alunos'] > 0 ? 
                round(($turma['aprovados'] / $turma['total_alunos']) * 100, 1) : 0;
                
            $prompt .= "Turma: {$turma['turma']}\n";
            $prompt .= "- Média geral: {$turma['media']}\n";
            $prompt .= "- Total de alunos: {$turma['total_alunos']}\n";
            $prompt .= "- Taxa de aprovação: {$aprovacao}%\n";
            $prompt .= "- Menor nota: {$turma['menor_nota']}\n";
            $prompt .= "- Maior nota: {$turma['maior_nota']}\n\n";
        }
        
        $prompt .= "Forneça exatamente 3 insights relevantes sobre esses dados, um por linha, focando em:\n";
        $prompt .= "1. Padrões de desempenho entre as turmas\n";
        $prompt .= "2. Áreas que precisam de atenção imediata\n";
        $prompt .= "3. Recomendações específicas para melhorias\n\n";
        $prompt .= "Mantenha cada insight conciso e direto, começando cada um com um número (1., 2., 3.).\n";
        
        debug_log("Prompt gerado com sucesso", $prompt);
        return $prompt;
    } catch (Exception $e) {
        debug_log("Erro ao gerar prompt: " . $e->getMessage());
        throw $e;
    }
}

function getInsightsFromCohere($prompt) {
    try {
        debug_log("Iniciando chamada à API Cohere");
        
        if (!defined('COHERE_API_KEY') || empty(COHERE_API_KEY)) {
            throw new Exception('API key da Cohere não configurada');
        }
        
        $url = 'https://api.cohere.ai/v1/generate';
        $data = [
            'model' => 'command',
            'prompt' => $prompt,
            'max_tokens' => 300,
            'temperature' => 0.7,
            'stop_sequences' => ['4.'],
            'return_likelihoods' => 'NONE'
        ];
        
        debug_log("Configuração da chamada API", $data);
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . COHERE_API_KEY,
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        
        debug_log("Resposta da API", [
            'httpCode' => $httpCode,
            'response' => $response,
            'error' => $error
        ]);
        
        curl_close($ch);
        
        if ($error) {
            throw new Exception('Erro na chamada da API: ' . $error);
        }
        
        if ($httpCode !== 200) {
            $result = json_decode($response, true);
            $errorMessage = isset($result['message']) ? $result['message'] : 'Erro desconhecido';
            throw new Exception('Erro na API Cohere (HTTP ' . $httpCode . '): ' . $errorMessage);
        }
        
        $result = json_decode($response, true);
        if (!isset($result['generations'][0]['text'])) {
            throw new Exception('Resposta inválida da API: ' . json_encode($result));
        }
        
        $insights = $result['generations'][0]['text'];
        debug_log("Insights gerados com sucesso", $insights);
        
        return $insights;
    } catch (Exception $e) {
        debug_log("Erro na chamada da API Cohere: " . $e->getMessage());
        throw $e;
    }
}

try {
    debug_log("Iniciando processo de geração de insights");
    
    header('Content-Type: application/json');
    
    $performanceData = getPerformanceData();
    
    if (empty($performanceData)) {
        throw new Exception('Não há dados de desempenho disponíveis no banco de dados');
    }
    
    $prompt = generateInsightPrompt($performanceData);
    $insights = getInsightsFromCohere($prompt);
    
    // Formata os insights em um array
    $insightsArray = array_values(array_filter(
        array_map('trim', 
            explode("\n", $insights)
        ),
        function($line) {
            return !empty($line) && preg_match('/^\d+\./', $line);
        }
    ));
    
    debug_log("Insights formatados", $insightsArray);
    
    // Garante que temos exatamente 3 insights
    if (count($insightsArray) !== 3) {
        throw new Exception('Número incorreto de insights gerados: ' . count($insightsArray) . '. Resposta: ' . $insights);
    }
    
    echo json_encode([
        'success' => true,
        'insights' => $insightsArray
    ]);
    
    debug_log("Processo concluído com sucesso");
    
} catch (Exception $e) {
    debug_log("Erro no script de insights: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'debug_info' => [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]
    ]);
} 