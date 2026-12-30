<?php
// kabinam.lt, fragmentas #16 (Merchant Center srautas): anglų tekstai imami iš „Site Translate“, ne iš TranslatePress lentelių.
// Režimai: (be žodžio) – bandymas atmintyje, svetainėje nieko nekeičia; go – atsarginė kopija ir įrašymas; tikr – patikra po įrašymo (naujame procese);
// atgal – grąžinti seną kodą; eil <id> – vienos eilutės senas ir naujas tekstas. Srauto raktas niekur nespausdinamas.
global $wpdb;
$mode = isset($args[0]) ? $args[0] : '';
$dir = getenv('HOME') . '/atsargine-kabinam-lt';
$tbl = $wpdb->prefix . 'snippets';
if (strpos((string) get_option('home'), 'https://kabinam.lt') !== 0) { echo "ne kabinam.lt\n"; return; }
$code = (string) $wpdb->get_var("SELECT code FROM $tbl WHERE id = 16");
if ($code === '') { echo "fragmento 16 nera\n"; return; }
$isnew = strpos($code, 'new Sitr_Page(') !== false;

$nf = <<<'PHP'
function kiriro_gmc_en_map() {
		return array(); /* Claude 2026-12-30 (t64): nebenaudojama – angliški tekstai imami per „Site Translate“, tokie, kokius rodo /eng/ puslapiai */
	}
	function kiriro_gmc_en_str( $s, $strict = false ) {
		$c = trim( (string) $s );
		if ( $c === '' ) { return $s; }
		if ( ! function_exists( 'sitr_t' ) ) { return null; }
		$f = ENT_QUOTES | ENT_HTML5;
		$d = html_entity_decode( $c, $f, 'UTF-8' );
		foreach ( array_unique( array( $c, $d, html_entity_decode( wptexturize( $c ), $f, 'UTF-8' ), html_entity_decode( wptexturize( $d ), $f, 'UTF-8' ) ) ) as $k ) {
			$t = sitr_t( $k, 'eng' );
			if ( ! is_string( $t ) || $t === $k || trim( $t ) === '' ) { continue; }
			if ( $strict && preg_match( '/[ąčęėįšųūž]/iu', $t ) ) { return null; }
			return str_replace( $c, htmlspecialchars( $t, ENT_NOQUOTES, 'UTF-8', false ), $s );
		}
		return null;
	}
	function kiriro_gmc_en_html( $html, &$miss = 0, &$hit = 0 ) {
		return function_exists( 'sitr_html' ) ? sitr_html( (string) $html, 'eng' ) : (string) $html;
	}
	function kiriro_gmc_en_blocks( $html, &$miss = 0 ) {
		if ( ! class_exists( 'Sitr_Page' ) || ! function_exists( 'sitr_load' ) || ! function_exists( 'sitr_get' ) || ! function_exists( 'sitr_norm' ) ) { return ''; }
		$f = ENT_QUOTES | ENT_HTML5;
		$pages = array(); $need = array();
		foreach ( preg_split( '#(</p>|</li>|</h[1-6]>|<br\s*/?>|</div>|</ul>|</ol>)#iu', (string) $html ) as $b ) {
			$vis = sitr_norm( html_entity_decode( wp_strip_all_tags( $b ), $f, 'UTF-8' ) );
			if ( $vis === '' ) { continue; }
			$pg = new Sitr_Page( $b, 'eng' );
			$pages[] = array( $pg, $vis );
			$need += $pg->need;
		}
		if ( $need ) { sitr_load( $need, 'eng' ); }
		$keep = array();
		foreach ( $pages as $x ) {
			$ok = true;
			foreach ( $x[0]->need as $src ) {
				if ( sitr_get( $src, 'eng' ) !== null ) { continue; }
				$pl = trim( preg_replace( '/ {2,}/', ' ', preg_replace( '~\{/?\d+/?\}~', '', $src ) ) );
				if ( $pl !== '' && strpos( $x[1], $pl ) !== false ) { $ok = false; break; } /* matomas tekstas be vertimo – visas blokas praleidžiamas */
			}
			$out = $ok ? $x[0]->html() : '';
			if ( $ok && preg_match( '/[ąčęėįšųūž]/iu', html_entity_decode( wp_strip_all_tags( $out ), $f, 'UTF-8' ) ) ) { $ok = false; }
			if ( $ok ) { $keep[] = $out; } else { $miss++; }
		}
		return implode( ' ', $keep );
	}
PHP;
$nu = <<<'PHP'
function kiriro_gmc_url_en( $url ) {
		if ( ! function_exists( 'sitr_address' ) || ! function_exists( 'sitr_path' ) ) { return $url; }
		return sitr_address( sitr_path( $url ), 'eng' );
	}
