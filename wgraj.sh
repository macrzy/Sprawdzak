#!/usr/bin/env bash
# Wgrywa katalog strona/ na hosting przez szyfrowane FTP. ustawienia.php na serwerze nie jest ruszane.
set -euo pipefail
KATALOG=${KATALOG:-public_html} # konto FTP zaczyna sie w domains/sprawdzak.pl/
: "${FTP_SERWER:?}" "${FTP_UZYTKOWNIK:?}" "${FTP_HASLO:?}"
przytnij() { local v=$1; v="${v#"${v%%[![:space:]]*}"}"; printf '%s' "${v%"${v##*[![:space:]]}"}"; }
for n in FTP_SERWER FTP_UZYTKOWNIK FTP_HASLO; do
  w=$(przytnij "${!n}"); [ "$w" = "${!n}" ] || echo "Uwaga: $n mial spacje lub enter na brzegu, usunieto."
  printf -v "$n" '%s' "$w"
done
case "$FTP_UZYTKOWNIK" in *@*) ;; *) echo "Uwaga: w FTP_UZYTKOWNIK brakuje @domena.";; esac
test ! -e strona/ustawienia.php || { echo "ustawienia.php nie moze byc w repozytorium"; exit 1; }
k=$(mktemp); trap 'rm -f "$k"' EXIT; chmod 600 "$k"
h=${FTP_HASLO//\\/\\\\}; h=${h//\"/\\\"}
printf 'user = "%s:%s"\n' "$FTP_UZYTKOWNIK" "$h" > "$k"
# najpierw skrypt, na koncu strona; kazdy plik pod nazwa tymczasowa, potem podmiana
cd strona
for f in zgloszenie.php *.woff2 *.png *.jpg *.svg *.webp *.js regulamin.html polityka-prywatnosci.html ogledziny-*.html lista-*.php lista-*.html index.html robots.txt sitemap.xml; do
  curl -sS --fail --ssl-reqd --retry 3 --connect-timeout 20 -K "$k" ${CURL_EXTRA:-} \
    -T "$f" -Q "-RNFR nowy-$f" -Q "-RNTO $f" "ftp://$FTP_SERWER/$KATALOG/nowy-$f"
  echo "wgrano $f"
done
