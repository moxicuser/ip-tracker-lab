<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

$visits = [];
$totalVisits = 0;
$uniqueAddresses = 0;
$todayVisits = 0;
$errorMessage = null;
$links = [];
$linkError = null;

try {
    $pdo = db();
    $visits = $pdo->query(
        'SELECT id, ip_address, browser, operating_system, device_type,
                user_agent, language, referrer, visited_at
         FROM visits
         ORDER BY id DESC
         LIMIT 100'
    )->fetchAll();
    $totalVisits = (int) $pdo->query('SELECT COUNT(*) FROM visits')->fetchColumn();
    $uniqueAddresses = (int) $pdo->query(
        'SELECT COUNT(DISTINCT ip_address) FROM visits'
    )->fetchColumn();
    $todayVisits = (int) $pdo->query(
        'SELECT COUNT(*) FROM visits WHERE DATE(visited_at) = CURDATE()'
    )->fetchColumn();
} catch (Throwable $error) {
    error_log('IP Tracker Lab dashboard failed: ' . $error->getMessage());
    $errorMessage = 'The dashboard could not connect to MySQL. Start MySQL in XAMPP, then reload this page.';
}

try {
    $links = capture_links();
} catch (Throwable $error) {
    error_log('IP Tracker Lab dashboard link failed: ' . $error->getMessage());
    $linkError = 'The capture link could not be created.';
}

