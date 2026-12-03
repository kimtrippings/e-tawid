<?php
declare(strict_types=1);

function etawidAnilaoOrigin(PDO $pdo): string
{
    $origin = $pdo->query(
        'SELECT anilao_origin
         FROM port_turnover_settings
         WHERE id = 1'
    )->fetchColumn();

    if (!in_array($origin, ['Anilao', 'Talaga'], true)) {
        throw new RuntimeException('The Anilao port setting is missing or invalid.');
    }

    return $origin;
}
