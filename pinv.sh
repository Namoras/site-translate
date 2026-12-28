P=~/irankiai-vertimai; H=$1; G=$2; shift 2
cd ~/domains/pinnpatch.eu/public_html; bash $P/imk.sh $H pin.php >/dev/null 2>&1
for l in "$@"; do bash $P/imk.sh $H pin-$l.txt >/dev/null 2>&1; wp eval-file $P/pin.php $l $G 2>&1 | tail -6; done