PHP;

$t64_new = function ($code) use ($nf, $nu) {
    $a = strpos($code, 'function kiriro_gmc_en_map()'); $b = strpos($code, 'function kiriro_gmc_plain(');
    $c = strpos($code, 'function kiriro_gmc_url_en('); $d = strpos($code, 'function kiriro_gmc_build(');
    if ($a === false || $b === false || $c === false || $d === false || !($a < $b && $b < $c && $c < $d)) return null;
    if (substr_count($code, 'function kiriro_gmc_en_map()') !== 1 || substr_count($code, 'function kiriro_gmc_url_en(') !== 1 || substr_count($code, 'function kiriro_gmc_plain(') !== 1 || substr_count($code, 'function kiriro_gmc_build(') !== 1) return null;
    $new = substr($code, 0, $a) . $nf . "\n\t" . substr($code, $b, $c - $b) . $nu . "\n\t" . substr($code, $d);
    return str_replace('tekstai anglų k. – iš TranslatePress žodyno (en_US).', 'tekstai anglų k. – iš „Site Translate“ (eng), tokie, kokius rodo /eng/ puslapiai (Claude 2026-12-30).', $new);
};
$lint = function ($php, $name) use ($dir) {
    $tmp = $dir . '/' . $name; file_put_contents($tmp, "<?php\n" . $php); @chmod($tmp, 0600);
    try { token_get_all("<?php\n" . $php, TOKEN_PARSE); return [true, $tmp, 'ok']; }
    catch (\Throwable $e) { return [false, $tmp, substr($e->getMessage(), 0, 120) . ' @' . $e->getLine()]; }
};
$parse = function ($tsv) {
    $ln = explode("\n", rtrim($tsv, "\n")); $h = explode("\t", array_shift($ln)); $rows = [];
    foreach ($ln as $l) { $c = explode("\t", $l); $r = []; foreach ($h as $i => $k) $r[$k] = isset($c[$i]) ? $c[$i] : ''; $rows[$r['id']] = $r; }
    return [$h, $rows];
};
$flat = function ($s) { return trim(preg_replace('/\s+/u', ' ', strtr($s, ['“' => '"', '”' => '"', '„' => '"', '’' => "'", '‘' => "'", '–' => '-', '—' => '-', '…' => '...']))); };
$clean = function () use ($tbl) { if (function_exists('Code_Snippets\\clean_snippets_cache')) { \Code_Snippets\clean_snippets_cache($tbl); return 'isvalyta'; } return 'funkcijos nera'; };

