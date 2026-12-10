<?php
// chat.php — asistente IA de Maxop (Chatia · chatbotia.cl).
// El navegador solo habla con este archivo (mismo dominio). La clave de Gemini
// vive en el servidor y NUNCA se envía al navegador.

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex');

$MODELS     = ['gemini-flash-lite-latest', 'gemini-flash-latest', 'gemini-2.5-flash-lite', 'gemini-2.5-flash'];
$PER_MIN    = 8;     // consultas por IP y minuto
$PER_DAY    = 100;   // consultas por IP y día
$GLOBAL_DAY = 1200;  // tope global diario

$WSP = 'https://wa.me/56994329729';

function reply_json($text) { echo json_encode(['reply' => $text], JSON_UNESCAPED_UNICODE); exit; }
function fallback_reply() {
  reply_json('Ahora mismo no puedo responder. Escríbenos por WhatsApp al +56 9 9432 9729 o usa el formulario de Contacto y te ayudamos enseguida.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit(json_encode(['error' => 'method'])); }

// Solo desde el mismo sitio
$host = strtolower(preg_replace(['/^www\./', '/:\d+$/'], '', $_SERVER['HTTP_HOST'] ?? ''));
$src  = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
if ($src !== '') {
  $srcHost = strtolower(preg_replace('/^www\./', '', (string) parse_url($src, PHP_URL_HOST)));
  if ($srcHost === '' || $srcHost !== $host) { http_response_code(403); exit(json_encode(['error' => 'origin'])); }
}

// Límites por IP y global
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$tmp = sys_get_temp_dir(); $now = time(); $today = date('Ymd');
$ipFile = $tmp . '/maxop_chat_' . md5($ip) . '.json';
$stamps = is_file($ipFile) ? json_decode(@file_get_contents($ipFile), true) : [];
if (!is_array($stamps)) $stamps = [];
$min = array_filter($stamps, function ($t) use ($now) { return $t > $now - 60; });
$day = array_filter($stamps, function ($t) use ($now) { return $t > $now - 86400; });
if (count($min) >= $PER_MIN) reply_json('Vas muy rápido 🙂 Espera unos segundos y vuelve a preguntarme.');
if (count($day) >= $PER_DAY) reply_json('Ya hiciste muchas consultas hoy. Para seguir, escríbenos por WhatsApp o usa el formulario de Contacto.');
$gFile = $tmp . '/maxop_chat_global_' . $today . '.txt';
$gCount = is_file($gFile) ? (int) @file_get_contents($gFile) : 0;
if ($gCount >= $GLOBAL_DAY) reply_json('El asistente está muy solicitado ahora. Escríbenos por WhatsApp o usa el formulario de Contacto.');

// Clave: entorno -> fuera de public_html -> secret_config.php
$key = getenv('GEMINI_API_KEY');
if (!$key && is_file(__DIR__ . '/../gemini_api_key.php')) { $key = @include __DIR__ . '/../gemini_api_key.php'; }
if (!$key && is_file(__DIR__ . '/secret_config.php'))     { $key = @include __DIR__ . '/secret_config.php'; }
$key = is_string($key) ? trim($key) : '';
if ($key === '') reply_json('El asistente se está configurando. Mientras tanto, escríbenos por WhatsApp al +56 9 9432 9729.');

// Entrada
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) $in = [];
$message = trim((string) ($in['message'] ?? ''));
$history = is_array($in['history'] ?? null) ? array_slice($in['history'], -8) : [];
if ($message === '' || mb_strlen($message) > 500) { http_response_code(400); exit(json_encode(['error' => 'input'])); }

$stamps[] = $now; $stamps = array_slice($stamps, -300);
@file_put_contents($ipFile, json_encode(array_values($stamps)), LOCK_EX);
@file_put_contents($gFile, (string) ($gCount + 1), LOCK_EX);

$system = @include __DIR__ . '/chat-conocimiento.php';
if (!is_string($system) || $system === '') {
  $system = 'Eres el asistente de Maxop, empresa de ingeniería eléctrica de Linares (Región del Maule, Chile) especializada en proyectos fotovoltaicos para empresas. Responde en español de Chile, breve, y deriva a WhatsApp +56 9 9432 9729 o al formulario de Contacto.';
}

$contents = [];
foreach ($history as $h) {
  $role = (($h['role'] ?? '') === 'model') ? 'model' : 'user';
  $text = mb_substr((string) ($h['text'] ?? ''), 0, 1000);
  if ($text !== '') $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
}
$contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

$body = json_encode([
  'system_instruction' => ['parts' => [['text' => $system]]],
  'contents' => $contents,
  'generationConfig' => ['temperature' => 0.4, 'topP' => 0.9, 'maxOutputTokens' => 600, 'thinkingConfig' => ['thinkingBudget' => 0]],
], JSON_UNESCAPED_UNICODE);

$reply = ''; $lastErr = '';
foreach ($MODELS as $model) {
  $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent');
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $key], CURLOPT_POSTFIELDS => $body, CURLOPT_TIMEOUT => 30]);
  $resp = curl_exec($ch); $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
  if ($resp === false || $code >= 400) {
    $e = json_decode((string) $resp, true);
    $why = $e['error']['details'][0]['reason'] ?? ($e['error']['status'] ?? $err);
    $lastErr = "$model $code $why";
    continue;
  }
  $data = json_decode($resp, true);
  $reply = trim((string) ($data['candidates'][0]['content']['parts'][0]['text'] ?? ''));
  if ($reply !== '') break;
  $lastErr = "$model respuesta vacía";
}
if ($reply === '') {
  @error_log('[maxop-chat] ' . $lastErr);
  // Código técnico (sin la clave) para diagnosticar; el visitante no lo ve.
  echo json_encode(['reply' => 'Ahora mismo no puedo responder. Escríbenos por WhatsApp al +56 9 9432 9729 o usa el formulario de Contacto y te ayudamos enseguida.', 'dbg' => mb_substr($lastErr, 0, 160)], JSON_UNESCAPED_UNICODE);
  exit;
}
reply_json($reply);
