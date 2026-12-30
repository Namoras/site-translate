#!/bin/bash
# Test copy of kabinam.lt only. Asks for the IndexNow key file of the copy and a few ordinary addresses, prints codes only. The key is never printed.
cd ~/domains/kabinam.lt/public_html/vertimutestas || exit 1
P=wp-content/plugins/site-translate/site-translate.php
HK=$(wp eval 'echo rtrim((string) get_option("home"), "/"), "|", base64_decode((string) get_option("indexnow-admin_api_key"));' 2>/dev/null)
H=${HK%%|*}; K=${HK#*|}
case "$H" in https://vertimutestas.*) ;; *) echo "ne kopija"; exit 1;; esac
O=$(mktemp)
g() { curl -s -o "$O" -w '%{http_code}' -H 'Cache-Control: no-cache' "$1"; }
C=$(g "$H/$K.txt?t=$RANDOM"); [ "$(cat "$O")" = "$K" ] && R=SUTAMPA || R="NESUTAMPA_$(wc -c < "$O")"
echo "ver $(grep -m1 -o "SITR_VER', '[0-9.]*" $P | cut -d"'" -f3) fix $(grep -c 'function sitr_root_file' $P) atidaryta $(ls atidaryta 2>/dev/null | wc -l) | raktas $C $R"
echo "saknis $(curl -s -o /dev/null -w '%{http_code} %{redirect_url}' "$H/?t=$RANDOM" | sed 's/?.*//') | lt $(g "$H/lt/?t=$RANDOM") nuorodos $(grep -o "href=\"$H/lt/" "$O" | wc -l) be-lt $(grep -o "href=\"$H/[a-z0-9-]*/\"" "$O" | grep -v "$H/lt/" | wc -l)"
echo "eng $(g "$H/eng/?t=$RANDOM") | sitemap $(g "$H/sitemap_index.xml?t=$RANDOM") lt-adresai $(grep -o "<loc>$H/lt/" "$O" | wc -l) kiti $(grep -o '<loc>' "$O" | wc -l) | robots $(g "$H/robots.txt?t=$RANDOM") | llms $(g "$H/llms.txt?t=$RANDOM") | netikras $(g "$H/nera-tokio-1234.txt?t=$RANDOM")"
rm -f "$O"
