<?php

declare(strict_types=1);

// Roteador do servidor local dos testes do TransporteCurl. Só responde em 127.0.0.1.

$caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

switch ($caminho) {
    case '/eco':
        $cabecalhos = [];
        foreach ($_SERVER as $nome => $valor) {
            if (str_starts_with($nome, 'HTTP_') && is_string($valor)) {
                $cabecalhos[strtolower(str_replace('_', '-', substr($nome, 5)))] = $valor;
            }
        }
        header('content-type: application/json');
        echo json_encode([
            'metodo' => $_SERVER['REQUEST_METHOD'],
            'cabecalhos' => $cabecalhos,
            'corpo' => file_get_contents('php://input'),
            'content_length' => $_SERVER['CONTENT_LENGTH'] ?? null,
            'content_type' => $_SERVER['CONTENT_TYPE'] ?? null,
        ], JSON_THROW_ON_ERROR);
        break;
    case '/302':
        header('location: /alvo');
        http_response_code(302);
        break;
    case '/alvo':
        // Se o cliente seguir o redirecionamento, a chamada fica registrada no arquivo de teste.
        $registro = getenv('BOREAL_TESTE_REGISTRO');
        if (is_string($registro) && $registro !== '') {
            file_put_contents($registro, 'chamado', FILE_APPEND);
        }
        echo 'alvo';
        break;
    case '/lenta':
        usleep(1_000_000);
        echo 'tarde';
        break;
    default:
        http_response_code(404);
}
