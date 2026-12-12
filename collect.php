<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

/**
 * Return an empty page so opening a capture link shows nothing.
 */
function blank_response(int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="robots" content="noindex,nofollow"><title></title></head>'
        . '<body></body></html>';
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');
    blank_response(405);
}

$submittedKey = isset($_GET['key']) ? (string) $_GET['key'] : '';

try {
    $expectedKey = capture_token();
} catch (Throwable $error) {
    error_log('IP Tracker Lab token lookup failed: ' . $error->getMessage());
    blank_response(500);
}

if ($submittedKey === '' || $expectedKey === '' || !hash_equals($expectedKey, $submittedKey)) {
    blank_response(404);
}

/**
 * Turn the User-Agent header into a short browser label.
 */
function detectBrowser(string $userAgent): string
{
    if (stripos($userAgent, 'Edg/') !== false || stripos($userAgent, 'Edge/') !== false) {
        return 'Microsoft Edge';
    }
    if (stripos($userAgent, 'OPR/') !== false || stripos($userAgent, 'Opera') !== false) {
        return 'Opera';
    }
    if (stripos($userAgent, 'Chrome/') !== false && stripos($userAgent, 'Chromium') === false) {
        return 'Chrome';
    }
    if (stripos($userAgent, 'Firefox/') !== false) {
        return 'Firefox';
    }
    if (stripos($userAgent, 'Safari/') !== false && stripos($userAgent, 'Chrome') === false) {
        return 'Safari';
    }
    if (stripos($userAgent, 'MSIE') !== false || stripos($userAgent, 'Trident/') !== false) {
        return 'Internet Explorer';
    }

    return 'Other';
}

/**
 * Turn the User-Agent header into a short operating-system label.
 */
function detectOperatingSystem(string $userAgent): string
{
    if (stripos($userAgent, 'Android') !== false) {
        return 'Android';
    }
    if (
        stripos($userAgent, 'iPhone') !== false
        || stripos($userAgent, 'iPad') !== false
        || stripos($userAgent, 'iPod') !== false
    ) {
        return 'iOS / iPadOS';
    }
    if (stripos($userAgent, 'Windows NT 10.0') !== false) {
        return 'Windows 10 / 11';
    }
    if (stripos($userAgent, 'Windows NT 6.3') !== false) {
        return 'Windows 8.1';
    }
    if (stripos($userAgent, 'Windows NT 6.2') !== false) {
        return 'Windows 8';
    }
    if (stripos($userAgent, 'Windows NT 6.1') !== false) {
        return 'Windows 7';
    }
    if (stripos($userAgent, 'Windows') !== false) {
        return 'Windows';
    }
    if (stripos($userAgent, 'Mac OS X') !== false) {
        return 'macOS';
    }
    if (stripos($userAgent, 'Linux') !== false) {
        return 'Linux';
    }

    return 'Other';
}

/**
 * Classify the device from the User-Agent header.
 */
function detectDeviceType(string $userAgent): string
{
    if (preg_match('/bot|crawl|spider|slurp/i', $userAgent) === 1) {
        return 'Bot';
    }
    if (stripos($userAgent, 'iPad') !== false || stripos($userAgent, 'Tablet') !== false) {
        return 'Tablet';
    }
    if (
        stripos($userAgent, 'Android') !== false
        && stripos($userAgent, 'Mobile') === false
    ) {
        return 'Tablet';
    }
    if (
        stripos($userAgent, 'Mobile') !== false
        || stripos($userAgent, 'iPhone') !== false
        || stripos($userAgent, 'iPod') !== false
        || stripos($userAgent, 'Android') !== false
    ) {
        return 'Mobile';
    }

    return 'Desktop';
}

$remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$ipAddress = filter_var($remoteAddress, FILTER_VALIDATE_IP) !== false
    ? $remoteAddress
    : 'Unknown';
$userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'), 0, 512);
$language = substr((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 0, 80);
$referrer = substr((string) ($_SERVER['HTTP_REFERER'] ?? ''), 0, 512);
$browser = detectBrowser($userAgent);
$operatingSystem = detectOperatingSystem($userAgent);
$deviceType = detectDeviceType($userAgent);

try {
    $statement = db()->prepare(
        'INSERT INTO visits
            (ip_address, browser, operating_system, device_type, user_agent, language, referrer, visited_at)
         VALUES
            (:ip_address, :browser, :operating_system, :device_type, :user_agent, :language, :referrer, :visited_at)'
    );
    $statement->execute([
        ':ip_address' => $ipAddress,
        ':browser' => $browser,
        ':operating_system' => $operatingSystem,
        ':device_type' => $deviceType,
        ':user_agent' => $userAgent,
        ':language' => $language,
        ':referrer' => $referrer,
        ':visited_at' => date('Y-m-d H:i:s'),
    ]);
} catch (Throwable $error) {
    error_log('IP Tracker Lab insert failed: ' . $error->getMessage());
    blank_response(500);
}

blank_response(200);
