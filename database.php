<?php
declare(strict_types=1);

date_default_timezone_set(getenv('IP_TRACKER_TIMEZONE') ?: 'Africa/Kigali');

/**
 * Escape text before placing it in HTML.
 */
function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Return a shared PDO connection.
 *
 * The demo creates its own database, tables and missing columns on first use so
 * the project works without a separate SQL import. Credentials can be
 * overridden with environment variables when needed.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('IP_TRACKER_DB_HOST') ?: '127.0.0.1';
    $port = getenv('IP_TRACKER_DB_PORT') ?: '3306';
    $name = getenv('IP_TRACKER_DB_NAME') ?: 'ip_tracker_lab';
    $user = getenv('IP_TRACKER_DB_USER') ?: 'root';
    $password = getenv('IP_TRACKER_DB_PASS') ?: '';

    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        throw new RuntimeException('The database name contains invalid characters.');
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $server = new PDO(
        "mysql:host={$host};port={$port};charset=utf8mb4",
        $user,
        $password,
        $options
    );
    $server->exec(
        "CREATE DATABASE IF NOT EXISTS `{$name}` "
        . 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        $user,
        $password,
        $options
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS visits (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            browser VARCHAR(80) NOT NULL,
            operating_system VARCHAR(80) NOT NULL,
            device_type VARCHAR(30) NOT NULL,
            user_agent VARCHAR(512) NOT NULL,
            language VARCHAR(80) NOT NULL DEFAULT \'\',
            referrer VARCHAR(512) NOT NULL DEFAULT \'\',
            visited_at DATETIME NOT NULL,
            INDEX visits_visited_at_index (visited_at),
            INDEX visits_ip_index (ip_address)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS settings (
            name VARCHAR(64) NOT NULL PRIMARY KEY,
            value VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    // Add columns introduced after the first version of the demo.
    $columns = $pdo->query('SHOW COLUMNS FROM visits')->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('language', $columns, true)) {
        $pdo->exec(
            "ALTER TABLE visits ADD COLUMN language VARCHAR(80) NOT NULL DEFAULT '' AFTER user_agent"
        );
    }
    if (!in_array('referrer', $columns, true)) {
        $pdo->exec(
            "ALTER TABLE visits ADD COLUMN referrer VARCHAR(512) NOT NULL DEFAULT '' AFTER language"
        );
    }

    return $pdo;
}

/**
 * Return the persistent secret used by the private capture link.
 *
 * The token is stored in MySQL rather than a web-accessible file. It is created
 * once and reused so the copied link keeps working.
 */
function capture_token(): string
{
    static $token = null;

    if (is_string($token)) {
        return $token;
    }

    $pdo = db();
    $select = $pdo->prepare('SELECT value FROM settings WHERE name = :name');
    $select->execute([':name' => 'capture_token']);
    $value = $select->fetchColumn();

    if (!is_string($value) || $value === '') {
        $candidate = bin2hex(random_bytes(32));
        $insert = $pdo->prepare(
            'INSERT INTO settings (name, value) VALUES (:name, :value)
             ON DUPLICATE KEY UPDATE value = value'
        );
        $insert->execute([':name' => 'capture_token', ':value' => $candidate]);
        $select->execute([':name' => 'capture_token']);
        $value = $select->fetchColumn();
    }

    $token = is_string($value) ? $value : '';
    return $token;
}

/**
 * Best-effort local IPv4 address for links opened from a phone on the same Wi-Fi.
 *
 * A UDP "connection" does not send any data; it only asks the operating system
 * which local address would be used to reach the internet.
 */
function lan_ipv4(): ?string
{
    static $resolved = false;
    static $lanIp = null;

    if ($resolved) {
        return $lanIp;
    }
    $resolved = true;

    $candidates = [];

    $socket = @stream_socket_client(
        'udp://8.8.8.8:53',
        $errorCode,
        $errorMessage,
        1,
        STREAM_CLIENT_CONNECT
    );
    if ($socket !== false) {
        $endpoint = stream_socket_get_name($socket, false);
        fclose($socket);
        if (is_string($endpoint) && $endpoint !== '') {
            $colon = strrpos($endpoint, ':');
            $candidates[] = $colon === false ? $endpoint : substr($endpoint, 0, $colon);
        }
    }

    $serverAddress = $_SERVER['SERVER_ADDR'] ?? '';
    if (is_string($serverAddress) && $serverAddress !== '') {
        $candidates[] = $serverAddress;
    }

    $hostname = gethostname();
    if (is_string($hostname) && $hostname !== '') {
        $dnsAddresses = gethostbynamel($hostname);
        if (is_array($dnsAddresses)) {
            $candidates = array_merge($candidates, $dnsAddresses);
        }
    }

    foreach ($candidates as $candidate) {
        if (filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            continue;
        }
        if (str_starts_with($candidate, '127.')
            || str_starts_with($candidate, '169.254.')
            || $candidate === '0.0.0.0'
        ) {
            continue;
        }
        $lanIp = $candidate;
        return $lanIp;
    }

    return null;
}

/**
 * Build the private capture URLs for this computer and, when possible, the LAN.
 *
 * @return array{local: string, lan?: string}
 */
function capture_links(): array
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    $token = capture_token();
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

    $port = '';
    if (preg_match('/:(\d+)$/', $host, $matches) === 1) {
        $port = ':' . $matches[1];
    }

    $links = [
        'local' => $scheme . '://' . $host . $basePath . '/collect.php?key=' . rawurlencode($token),
    ];

    $lanIp = lan_ipv4();
    if ($lanIp !== null) {
        $lanUrl = $scheme . '://' . $lanIp . $port . $basePath
            . '/collect.php?key=' . rawurlencode($token);
        if ($lanUrl !== $links['local']) {
            $links['lan'] = $lanUrl;
        }
    }

    return $links;
}
