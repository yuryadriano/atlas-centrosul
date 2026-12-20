<?php
/**
 * Atlas Centro Sul — Configuração de Produção (MODELO)
 *
 * 1. Copie este ficheiro para "app/config.php" no servidor.
 * 2. Preencha com os dados criados no hPanel da Hostinger
 *    (Bases de Dados → Gestão de Bases de Dados MySQL).
 * 3. O ficheiro app/config.php NÃO deve ir para o Git.
 */
return [
    'DB_HOST' => 'localhost',            // Na Hostinger é normalmente "localhost"
    'DB_NAME' => 'u000000000_atlas',     // Nome completo da BD (com o prefixo u...)
    'DB_USER' => 'u000000000_atlas',     // Utilizador completo (com o prefixo u...)
    'DB_PASS' => 'COLOQUE_AQUI_A_SENHA',
    'APP_ENV' => 'production',
];