if ($mode === 'atgal') {
    $bk = $dir . '/pries-t64-snippet16.php'; if (!is_file($bk)) { echo "kopijos nera\n"; return; }
    $old = file_get_contents($bk); if (strpos($old, 'function kiriro_gmc_build(') === false) { echo "kopija netinkama\n"; return; }
    $r = $wpdb->update($tbl, ['code' => $old], ['id' => 16]); $c = $clean(); delete_transient('kiriro_gmc_feed_v1');
    echo "grazinta: $r, talpykla $c, srauto talpykla istrinta\n"; return;
}
if ($mode === 'eil') {
    $id = isset($args[1]) ? $args[1] : ''; $of = is_file($dir . '/pries-t64-srautas.tsv') ? file_get_contents($dir . '/pries-t64-srautas.tsv') : ''; if ($of === '') { $o = get_transient('kiriro_gmc_feed_v1'); $of = is_array($o) ? $o['tsv'] : ''; }
    $nfile = is_file($dir . '/t64-naujas.tsv') ? file_get_contents($dir . '/t64-naujas.tsv') : ''; if ($of === '' || $nfile === '') { echo "nera ka lyginti\n"; return; }
    list(, $or) = $parse($of); list(, $nr) = $parse($nfile); $n = isset($args[2]) ? (int) $args[2] : 330; $from = isset($args[3]) ? (int) $args[3] : 0;
    echo 'S pav: ', isset($or[$id]) ? $or[$id]['title'] : '-', "\nN pav: ", isset($nr[$id]) ? $nr[$id]['title'] : '-', "\nS apr (", isset($or[$id]) ? mb_strlen($or[$id]['description']) : 0, '): ', isset($or[$id]) ? mb_substr($or[$id]['description'], $from, $n) : '-', "\nN apr (", isset($nr[$id]) ? mb_strlen($nr[$id]['description']) : 0, '): ', isset($nr[$id]) ? mb_substr($nr[$id]['description'], $from, $n) : '-', "\n"; return;
}
if ($mode === 'tikr') {
    $t0 = microtime(true); $b = kiriro_gmc_build(); $md = md5($b['tsv']); $exp = trim((string) @file_get_contents($dir . '/t64-naujas.md5'));
    echo 'kodas naujas ', (int) $isnew, ' | en_map tuscias ', (int) (kiriro_gmc_en_map() === []), ' | eiluciu ', substr_count($b['tsv'], "\n"), ' | kaip bandyme ', $md === $exp ? 'TAIP' : 'NE', ' | ', round(microtime(true) - $t0, 1), " s\n";
    if ($md !== $exp && is_file($dir . '/t64-naujas.tsv')) { list($h, $x) = $parse(file_get_contents($dir . '/t64-naujas.tsv')); list(, $y) = $parse($b['tsv']); $df = []; foreach ($x as $id => $r) foreach ($h as $k) if (!isset($y[$id]) || $y[$id][$k] !== $r[$k]) $df[$k] = ($df[$k] ?? 0) + 1; echo 'skiriasi nuo bandymo: ', json_encode($df), "\n"; }
    delete_transient('kiriro_gmc_feed_v1');
    if (preg_match('~\?kiriro_gmc_feed=([A-Za-z0-9_-]+)~', $code, $m)) {
        $t1 = microtime(true); $r = wp_remote_get('https://kabinam.lt/?kiriro_gmc_feed=' . $m[1], ['timeout' => 150, 'redirection' => 5]);
        if (is_wp_error($r)) { echo 'http klaida: ', substr($r->get_error_message(), 0, 80), "\n"; }
        else { $body = (string) wp_remote_retrieve_body($r); echo 'http ', wp_remote_retrieve_response_code($r), ' | baitu ', strlen($body), ' | eiluciu ', substr_count($body, "\n"), ' | kaip CLI ', md5($body) === $md ? 'TAIP' : 'NE', ' | ', round(microtime(true) - $t1, 1), " s\n";
            if (md5($body) !== $md && strpos($body, "id\t") === 0) { list($h, $x) = $parse($b['tsv']); list(, $y) = $parse($body); $df = []; foreach ($x as $id => $rr) foreach ($h as $k) if (!isset($y[$id]) || $y[$id][$k] !== $rr[$k]) $df[$k] = ($df[$k] ?? 0) + 1; echo 'web ir CLI skiriasi: ', json_encode($df), ' | web eiluciu ', count($y), "\n"; file_put_contents($dir . '/t64-web.tsv', $body); } }
    } else { echo "rakto vieta kode nerasta - http nepatikrinta\n"; }
    $tr = get_transient('kiriro_gmc_feed_v1'); echo 'talpykla po uzklausos: ', is_array($tr) ? 'yra, ' . substr_count($tr['tsv'], "\n") . ' eil.' : 'nera', "\n"; return;
}
if ($isnew) { echo "fragmentas 16 jau pakeistas (naudoja Sitr_Page)\n"; return; }
$new = $t64_new($code);
if ($new === null) { echo "kodo vietos nerastos - nieko nedaryta\n"; return; }
if ($mode === 'go') {
    $bk = $dir . '/pries-t64-snippet16.php'; if (!is_file($bk)) { file_put_contents($bk, $code); @chmod($bk, 0600); }
    $o = get_transient('kiriro_gmc_feed_v1'); if (is_array($o) && !empty($o['tsv']) && !is_file($dir . '/pries-t64-srautas.tsv')) file_put_contents($dir . '/pries-t64-srautas.tsv', $o['tsv']);
    list($ok, $tmp, $msg) = $lint($new, 't64-pilnas.php'); @unlink($tmp); if (!$ok) { echo 'sintakse bloga: ', $msg, "\n"; return; }
    $r = $wpdb->update($tbl, ['code' => $new], ['id' => 16]); $c = $clean(); delete_transient('kiriro_gmc_feed_v1');
    echo "irasyta: $r | kodo ilgis ", strlen($code), ' -> ', strlen($new), ' | kopija ', (int) is_file($bk), ' ', filesize($bk), " b | fragmentu talpykla $c | srauto talpykla istrinta\n"; return;
}
// Bandymas: naujas kodas kitais funkcijų vardais, svetainėje niekas nekeičiama
$p1 = strpos($new, 'function kiriro_gmc_en_map()'); $p2 = strpos($new, "add_action( 'wp_loaded'");
if ($p2 === false || $p2 < $p1) { echo "wp_loaded vieta nerasta\n"; return; }
$reg = substr($new, $p1, $p2 - $p1); $reg = substr($reg, 0, strrpos($reg, '}'));
$reg = preg_replace('/\bkiriro_gmc_(en_map|en_str|en_html|en_blocks|plain|attr_fallback|cell|url_en|build)\b/', 'kiriro2_gmc_$1', $reg);
list($ok, $tmp, $msg) = $lint($reg, 't64-bandymas.php'); if (!$ok) { @unlink($tmp); echo 'sintakse bloga: ', $msg, "\n"; return; }
include $tmp; @unlink($tmp);
$t0 = microtime(true); $q0 = $wpdb->num_queries; $nb = kiriro2_gmc_build(); $sec = round(microtime(true) - $t0, 1); $qn = $wpdb->num_queries - $q0;
file_put_contents($dir . '/t64-naujas.tsv', $nb['tsv']); file_put_contents($dir . '/t64-naujas.md5', md5($nb['tsv']));
$old = get_transient('kiriro_gmc_feed_v1'); $src = 'talpykla';
if (!is_array($old) || empty($old['tsv'])) { $old = kiriro_gmc_build(); $src = 'sukurta dabar'; }
if (!is_file($dir . '/pries-t64-srautas.tsv')) file_put_contents($dir . '/pries-t64-srautas.tsv', $old['tsv']);
list($h, $or) = $parse($old['tsv']); list(, $nr) = $parse($nb['tsv']);
$eq = array_fill_keys($h, 0); $both = 0; $td = []; $empty = 0; $ltn = 0; $lto = 0; $short = []; $long = 0; $deq = 0; $dflat = 0; $ltt = 0;
foreach ($or as $id => $r) {
    if (!isset($nr[$id])) continue; $both++; $n = $nr[$id];
    foreach ($h as $k) if ($r[$k] === $n[$k]) $eq[$k]++;
    if ($r['title'] !== $n['title']) $td[] = $id;
    if (preg_match('/[ąčęėįšųūž]/iu', $n['title'])) $ltt++;
    if ($n['description'] === '') $empty++;
    if (preg_match('/[ąčęėįšųūž]/iu', $n['description'])) $ltn++;
    if (preg_match('/[ąčęėįšųūž]/iu', $r['description'])) $lto++;
    $lo = mb_strlen($r['description']); $ln = mb_strlen($n['description']);
    if ($ln < 0.7 * $lo) $short[] = $id . ':' . $lo . '>' . $ln; elseif ($ln > 1.3 * $lo) $long++;
    if ($flat($r['description']) === $flat($n['description'])) $dflat++;
}
$other = []; foreach ($wpdb->get_results("SELECT id, active, code FROM $tbl WHERE id <> 16") as $s) if (preg_match_all('/kiriro_gmc_(?:en_map|en_str|en_html|en_blocks|url_en)|trp_dictionary|get_trp_instance/', $s->code, $mm)) $other[] = $s->id . ($s->active ? 'a' : 'n') . ':' . implode('+', array_unique($mm[0]));
$rest = []; foreach ($h as $k) if (!in_array($k, ['title', 'description', 'link', 'product_type'], true) && $eq[$k] !== $both) $rest[] = $k . ' ' . $eq[$k];
echo 'senas (', $src, ') ', count($or), ' | naujas ', count($nr), ' | abiejuose ', $both, ' | tik sename ', count(array_diff_key($or, $nr)), ' | tik naujame ', count(array_diff_key($nr, $or)), ' | ', $sec, ' s, uzklausu ', $qn, ', atm ', round(memory_get_peak_usage() / 1048576), " MB\n";
echo 'sutampa: title ', $eq['title'], ' | description ', $eq['description'], ' (be kabuciu skirtumu ', $dflat, ') | link ', $eq['link'], ' | product_type ', $eq['product_type'], ' | kiti stulpeliai: ', $rest ? implode(', ', $rest) : 'visi', "\n";
echo 'pavadinimai: skiriasi ', count($td), ' [', implode(',', array_slice($td, 0, 14)), '] | su LT raidemis naujame ', $ltt, "\n";
echo 'aprasymai: tusciu ', $empty, ' | su LT raidemis naujame ', $ltn, ' (sename ', $lto, ') | ilgesniu >30% ', $long, ' | trumpesniu >30% ', count($short), ' [', implode(' ', array_slice($short, 0, 12)), "]\n";
echo 'neisversti blokai: naujas ', $nb['stats']['desc_untranslated_parts'], ' | senas ', isset($old['stats']['desc_untranslated_parts']) ? $old['stats']['desc_untranslated_parts'] : '?', ' | pavadinimu be vertimo: naujas ', count($nb['stats']['title_not_en']), ' senas ', isset($old['stats']['title_not_en']) ? count($old['stats']['title_not_en']) : '?', "\n";
echo 'kiti fragmentai: ', $other ? implode(' ', $other) : 'nera', "\n";
foreach (array_slice($td, 0, 4) as $id) echo $id, ': ', mb_substr($or[$id]['title'], 0, 62), ' => ', mb_substr($nr[$id]['title'], 0, 62), "\n";
