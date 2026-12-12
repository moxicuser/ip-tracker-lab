<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

$links = [];
$linkError = null;

try {
    $links = capture_links();
} catch (Throwable $error) {
    error_log('IP Tracker Lab link generation failed: ' . $error->getMessage());
    $linkError = 'The capture link could not be created. Start MySQL in XAMPP, then reload this page.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f4f4ef">
    <title>IP Tracker Lab</title>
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
        html { scroll-behavior: smooth; }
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
        .nav-link {
            color: var(--muted);
            text-decoration: none;
            font-size: .9rem;
            font-weight: 600;
            transition: color .2s ease;
        }
        .nav-link:hover { color: var(--ink); }
        .alert {
            margin: 24px 0 0;
            padding: 13px 16px;
            border: 1px solid #e9c2bd;
            border-radius: 10px;
            background: var(--danger-soft);
            color: var(--danger);
            font-size: .9rem;
            font-weight: 600;
        }
        .hero {
            display: grid;
            grid-template-columns: minmax(0, 1.18fr) minmax(320px, .82fr);
            gap: 56px;
            align-items: center;
            padding: 72px 0 64px;
        }
        .eyebrow {
            margin: 0 0 18px;
            color: var(--accent);
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .16em;
            text-transform: uppercase;
        }
        h1 {
            margin: 0;
            max-width: 760px;
            font-size: clamp(2.65rem, 7vw, 5.4rem);
            line-height: .98;
            letter-spacing: -.065em;
            font-weight: 750;
        }
        .lede {
            max-width: 560px;
            margin: 26px 0 0;
            color: var(--muted);
            font-size: clamp(1rem, 1.6vw, 1.16rem);
            line-height: 1.7;
        }
        .hero-actions {
            display: flex;
            align-items: center;
            gap: 22px;
            flex-wrap: wrap;
            margin-top: 32px;
        }
        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 46px;
            padding: 0 20px;
            border: 1px solid var(--ink);
            border-radius: 10px;
            background: var(--ink);
            color: #fff;
            text-decoration: none;
            font: inherit;
            font-size: .9rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform .2s ease, background .2s ease, border-color .2s ease;
        }
        .button:hover { transform: translateY(-1px); background: #000; border-color: #000; }
        .button:focus-visible, .text-link:focus-visible, .nav-link:focus-visible, .copy-button:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 3px;
        }
        .text-link {
            color: var(--muted);
            text-decoration: none;
            font-size: .9rem;
            font-weight: 600;
            border-bottom: 1px solid transparent;
            transition: color .2s ease, border-color .2s ease;
        }
        .text-link:hover { color: var(--ink); border-color: var(--ink); }
        .preview {
            position: relative;
            overflow: hidden;
            padding: 24px;
            border-radius: 18px;
            background: #151515;
            color: #fff;
            box-shadow: var(--shadow);
        }
        .preview::after {
            content: "";
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.035) 1px, transparent 1px);
            background-size: 28px 28px;
            pointer-events: none;
        }
        .preview > * { position: relative; z-index: 1; }
        .preview-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }
        .preview-head span:first-child {
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: #b9b9b3;
        }
        .status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #d8d8d1;
            font-size: .72rem;
            font-weight: 600;
        }
        .status::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: #7fb199;
        }
        .link-block {
            padding: 14px 0;
            border-top: 1px solid rgba(255,255,255,.1);
        }
        .link-block:first-of-type { padding-top: 0; border-top: 0; }
        .link-label {
            display: block;
            margin-bottom: 7px;
            color: #8e8e88;
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .link-value {
            display: block;
            color: #ecece7;
            font-family: Consolas, "Courier New", monospace;
            font-size: .74rem;
            line-height: 1.55;
            word-break: break-all;
            white-space: normal;
        }
        .copy-button {
            margin-top: 10px;
            padding: 7px 12px;
            border: 1px solid rgba(255,255,255,.22);
            border-radius: 8px;
            background: rgba(255,255,255,.06);
            color: #fff;
            font: inherit;
            font-size: .76rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .2s ease, border-color .2s ease, color .2s ease;
        }
        .copy-button:hover { background: rgba(255,255,255,.12); }
        .copy-button.copied { border-color: #7fb199; color: #b9d9c8; }
        .preview-note {
            margin: 16px 0 0;
            padding-top: 14px;
            border-top: 1px solid rgba(255,255,255,.1);
            color: #9d9d97;
            font-size: .76rem;
            line-height: 1.6;
        }
        .principles {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0;
            margin: 0 0 28px;
            border-top: 1px solid var(--line);
            border-bottom: 1px solid var(--line);
        }
        .principle {
            padding: 26px 26px 26px 0;
        }
        .principle + .principle {
            padding-left: 26px;
            border-left: 1px solid var(--line);
        }
        .principle span {
            display: block;
            margin-bottom: 8px;
            color: var(--soft);
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .14em;
            text-transform: uppercase;
        }
        .principle strong {
            display: block;
            margin-bottom: 5px;
            font-size: .92rem;
        }
        .principle p {
            margin: 0;
            color: var(--muted);
            font-size: .82rem;
            line-height: 1.6;
        }
        .footer {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            padding: 26px 0 38px;
            color: var(--soft);
            font-size: .78rem;
            line-height: 1.6;
        }
        .footer p { margin: 0; }
        .footer p + p { text-align: right; }
        @media (max-width: 900px) {
            .hero { grid-template-columns: 1fr; gap: 38px; padding: 54px 0 48px; }
            .preview { max-width: 560px; }
            .principles { grid-template-columns: 1fr; }
            .principle { padding: 22px 0; }
            .principle + .principle { padding-left: 0; border-left: 0; border-top: 1px solid var(--line); }
        }
        @media (max-width: 560px) {
            .shell { width: min(100% - 28px, 1180px); }
            .topbar { padding: 18px 0; }
            h1 { font-size: clamp(2.5rem, 14vw, 3.6rem); }
            .hero { padding-top: 42px; }
            .preview { padding: 20px; }
            .footer { flex-direction: column; gap: 10px; }
            .footer p + p { text-align: left; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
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
        <a class="nav-link" href="dashboard.php">View dashboard</a>
    </header>

    <main>
        <?php if ($linkError !== null): ?>
            <div class="alert" role="alert"><?= h($linkError) ?></div>
        <?php endif; ?>

        <section class="hero">
            <div>
                <p class="eyebrow">Private capture link</p>
                <h1>One link. One connection record.</h1>
                <p class="lede">
                    Open the private link on a device you control. The server records the IP
                    address, browser, operating system, device and time it receives, then returns
                    a blank page. The visit appears on the dashboard.
                </p>
                <div class="hero-actions">
                    <a class="button" href="dashboard.php">Open dashboard</a>
                    <a class="text-link" href="#how">How it works</a>
                </div>
            </div>

            <aside class="preview" aria-label="Private capture links">
                <div class="preview-head">
                    <span>Private capture link</span>
                    <span class="status">Ready</span>
                </div>

                <?php if ($links !== []): ?>
                    <div class="link-block">
                        <span class="link-label">This computer</span>
                        <code class="link-value" id="local-link"><?= h($links['local']) ?></code>
                        <button class="copy-button" type="button" data-copy="local-link">Copy link</button>
                    </div>

                    <?php if (isset($links['lan'])): ?>
                        <div class="link-block">
                            <span class="link-label">Phone / same Wi-Fi</span>
                            <code class="link-value" id="lan-link"><?= h($links['lan']) ?></code>
                            <button class="copy-button" type="button" data-copy="lan-link">Copy phone link</button>
                        </div>
                    <?php endif; ?>

                    <p class="preview-note">
                        Opening a link records one visit and leaves the page blank.
                        Keep the link private.
                    </p>
                <?php else: ?>
                    <p class="preview-note">
                        The link will appear here after MySQL is running.
                    </p>
                <?php endif; ?>
            </aside>
        </section>

        <section class="principles" id="how" aria-label="How the capture link works">
            <div class="principle">
                <span>01</span>
                <strong>Copy the link</strong>
                <p>Use the phone link when the device is on the same Wi-Fi network.</p>
            </div>
            <div class="principle">
                <span>02</span>
                <strong>Open it once</strong>
                <p>The request is saved and the browser shows a blank page.</p>
            </div>
            <div class="principle">
                <span>03</span>
                <strong>Check the dashboard</strong>
                <p>Review the IP address, browser, operating system, device and time.</p>
            </div>
        </section>
    </main>

    <footer class="footer">
        <p>IP Tracker Lab is a local XAMPP demonstration.</p>
        <p>Records stay in your local MySQL database.</p>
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
