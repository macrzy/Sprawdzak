<?php
// Wspolny stan listy zakupow. Dane leza w pliku .php zaczynajacym sie od exit, wiec nie da sie ich otworzyc w przegladarce.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-LiteSpeed-Cache-Control: no-cache');
header('X-Robots-Tag: noindex');
const GLOWA = "<?php exit; ?>\n";
function koniec($kod, $d) { http_response_code($kod); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
function pokaz($s) { return ['done' => (object)$s['done'], 'extra' => $s['extra']]; }
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$ops = [];
if ($post) {
  if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) koniec(415, ['blad' => 'typ']);
  $we = json_decode((string)file_get_contents('php://input', false, null, 0, 60000), true);
  if (!is_array($we) || !isset($we['ops']) || !is_array($we['ops']) || count($we['ops']) > 300) koniec(400, ['blad' => 'dane']);
  $ops = $we['ops'];
}
$f = @fopen(__DIR__ . '/lista-8070c13678-dane.php', 'c+');
if (!$f || !flock($f, LOCK_EX)) koniec(500, ['blad' => 'zapis']);
$s = json_decode(substr((string)stream_get_contents($f), strlen(GLOWA)), true);
if (!is_array($s)) $s = ['done' => [], 'extra' => []];
foreach ($ops as $o) {
  if (!is_array($o)) continue;
  $op = $o['op'] ?? ''; $k = $o['k'] ?? '';
  if ($op === 'reset') { $s['done'] = []; continue; }
  if (!is_string($k) || !preg_match('/^[a-z][a-z0-9]{0,39}$/D', $k)) continue;
  if ($op === 'done') { if (!empty($o['v'])) { if (count($s['done']) < 400) $s['done'][$k] = true; } else unset($s['done'][$k]); }
  if ($op === 'del') { $s['extra'] = array_values(array_filter($s['extra'], function ($x) use ($k) { return $x['k'] !== $k; })); unset($s['done'][$k]); }
  if ($op === 'add' && is_string($o['t'] ?? null) && count($s['extra']) < 150 && !in_array($k, array_column($s['extra'], 'k'), true)) {
    $t = trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $o['t']));
    if (preg_match('/^.{1,80}/us', $t, $m)) $s['extra'][] = ['k' => $k, 't' => $m[0]];
  }
}
if ($post) { $d = GLOWA . json_encode($s, JSON_UNESCAPED_UNICODE); rewind($f); if (fwrite($f, $d) !== strlen($d)) koniec(500, ['blad' => 'zapis']); ftruncate($f, strlen($d)); fflush($f); }
flock($f, LOCK_UN); fclose($f);
koniec(200, pokaz($s));
