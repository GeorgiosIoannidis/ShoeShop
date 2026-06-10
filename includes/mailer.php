<?php
function send_email(string $to, string $subject, string $htmlBody, string $textBody = ''): bool {

    $dir = __DIR__ . '/../mails';
    if (!is_dir($dir)) @mkdir($dir, 0777, true);

    [$usec, $sec] = explode(' ', microtime());
    $stampPart = date('Ymd_His', (int) $sec) . substr($usec, 1, 4);
    $filename = $dir . '/' . $stampPart . '_' . preg_replace('/[^a-zA-Z0-9_.-]/', '_', $to) . '.html';
    $stamp = date('Y-m-d H:i:s');
    $headerBox = '<!doctype html><html><head><meta charset="utf-8"><title>'
        . htmlspecialchars($subject) . '</title>'
        . '<style>body{font-family:Arial,sans-serif;background:#f4f5f7;padding:24px;}'
        . '.env{background:#fff;border:1px solid #ddd;border-radius:6px;padding:14px;margin-bottom:14px;font-size:13px;color:#555}'
        . '.body{background:#fff;border:1px solid #ddd;border-radius:6px;padding:24px}</style></head><body>'
        . '<div class="env"><b>To:</b> ' . htmlspecialchars($to)
        . '<br><b>Subject:</b> ' . htmlspecialchars($subject)
        . '<br><b>Sent (simulated):</b> ' . $stamp . '</div>'
        . '<div class="body">' . $htmlBody . '</div></body></html>';
    file_put_contents($filename, $headerBox);
    return true;
}
