<?php
ob_start();
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");

require_once 'conexao.php';

$empresa_id = $_GET['user_id'] ?? 0;

if (!$empresa_id) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => 'ID da empresa não fornecido']);
    exit;
}

try {
    $query = "SELECT 
                d.id, 
                s.nome AS titulo, 
                d.status as status_texto,
                d.data, 
                d.hora_inicio, 
                d.quantidade_confirmada,
                d.quantidade_necessaria,
                d.valor_total AS valor,
                (SELECT COUNT(*) FROM propostas p WHERE p.demanda_id = d.id) as total_propostas
              FROM demandas d
              JOIN servicos s ON d.servico_id = s.id
              WHERE d.empresa_id = ?
              ORDER BY d.data DESC, d.hora_inicio ASC LIMIT 50";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$empresa_id]);
    $demandas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    function getStatusColor($status) {
        switch ($status) {
            case 'aberta': return '#4e73df'; // Azul
            case 'agendada': return '#1cc88a'; // Verde
            case 'concluida': return '#858796'; // Cinza
            case 'cancelada': return '#e74a3b'; // Vermelho
            case 'pendente_aprovacao_admin': return '#36b9cc'; // Cyan
            case 'pendente_aceite_prestador': return '#f6c23e'; // Amarelo
            default: return '#f6c23e';
        }
    }

    function formatStatus($status) {
        switch ($status) {
            case 'pendente_aprovacao_admin': return 'Aguardando Admin';
            case 'pendente_aceite_prestador': return 'Aguardando Prestador';
            case 'parcialmente_agendada': return 'Parcialmente Agendada';
            case 'agendada': return 'Agendada (Completa)';
            default: return ucfirst($status);
        }
    }

    $resultado = array_map(function($item) {
        // Formatar data - pode vir como string ou já formatada
        $data_formatada = $item['data'];
        if (is_string($item['data']) && strpos($item['data'], '-') !== false) {
            // Se está no formato YYYY-MM-DD, converter
            try {
                $data_formatada = date('d/m/Y', strtotime($item['data']));
            } catch (Exception $e) {
                $data_formatada = $item['data'];
            }
        }
        
        // Formatar hora
        $hora_formatada = '';
        if (!empty($item['hora_inicio'])) {
            $hora_formatada = substr($item['hora_inicio'], 0, 5);
        }
        
        return [
            'id' => $item['id'],
            'titulo' => $item['titulo'],
            'status_texto' => $item['status_texto'],
            'data' => $data_formatada,
            'hora_inicio' => $hora_formatada,
            'quantidade_confirmada' => (int)$item['quantidade_confirmada'],
            'quantidade_necessaria' => (int)$item['quantidade_necessaria'],
            'total_propostas' => (int)($item['total_propostas'] ?? 0),
            'valor' => 'R$ ' . number_format($item['valor'], 2, ',', '.'),
            'status_cor' => getStatusColor($item['status_texto'])
        ];
    }, $demandas);

    ob_end_clean();
    echo json_encode(['status' => 'success', 'data' => $resultado]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
            'status_texto' => $item['status_texto'],
            'data' => $data_formatada,
            'hora_inicio' => $hora_formatada,
            'quantidade_confirmada' => (int)$item['quantidade_confirmada'],
            'quantidade_necessaria' => (int)$item['quantidade_necessaria'],
            'total_propostas' => (int)($item['total_propostas'] ?? 0),
            'valor' => 'R$ ' . number_format($item['valor'], 2, ',', '.'),
            'status_cor' => getStatusColor($item['status_texto'])
        ];
    }, $demandas);

    ob_end_clean();
    echo json_encode(['status' => 'success', 'data' => $resultado]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
            'status_texto' => $item['status_texto'],
            'data' => $data_formatada,
            'hora_inicio' => $hora_formatada,
            'quantidade_confirmada' => (int)$item['quantidade_confirmada'],
            'quantidade_necessaria' => (int)$item['quantidade_necessaria'],
            'total_propostas' => (int)($item['total_propostas'] ?? 0),
            'valor' => 'R$ ' . number_format($item['valor'], 2, ',', '.'),
            'status_cor' => getStatusColor($item['status_texto'])
        ];
    }, $demandas);

    ob_end_clean();
    echo json_encode(['status' => 'success', 'data' => $resultado]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
            'status_texto' => $item['status_texto'],
            'data' => $data_formatada,
            'hora_inicio' => $hora_formatada,
            'quantidade_confirmada' => (int)$item['quantidade_confirmada'],
            'quantidade_necessaria' => (int)$item['quantidade_necessaria'],
            'total_propostas' => (int)($item['total_propostas'] ?? 0),
            'valor' => 'R$ ' . number_format($item['valor'], 2, ',', '.'),
            'status_cor' => getStatusColor($item['status_texto'])
        ];
    }, $demandas);

    ob_end_clean();
    echo json_encode(['status' => 'success', 'data' => $resultado]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
            'status_texto' => $item['status_texto'],
            'data' => $data_formatada,
            'hora_inicio' => $hora_formatada,
            'quantidade_confirmada' => (int)$item['quantidade_confirmada'],
            'quantidade_necessaria' => (int)$item['quantidade_necessaria'],
            'total_propostas' => (int)($item['total_propostas'] ?? 0),
            'valor' => 'R$ ' . number_format($item['valor'], 2, ',', '.'),
            'status_cor' => getStatusColor($item['status_texto'])
        ];
    }, $demandas);

    ob_end_clean();
    echo json_encode(['status' => 'success', 'data' => $resultado]);

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>