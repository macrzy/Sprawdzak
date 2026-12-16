<?php
header('Content-Type: application/json; charset=utf-8');
function koniec($kod, $ok, $etap = '') { http_response_code($kod); echo json_encode(['ok' => $ok, 'etap' => $etap]); exit; }
function pole($n, $max) { $v = isset($_POST[$n]) && is_string($_POST[$n]) ? $_POST[$n] : ''; return substr(trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v)), 0, $max); }

$plik = __DIR__ . '/ustawienia.php';
if (!is_file($plik)) koniec(500, false, 'brak-pliku-ustawienia');
if (function_exists("opcache_invalidate")) @opcache_invalidate($plik, true);
$u = require $plik;
if (!is_array($u) || strpos($u['serwer'] . $u['skrzynka'] . $u['haslo'], 'XXXXXX') !== false || strpos($u['skrzynka'], 'twojadomena') !== false || strpos($u['haslo'], 'TU-HASLO') === 0) koniec(500, false, 'uzupelnij-ustawienia');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') koniec(405, false, 'skrypt-gotowy-v4');
if (pole('js', 1) !== '1') koniec(400, false, 'odswiez-strone'); // boty nie uruchamiaja skryptu strony

$typ = pole('typ', 1) === 's' ? 'Wyszukiwanie samochodu' : 'Oględziny';
$co = pole('url', 600); $gdzie = pole('city', 200); $kiedy = pole('when', 200);
$tel = pole('phone', 40); $mail = pole('mail', 150);
if ($co === '' || strlen(preg_replace('/\D/', '', $tel)) < 9) koniec(400, false, 'dane');

$tresc = "Nowe zgłoszenie ze strony\n\nRodzaj: $typ\n"
  . ($typ === 'Oględziny' ? "Ogłoszenie: $co\nLokalizacja: $gdzie\n" : "Szukany samochód: $co\nBudżet: $gdzie\n")
  . "Termin: " . ($kiedy ?: 'nie podano') . "\n\nTelefon: $tel\nE-mail: " . ($mail ?: 'nie podano') . "\n";
$domena = substr(strrchr($u['skrzynka'], '@'), 1);
$list = "Date: " . date('r') . "\r\nMessage-ID: <" . bin2hex(random_bytes(12)) . "@$domena>\r\n"
  . "From: Sprawdzak <{$u['skrzynka']}>\r\nTo: <{$u['do']}>\r\n"
  . (filter_var($mail, FILTER_VALIDATE_EMAIL) ? "Reply-To: <$mail>\r\n" : '')
  . "Subject: =?UTF-8?B?" . base64_encode("Zgłoszenie: $typ, tel. $tel") . "?=\r\n"
  . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
  . chunk_split(base64_encode($tresc));

$s = @stream_socket_client("ssl://{$u['serwer']}:{$u['port']}", $nr, $opis, 12);
if (!$s) { error_log("Sprawdzak SMTP: polaczenie $nr $opis"); koniec(502, false, 'polaczenie'); }
stream_set_timeout($s, 15);
function krok($s, $cmd, $kod, $etap) {
  if ($cmd !== null) fwrite($s, $cmd . "\r\n");
  $o = '';
  while (($l = fgets($s, 1024)) !== false) { $o = $l; if (strlen($l) < 4 || $l[3] !== '-') break; }
  if (substr($o, 0, 3) !== (string)$kod) { error_log("Sprawdzak SMTP: $etap " . trim($o)); @fwrite($s, "QUIT\r\n"); koniec(502, false, $etap); }
}
krok($s, null, 220, 'polaczenie');
krok($s, "EHLO $domena", 250, 'powitanie');
krok($s, 'AUTH LOGIN', 334, 'logowanie');
krok($s, base64_encode($u['skrzynka']), 334, 'logowanie');
krok($s, base64_encode($u['haslo']), 235, 'logowanie');
krok($s, "MAIL FROM:<{$u['skrzynka']}>", 250, 'nadawca');
krok($s, "RCPT TO:<{$u['do']}>", 250, 'odbiorca');
if ($u['do'] !== $u['skrzynka']) krok($s, "RCPT TO:<{$u['skrzynka']}>", 250, 'kopia'); // kopia zostaje w skrzynce na serwerze
krok($s, 'DATA', 354, 'tresc');
krok($s, $list . "\r\n.", 250, 'tresc');
fwrite($s, "QUIT\r\n"); fclose($s);
koniec(200, true, 'wyslano-v4');
