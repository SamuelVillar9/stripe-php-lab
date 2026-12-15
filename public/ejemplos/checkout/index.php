<?php
declare(strict_types=1);
require dirname(__DIR__, 3) . '/src/lab.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$error = '';
$keyReady = preg_match('/^sk_test_[A-Za-z0-9_]+$/D', (string)getenv('STRIPE_SECRET_KEY')) === 1;
$webhookReady = strlen((string)getenv('STRIPE_WEBHOOK_SECRET')) > 6 && str_starts_with((string)getenv('STRIPE_WEBHOOK_SECRET'), 'whsec_');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        exit('Formulario no válido.');
    }
    if (!$keyReady || !$webhookReady) {
        http_response_code(503);
        exit('Configura ambas credenciales de prueba según el README.');
    }
    try {
        $id = bin2hex(random_bytes(16));
        $db = labDb();
        $s = checkout((string)getenv('STRIPE_SECRET_KEY'), $id);
        $db->prepare('INSERT INTO orders (id, stripe_session) VALUES (?, ?)')->execute([$id, $s['id']]);
        $_SESSION['order'] = $id;
        header('Location: ' . $s['url'], true, 303);
        exit;
    } catch (RuntimeException $e) {
        $error = $e instanceof PDOException ? 'No se pudo guardar el pedido local.' : $e->getMessage();
    } catch (Throwable $e) {
        $error = 'No se pudo iniciar el checkout. Comprueba PHP y la configuración del sandbox.';
    }
}
$order = $_SESSION['order'] ?? null;
$paid = false;
if (is_string($order)) {
    $stmt = labDb()->prepare('SELECT paid FROM orders WHERE id = ?');
    $stmt->execute([$order]);
    $paid = (int)$stmt->fetchColumn() === 1;
}
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laboratorio Stripe en PHP</title>
<style>body{background:#f5f6fb;color:#17233b;font:17px/1.55 system-ui;margin:0}main{max-width:38rem;margin:3rem auto;padding:1.75rem;background:white;border-radius:1rem}button{background:#3425a2;color:white;border:0;border-radius:.45rem;padding:.7rem 1rem;font:inherit}button:disabled{opacity:.55}code{overflow-wrap:anywhere}a{color:#3425a2}</style>
<main><p><a href="/">Todos los ejemplos</a></p><p><strong>Solo pruebas · Sin dinero real</strong></p><h1>De Checkout al webhook</h1>
<p>Una camiseta ficticia de 12 €. El servidor crea la sesión de Stripe por HTTP desde PHP.</p>
<?php if (!$keyReady || !$webhookReady): ?><p>Falta configurar la clave secreta de prueba o el secreto local del webhook. Sigue el README.</p><?php endif ?>
<?php if ($error !== ''): ?><p role="alert"><?= h($error) ?></p><?php endif ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><button <?= !$keyReady || !$webhookReady ? 'disabled' : '' ?>>Abrir Checkout de prueba</button></form>
<?php if (is_string($order)): ?>
<h2>Último pedido</h2><p><code><?= h($order) ?></code></p>
<p><strong><?= $paid ? 'Pagado · webhook verificado' : 'Pendiente · esperando confirmación' ?></strong></p>
<p>Volver de Stripe no cambia el estado. <a href="/ejemplos/checkout/">Actualizar estado</a>.</p>
<?php endif ?>
</main></html>
