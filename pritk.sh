P=~/irankiai-vertimai; H=$1; G=$2; shift 2
cd ~/domains/kabinam.lt/public_html
for l in "$@"; do bash $P/imk.sh $H trm-kabinam.lt-$l.txt >/dev/null 2>&1; wp eval-file $P/trm2.php $l $G 2>&1 | tail -4; done
