<?php
function is_valid_email(string $email): bool {
    if (mb_strlen($email) < 5) return false;
    if (strpos($email, '@') === false) return false;
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function sha512_hex(string $input): string {
    return hash('sha512', $input);
}

function password_matches(string $clientHash, string $storedHash): bool {
    return hash_equals(strtolower($storedHash), strtolower($clientHash));
}

function looks_like_sha512(string $hex): bool {
    return (bool) preg_match('/^[a-f0-9]{128}$/i', $hex);
}

function generate_default_password(int $length = 12): string {

    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $pwd = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $pwd .= $chars[random_int(0, $max)];
    }

    if (!preg_match('/[A-Z]/', $pwd)) $pwd[0] = 'A';
    if (!preg_match('/[a-z]/', $pwd)) $pwd[1] = 'a';
    if (!preg_match('/\d/', $pwd))    $pwd[2] = '7';
    return $pwd;
}

function generate_order_number(): string {
    return 'SHO-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function detect_os(?string $userAgent): string {
    if (!$userAgent) return 'Unknown';
    $ua = $userAgent;
    if (stripos($ua, 'Windows') !== false) return 'Windows';
    if (stripos($ua, 'iPhone')  !== false) return 'iOS';
    if (stripos($ua, 'iPad')    !== false) return 'iOS';
    if (stripos($ua, 'Android') !== false) return 'Android';
    if (stripos($ua, 'Mac OS')  !== false) return 'macOS';
    if (stripos($ua, 'Linux')   !== false) return 'Linux';
    return 'Unknown';
}

function cart_get(): array {
    return $_SESSION['cart'] ?? [];
}
function cart_count(): int {
    return array_sum(cart_get());
}
function cart_set(int $articleId, int $quantity): void {
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    if ($quantity <= 0) {
        unset($_SESSION['cart'][$articleId]);
    } else {
        $_SESSION['cart'][$articleId] = $quantity;
    }
}
function cart_add(int $articleId, int $quantity): void {
    $current = $_SESSION['cart'][$articleId] ?? 0;
    cart_set($articleId, $current + $quantity);
}
function cart_clear(): void {
    $_SESSION['cart'] = [];
}

function quantity_discount_percent(int $quantity): int {
    if ($quantity < 2) return 0;
    return min($quantity, 50);
}

function build_cart_view(PDO $pdo): array {
    $cart = cart_get();
    if (!$cart) return ['items' => [], 'subtotal' => 0.0];

    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM articles WHERE article_id IN ($placeholders)");
    $stmt->execute($ids);
    $articles = $stmt->fetchAll();

    $items = [];
    $subtotal = 0.0;
    foreach ($articles as $a) {
        $qty   = (int) $cart[$a['article_id']];
        $disc  = quantity_discount_percent($qty);
        $unit  = (float) $a['price'];
        $line  = round($unit * $qty * (100 - $disc) / 100, 2);
        $subtotal += $line;
        $items[] = [
            'article_id'       => (int) $a['article_id'],
            'name'             => $a['name'],
            'image_url'        => $a['image_url'],
            'unit_price'       => $unit,
            'quantity'         => $qty,
            'discount_percent' => $disc,
            'line_total'       => $line,
        ];
    }
    return ['items' => $items, 'subtotal' => round($subtotal, 2)];
}

function shipping_methods(): array {
    $dhl = 14.90;
    return [
        'dpd' => ['label' => 'DPD',         'cost' => round($dhl - 12, 2)],
        'dhl' => ['label' => 'DHL',         'cost' => $dhl],
        'exp' => ['label' => 'DHL Express', 'cost' => round($dhl + 21, 2)],
    ];

}

function english_weekday(string $datetime): string {
    $days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
    $ts = strtotime($datetime);
    if (!$ts) return '';
    return $days[(int) date('w', $ts)];
}

function salutation_prefix(string $salutation): string {
    $s = strtolower($salutation);
    if (in_array($s, ['mr','herr','m'], true))  return 'Mr.';
    if (in_array($s, ['mrs','frau','ms','f'], true)) return 'Mrs.';
    return '';
}
