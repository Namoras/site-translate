P=~/irankiai-vertimai; H=$1; G=$2; shift 2
cd ~/domains/pinnpatch.eu/public_html
for l in "$@"; do bash $P/imk.sh $H trm-pinnpatch.eu-$l.txt >/dev/null 2>&1; echo "== $l"; [ "$G" = go ] && wp eval-file $P/trm2.php $l go 2>&1 | tail -4 || wp eval-file $P/trm2.php $l 2>&1 | tail -4; done
