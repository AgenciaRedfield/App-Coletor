<?php
// config/confsepar_logger.php

function confsepar_log_path(int $nrocarga): string
{
    $dir = __DIR__ . '/../storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    return $dir . '/confsepar_' . $nrocarga . '.jsonl';
}

/**
 * Grava evento em JSONL (1 JSON por linha)
 */
function confsepar_log_event(int $nrocarga, string $event, array $payload = []): void
{
    if ($nrocarga <= 0) return;

    if (!isset($_SESSION)) session_start();

    $user = $_SESSION['usuario'] ?? [];
    $row = [
        'ts'          => date('Y-m-d H:i:s'),
        'epoch'       => time(),
        'event'       => $event,
        'nrocarga'    => $nrocarga,
        'codprodutivo'=> $user['codprodutivo'] ?? null,
        'nome'        => $user['nomeprodutivo'] ?? null,
        'payload'     => $payload
    ];

    $line = json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    @file_put_contents(confsepar_log_path($nrocarga), $line, FILE_APPEND);
}

/**
 * Lê todos eventos do arquivo e devolve array
 */
function confsepar_log_read(int $nrocarga): array
{
    $path = confsepar_log_path($nrocarga);
    if (!file_exists($path)) return [];

    $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$lines) return [];

    $out = [];
    foreach ($lines as $ln) {
        $j = json_decode($ln, true);
        if (is_array($j)) $out[] = $j;
    }
    return $out;
}
