<?php
declare(strict_types=1);

require dirname(__DIR__, 3) . '/src/diagnostico.php';

function escapeDiagnostic(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$scenarios = diagnosticScenarios();
$selection = $_GET['caso'] ?? '';
$scenario = is_string($selection) && isset($scenarios[$selection]) ? $selection : 'sin-entrega';
$result = diagnosticResult($scenario);
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>04 · Diagnóstico de webhooks</title>
  <link rel="stylesheet" href="/lab.css">
</head>
<body><main>
<a href="/">Todos los ejemplos</a>
<p class="eyebrow">Ejercicio 04 · Simulación sin conexión</p>
<h1>Stripe cobró, pero el pedido sigue pendiente</h1>
<p>Elige una incidencia para ver qué señales buscar y en qué orden. Todo es ficticio: no se llama a Stripe, no hay credenciales y no se modifica ningún pedido real.</p>
<form action="/ejemplos/diagnostico/" method="get" class="panel">
  <label for="caso">Escenario</label>
  <select id="caso" name="caso">
    <?php foreach ($scenarios as $key => [$title]): ?>
      <option value="<?= escapeDiagnostic($key) ?>" <?= $key === $scenario ? 'selected' : '' ?>><?= escapeDiagnostic($title) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit">Ver diagnóstico</button>
</form>
<div class="grid">
  <section class="card"><h2>Estado en Stripe</h2><p><strong>Pago confirmado</strong> (<code><?= escapeDiagnostic($result['provider']) ?></code>).</p></section>
  <section class="card"><h2>Estado en mi tienda</h2><p><strong><?= $result['order'] === 'paid' ? 'Pagado' : 'Pendiente' ?></strong>. Preparaciones del pedido: <?= $result['prepared'] ?>.</p></section>
</div>
<section class="panel">
  <h2>Historial de entregas simulado</h2>
  <?php if ($result['history'] === []): ?>
    <p>No hay registro de entrada en el endpoint local. Todavía no sabemos el motivo.</p>
  <?php else: ?>
    <ol>
      <?php foreach ($result['history'] as [$code, $message]): ?>
        <li><code>HTTP <?= $code ?></code> · <?= escapeDiagnostic($message) ?></li>
      <?php endforeach; ?>
    </ol>
  <?php endif; ?>
  <h2>Qué comprobaría</h2>
  <p><?= escapeDiagnostic($scenarios[$scenario][1]) ?></p>
  <p>En una incidencia real, compara la referencia del pedido y el ID de la sesión de Checkout antes de corregir nada. No cobres otra vez para reconciliar un pago existente.</p>
</section>
</main></body></html>
