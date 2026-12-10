<?php
// activar-asistente.php — pegar UNA vez la clave de Gemini del asistente.
// La clave se valida con Google y se guarda en el servidor (fuera de public_html
// si se puede). Nunca se muestra ni se envía al navegador. Una vez puesta, no se
// puede cambiar desde aquí.
header('X-Robots-Tag: noindex, nofollow');
$OUT = __DIR__ . '/../gemini_api_key.php'; $IN = __DIR__ . '/secret_config.php';
function leer($f) { if (!is_file($f)) return ''; $v = @include $f; return is_string($v) ? trim($v) : ''; }
$lista = (leer($OUT) !== '' || leer($IN) !== '');
$msg = ''; $tono = '';
if (!$lista && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
  $k = trim((string) ($_POST['clave'] ?? ''));
  if (strlen($k) < 20 || !preg_match('/^[A-Za-z0-9._-]+$/', $k)) { $msg = 'Esa clave no parece válida. Revísala.'; $tono = 'mal'; }
  else {
    $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models');
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['x-goog-api-key: ' . $k]]);
    $r = curl_exec($ch); $c = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($r === false || $c !== 200) { $msg = 'Google no aceptó esa clave. Revisa que esté copiada completa.'; $tono = 'mal'; }
    else {
      $php = "<?php return '" . str_replace("'", "\\'", $k) . "';\n";
      if (@file_put_contents($OUT, $php) !== false || @file_put_contents($IN, $php) !== false) { $lista = true; $msg = '¡Listo! El asistente ya está activo.'; $tono = 'ok'; }
      else { $msg = 'La clave es válida pero el servidor no dejó guardarla (permisos).'; $tono = 'mal'; }
    }
  }
}
?><!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow"><title>Activar asistente · Maxop</title>
<style>
*{box-sizing:border-box;margin:0}body{font-family:system-ui,-apple-system,'Segoe UI',sans-serif;background:#f6f7f6;color:#141414;min-height:100vh;display:grid;place-items:center;padding:24px;line-height:1.55}
.box{width:100%;max-width:460px;background:#fff;border:1px solid #e4e4e4;border-radius:16px;padding:30px;box-shadow:0 12px 32px -20px rgba(13,74,48,.25)}
h1{font-size:1.3rem;font-weight:600;margin-bottom:6px}p{color:#626262;font-size:.93rem;margin-bottom:16px}a{color:#008a24}
input{width:100%;padding:12px;border:1px solid #e4e4e4;border-radius:10px;font:inherit}input:focus{outline:2px solid #00a82d;border-color:transparent}
button{width:100%;margin-top:12px;padding:12px;border:0;border-radius:999px;background:#f2622e;color:#fff;font-weight:600;font-size:1rem;cursor:pointer}
.msg{margin-top:14px;padding:11px 13px;border-radius:10px;font-size:.9rem}.ok{background:#ebf8ee;color:#0d4a30}.mal{background:#fdecE5;color:#8a2c0c}
</style></head><body><main class="box">
<h1>Asistente de Maxop</h1>
<?php if ($lista): ?>
  <div class="msg ok">✅ El asistente está activo. La clave está guardada en el servidor y no se puede ver ni cambiar desde aquí.</div>
<?php else: ?>
  <p>Pega la clave de Gemini (empieza por <strong>AIza</strong> o <strong>AQ.</strong>). Se crea gratis en <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">aistudio.google.com/apikey</a>.</p>
  <form method="post" autocomplete="off"><input name="clave" type="password" placeholder="AIza..." required><button type="submit">Activar asistente</button></form>
<?php endif; ?>
<?php if ($msg): ?><div class="msg <?= $tono ?>"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
</main></body></html>