$primaryLabel = isset($links['lan']) ? 'Phone link' : 'This computer';
$primaryLink = $links['lan'] ?? $links['local'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f4ef">
    <title>Dashboard | IP Tracker Lab</title>
    <style>
        :root {
            color-scheme: light;
            --ink: #141414;
            --muted: #70706a;
            --soft: #9a9a92;
            --line: #e1e1da;
            --paper: #f4f4ef;
            --surface: #ffffff;
            --accent: #315e4d;
            --accent-soft: #e9f0ec;
            --danger: #a33a32;
            --danger-soft: #fbeeec;
            --shadow: 0 18px 50px rgba(20, 20, 20, .07);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--paper);
            color: var(--ink);
            font-family: "Segoe UI", system-ui, -apple-system, BlinkMacSystemFont, Arial, sans-serif;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        ::selection { background: #dce8e2; color: var(--ink); }
        a { color: inherit; }
        .shell {
            width: min(1180px, calc(100% - 40px));
            margin: 0 auto;
        }
        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 24px 0;
            border-bottom: 1px solid var(--line);
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            text-decoration: none;
            font-size: .95rem;
            font-weight: 700;
            letter-spacing: -.01em;
        }
        .brand-mark {
            display: inline-grid;
            place-items: center;
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: var(--ink);
            color: #fff;
            font-size: .68rem;
            font-weight: 800;
            letter-spacing: .04em;
        }
        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 44px;
            padding: 0 18px;
            border: 1px solid var(--ink);
            border-radius: 10px;
            background: var(--ink);
            color: #fff;
            text-decoration: none;
            font: inherit;
            font-size: .88rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform .2s ease, background .2s ease, border-color .2s ease;
        }
        .button:hover { transform: translateY(-1px); background: #000; border-color: #000; }
        .button.secondary {
            background: transparent;
            color: var(--ink);
            border-color: var(--line);
        }
        .button.secondary:hover {
            background: var(--surface);
            border-color: var(--ink);
        }
        .button:focus-visible, a:focus-visible, .copy-button:focus-visible, summary:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 3px;
        }
        .page-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 32px;
            flex-wrap: wrap;
            padding: 56px 0 32px;
        }
        .eyebrow {
            margin: 0 0 14px;
            color: var(--accent);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .16em;
            text-transform: uppercase;
        }
        h1 {
            margin: 0;
            font-size: clamp(2.4rem, 5.5vw, 4.4rem);
            line-height: 1;
            letter-spacing: -.06em;
            font-weight: 750;
        }
        .page-head p {
            max-width: 560px;
            margin: 18px 0 0;
            color: var(--muted);
            font-size: .98rem;
            line-height: 1.7;
        }
        .error {
            margin: 0 0 24px;
            padding: 13px 16px;
            border: 1px solid #e9c2bd;
            border-radius: 10px;
            background: var(--danger-soft);
            color: var(--danger);
            font-size: .9rem;
            font-weight: 600;
        }
        .link-panel {
            margin: 0 0 28px;
            padding: 22px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: var(--surface);
            box-shadow: var(--shadow);
        }
        .link-panel-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }
        .link-panel-label {
            display: block;
            margin-bottom: 4px;
            color: var(--accent);
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .14em;
            text-transform: uppercase;
        }
        .link-panel h2 {
            margin: 0;
            font-size: 1rem;
            letter-spacing: -.02em;
        }
        .link-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 0;
            border-top: 1px solid var(--line);
        }
        .link-row > span {
            flex: 0 0 auto;
            width: 86px;
            color: var(--soft);
            font-size: .68rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .link-row code {
            flex: 1 1 auto;
            min-width: 0;
            overflow: hidden;
            color: var(--muted);
            font-family: Consolas, "Courier New", monospace;
            font-size: .76rem;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .copy-button {
            flex: 0 0 auto;
            padding: 8px 12px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--paper);
            color: var(--ink);
            font: inherit;
            font-size: .76rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .2s ease, border-color .2s ease, color .2s ease;
        }
        .copy-button:hover { background: #ecece6; border-color: var(--soft); }
        .copy-button.copied {
            border-color: #b7d3c5;
            background: var(--accent-soft);
            color: var(--accent);
        }
        .link-error {
            margin: 8px 0 0;
            color: var(--danger);
            font-size: .86rem;
            font-weight: 600;
        }
        .stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            margin: 0 0 28px;
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
        }
        .stat {
            padding: 22px 22px 22px 0;
        }
        .stat + .stat {
            padding-left: 22px;
            border-left: 1px solid var(--line);
        }
        .stat span {
            display: block;
            margin-bottom: 5px;
            color: var(--soft);
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .14em;
            text-transform: uppercase;
        }
        .stat strong {
            font-size: clamp(1.6rem, 3vw, 2.2rem);
            line-height: 1;
            letter-spacing: -.05em;
            font-weight: 750;
        }
        .table-card {
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: var(--surface);
            box-shadow: var(--shadow);
        }
        .table-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 18px 22px;
            border-bottom: 1px solid var(--line);
        }
        .table-head h2 {
            margin: 0;
            font-size: .98rem;
            letter-spacing: -.02em;
        }
        .table-head span {
            color: var(--soft);
            font-size: .78rem;
        }
        .table-wrap { overflow-x: auto; }
        table {
            width: 100%;
            min-width: 900px;
            border-collapse: collapse;
            font-size: .88rem;
        }
        th, td {
            padding: 14px 18px;
            text-align: left;
            border-bottom: 1px solid var(--line);
            white-space: nowrap;
        }
        th {
            background: #fafaf7;
            color: var(--soft);
            font-size: .68rem;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        tbody tr:last-child td { border-bottom: 0; }
        tbody tr { transition: background .16s ease; }
        tbody tr:hover { background: #fbfbf8; }
        .ip {
            font-family: Consolas, "Courier New", monospace;
            font-weight: 700;
            letter-spacing: -.01em;
        }
        .details-cell {
            width: 300px;
            white-space: normal;
        }
        .details summary {
            color: var(--accent);
            font-size: .78rem;
            font-weight: 700;
            cursor: pointer;
        }
        .details summary::marker { color: var(--soft); }
        .details[open] summary { margin-bottom: 10px; }
        .details-list {
            display: grid;
            gap: 8px;
            width: 260px;
            min-width: 0;
            margin: 0;
        }
        .details-list div {
            display: grid;
            grid-template-columns: 90px minmax(0, 1fr);
            gap: 10px;
        }
        .details-list dt {
            padding-top: 2px;
            color: var(--soft);
            font-size: .66rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .details-list dd {
            margin: 0;
            color: var(--muted);
            font-size: .76rem;
            line-height: 1.5;
            word-break: break-word;
        }
        .empty {
            padding: 72px 24px;
            text-align: center;
        }
        .empty strong {
            display: block;
            margin-bottom: 7px;
            font-size: 1rem;
        }
        .empty p {
            max-width: 440px;
            margin: 0 auto 20px;
            color: var(--muted);
            font-size: .9rem;
            line-height: 1.6;
        }
        .footnote {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            padding: 24px 0 38px;
            color: var(--soft);
            font-size: .78rem;
            line-height: 1.6;
        }
        .footnote p { margin: 0; }
        .footnote p + p { text-align: right; }
        @media (max-width: 980px) {
            .shell { width: min(100% - 28px, 1180px); }
            .topbar { padding: 18px 0; }
            .page-head { padding: 42px 0 26px; gap: 20px; }
            .link-panel { padding: 18px; }
            .link-row {
                flex-wrap: wrap;
                gap: 10px;
            }
            .link-row > span { width: auto; }
            .link-row code {
                order: 2;
                flex-basis: 100%;
                overflow: visible;
                text-overflow: clip;
                white-space: normal;
                word-break: break-all;
            }
            .link-row .copy-button { order: 1; }
            .stats { grid-template-columns: 1fr; }
            .stat { padding: 18px 0; }
            .stat + .stat { padding-left: 0; border-left: 0; border-top: 1px solid var(--line); }
            .table-head { align-items: flex-start; flex-direction: column; gap: 4px; }
            .table-wrap { overflow-x: visible; }
            table { display: block; min-width: 0; font-size: .9rem; }
            thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
            tbody, tr { display: block; }
            tbody tr { padding: 16px 20px; border-bottom: 1px solid var(--line); }
            tbody tr:last-child { border-bottom: 0; }
            td {
                display: flex;
                align-items: baseline;
                justify-content: space-between;
                gap: 18px;
                padding: 5px 0;
                border: 0;
                white-space: normal;
                text-align: right;
            }
            td::before {
                content: attr(data-label);
                flex: 0 0 auto;
                color: var(--soft);
                font-size: .68rem;
                font-weight: 800;
                letter-spacing: .12em;
                text-transform: uppercase;
                text-align: left;
            }
            td.ip { font-size: .92rem; }
            td.details-cell { display: block; width: auto; text-align: left; }
            td.details-cell::before { display: block; margin-bottom: 6px; }
            .details-list { width: auto; min-width: 0; margin-top: 6px; }
            .footnote { flex-direction: column; gap: 10px; }
            .footnote p + p { text-align: left; }
        }
        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; }
        }
    </style>
</head>
<body>
<div class="shell">
    <header class="topbar">
        <a class="brand" href="index.php">
            <span class="brand-mark">IP</span>
            <span>IP Tracker Lab</span>
        </a>
        <a class="button" href="index.php">Capture link</a>
    </header>

    <main>
        <section class="page-head">
            <div>
                <p class="eyebrow">Dashboard</p>
                <h1>Visitor records</h1>
                <p>
                    The latest 100 connections recorded by the private capture link.
                    Newest visits appear first.
                </p>
            </div>
        </section>

        <?php if ($errorMessage !== null): ?>
            <div class="error" role="alert"><?= h($errorMessage) ?></div>
        <?php endif; ?>

        <?php if ($linkError !== null): ?>
            <div class="error" role="alert"><?= h($linkError) ?></div>
        <?php endif; ?>

        <section class="link-panel" aria-label="Private capture link">
            <div class="link-panel-head">
                <div>
                    <span class="link-panel-label">Private capture link</span>
                    <h2>Record a device</h2>
                </div>
                <a class="button secondary" href="index.php">Open link page</a>
            </div>

            <?php if ($primaryLink !== null): ?>
                <div class="link-row">
                    <span><?= h($primaryLabel) ?></span>
                    <code id="dash-primary-link"><?= h($primaryLink) ?></code>
                    <button class="copy-button" type="button" data-copy="dash-primary-link">Copy</button>
                </div>

                <?php if (isset($links['lan'], $links['local'])): ?>
                    <div class="link-row">
                        <span>This computer</span>
                        <code id="dash-local-link"><?= h($links['local']) ?></code>
                        <button class="copy-button" type="button" data-copy="dash-local-link">Copy</button>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <p class="link-error">The capture link is not available.</p>
            <?php endif; ?>
        </section>

        <section class="stats" aria-label="Record summary">
            <div class="stat">
                <span>Total records</span>
                <strong><?= h((string) $totalVisits) ?></strong>
            </div>
            <div class="stat">
                <span>Unique addresses</span>
                <strong><?= h((string) $uniqueAddresses) ?></strong>
            </div>
            <div class="stat">
                <span>Recorded today</span>
                <strong><?= h((string) $todayVisits) ?></strong>
            </div>
        </section>

        <section class="table-card">
            <div class="table-head">
                <h2>Latest visits</h2>
                <span>Up to 100 rows</span>
            </div>

            <?php if ($errorMessage !== null): ?>
                <div class="empty">
                    <strong>No records to show</strong>
                    <p>The database connection is not available. Start MySQL in XAMPP and reload this page.</p>
                    <a class="button secondary" href="dashboard.php">Try again</a>
                </div>
            <?php elseif ($visits === []): ?>
                <div class="empty">
                    <strong>No captures yet</strong>
                    <p>
                        Open the private capture link on a device you control, then reload
                        this dashboard to see the connection record.
                    </p>
                    <a class="button" href="index.php">Open the link page</a>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                        <tr>
                            <th scope="col">IP address</th>
                            <th scope="col">Browser</th>
                            <th scope="col">Operating system</th>
                            <th scope="col">Device</th>
                            <th scope="col">Date</th>
                            <th scope="col">Time</th>
                            <th scope="col">More</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($visits as $visit): ?>
                            <?php $timestamp = strtotime((string) $visit['visited_at']); ?>
                            <tr>
                                <td class="ip" data-label="IP address"><?= h((string) $visit['ip_address']) ?></td>
                                <td data-label="Browser"><?= h((string) $visit['browser']) ?></td>
                                <td data-label="Operating system"><?= h((string) $visit['operating_system']) ?></td>
                                <td data-label="Device"><?= h((string) $visit['device_type']) ?></td>
                                <td data-label="Date"><?= h($timestamp !== false ? date('d/m/Y', $timestamp) : 'Unknown') ?></td>
                                <td data-label="Time"><?= h($timestamp !== false ? date('H:i', $timestamp) : 'Unknown') ?></td>
                                <td class="details-cell" data-label="More">
                                    <details class="details">
                                        <summary>View</summary>
                                        <dl class="details-list">
                                            <div>
                                                <dt>Language</dt>
                                                <dd><?= h((string) ($visit['language'] !== '' ? $visit['language'] : 'Unknown')) ?></dd>
                                            </div>
                                            <div>
                                                <dt>Referrer</dt>
                                                <dd><?= h((string) ($visit['referrer'] !== '' ? $visit['referrer'] : 'Direct')) ?></dd>
                                            </div>
                                            <div>
                                                <dt>User agent</dt>
                                                <dd><?= h((string) $visit['user_agent']) ?></dd>
                                            </div>
                                        </dl>
                                    </details>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="footnote">
        <p>IP address, browser and operating system are approximate.</p>
        <p>Keep the capture link private and do not expose this dashboard publicly.</p>
    </footer>
</div>
<script>
document.querySelectorAll('[data-copy]').forEach(function (button) {
    button.addEventListener('click', function () {
        var target = document.getElementById(button.getAttribute('data-copy'));
        if (!target) {
            return;
        }

        var text = target.textContent.trim();
        var original = button.textContent;
        var done = function () {
            button.textContent = 'Copied';
            button.classList.add('copied');
            window.setTimeout(function () {
                button.textContent = original;
                button.classList.remove('copied');
            }, 1600);
        };
        var fallback = function () {
            var area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            try {
                document.execCommand('copy');
                done();
            } catch (error) {}
            document.body.removeChild(area);
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done).catch(fallback);
        } else {
            fallback();
        }
    });
});
</script>
</body>
</html>
