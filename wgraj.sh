#!/usr/bin/env bash
# Wgrywa katalog strona/ na hosting przez szyfrowane FTP. ustawienia.php na serwerze nie jest ruszane.
set -euo pipefail
KATALOG=${KATALOG:-public_html} # konto FTP zaczyna sie w domains/sprawdzak.pl/
: "${FTP_SERWER:?}" "${FTP_UZYTKOWNIK:?}" "${FTP_HASLO:?}"
test ! -e strona/ustawienia.php || { echo "ustawienia.php nie moze byc w repozytorium"; exit 1; }
k=$(mktemp); trap 'rm -f "$k"' EXIT; chmod 600 "$k"
h=${FTP_HASLO//\\/\\\\}; h=${h//\"/\\\"}
printf 'user = "%s:%s"\n' "$FTP_UZYTKOWNIK" "$h" > "$k"
# najpierw skrypt, na koncu strona; kazdy plik pod nazwa tymczasowa, potem podmiana
for f in zgloszenie.php index.html; do
  curl -sS --fail --ssl-reqd --retry 3 --connect-timeout 20 -K "$k" ${CURL_EXTRA:-} \
    -T "strona/$f" -Q "-RNFR nowy-$f" -Q "-RNTO $f" "ftp://$FTP_SERWER/$KATALOG/nowy-$f"
  echo "wgrano $f"
done
