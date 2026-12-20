<?php
/**
 * Atlas Centro Sul — Conexão à Base de Dados
 * PDO com charset utf8mb4 e modo de erros via exceções
 *
 * Ordem de prioridade das credenciais:
 *   1. app/config.php (produção — Hostinger; NÃO versionado no Git)
 *   2. Variáveis de ambiente (Docker/Coolify)
 *   3. Valores por omissão (XAMPP local)
 */

$__atlasConfig = [];
if (is_file(__DIR__ . '/config.php')) {
    $__atlasConfig = require __DIR__ . '/config.php';
    if (!is_array($__atlasConfig)) $__atlasConfig = [];
}

if (!function_exists('atlasCfg')) {
    function atlasCfg(array $cfg, string $chave, string $padrao): string {
        if (array_key_exists($chave, $cfg)) return (string)$cfg[$chave];
        $env = getenv($chave);
        return $env !== false ? $env : $padrao;
    }
}

if (!defined('DB_HOST')) {
    define('DB_HOST', atlasCfg($__atlasConfig, 'DB_HOST', 'localhost'));
    define('DB_NAME', atlasCfg($__atlasConfig, 'DB_NAME', 'atlas_centrosul'));
    define('DB_USER', atlasCfg($__atlasConfig, 'DB_USER', 'root'));
    define('DB_PASS', atlasCfg($__atlasConfig, 'DB_PASS', ''));
    define('DB_CHARSET', 'utf8mb4');
    define('APP_ENV', atlasCfg($__atlasConfig, 'APP_ENV', 'local'));
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Atlas DB: ' . $e->getMessage());
            http_response_code(500);
            if (APP_ENV === 'production') {
                die('Serviço temporariamente indisponível. Tente novamente dentro de alguns minutos.');
            }
            die(json_encode(['erro' => 'Falha na conexão à base de dados: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}
