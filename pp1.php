<?php // pp1.php: tik skaito. Pilnos patikros taisymams (t62) reikalingi faktai apie svetainę; ataskaita į kabinam.lt uploads/zz-kwp/pp1-<svetainė>.txt (laikina).
error_reporting(E_ERROR); global $wpdb; $h=preg_replace('/^www\./','',parse_url(home_url(),PHP_URL_HOST)); $o=[];
$s=function_exists('wc_get_page_id')?wc_get_page_id('shop'):0; $o[]="PARDUOTUVĖ: id $s | ".get_the_title($s)." | adresas ".get_permalink($s)." | metadesc [".get_post_meta($s,'_yoast_wpseo_metadesc',true)."] | yoast title [".get_post_meta($s,'_yoast_wpseo_title',true)."]";
$o[]="KAINOS: min ".$wpdb->get_var("select min(l.min_price) from {$wpdb->prefix}wc_product_meta_lookup l join {$wpdb->posts} p on p.ID=l.product_id where p.post_status='publish' and p.post_type='product' and l.min_price>0")." | max ".$wpdb->get_var("select max(l.max_price) from {$wpdb->prefix}wc_product_meta_lookup l join {$wpdb->posts} p on p.ID=l.product_id where p.post_status='publish' and p.post_type='product'")." | prekių ".wp_count_posts('product')->publish;
$o[]="ĮSKIEPIAI: ".implode(', ',array_map(fn($p)=>dirname($p)?:$p,(array)get_option('active_plugins')));
$mu=defined('WPMU_PLUGIN_DIR')&&is_dir(WPMU_PLUGIN_DIR)?array_values(array_diff(scandir(WPMU_PLUGIN_DIR),['.','..'])):[]; $o[]="MU-PLUGINS: ".implode(', ',$mu);
$f=array_values(array_filter(get_defined_functions()['user'],fn($x)=>strpos($x,'sitr_')===0)); sort($f); $o[]="SITR FUNKCIJOS (".count($f)."): ".implode(', ',$f);
foreach($wpdb->get_col("show tables like '%trp%'") as $t){ $o[]="TP LENTELĖ $t: ".$wpdb->get_var("select count(*) from `$t`")." eil.; stulpeliai ".implode(',',$wpdb->get_col("show columns from `$t`")); }
foreach($wpdb->get_col("show tables like '%redirect%'") as $t) $o[]="NUKREIPIMŲ LENTELĖ $t: ".$wpdb->get_var("select count(*) from `$t`")." eil.";
$o[]="YOAST: llms ".var_export(class_exists('WPSEO_Options')?WPSEO_Options::get('enable_llms_txt'):null,true)." | premium ".(defined('WPSEO_PREMIUM_VERSION')?WPSEO_PREMIUM_VERSION:'nėra')." | versija ".(defined('WPSEO_VERSION')?WPSEO_VERSION:'?');
foreach(['llms.txt','robots.txt'] as $fn){ $p=ABSPATH.$fn; $o[]="FAILAS $fn: ".(is_file($p)?filesize($p).' B, keistas '.gmdate('Y-m-d H:i',filemtime($p)).' UTC':'fizinio failo nėra'); }
$o[]="NUOLATINIŲ NUORODŲ BAZĖS: ".json_encode(get_option('woocommerce_permalinks'),JSON_UNESCAPED_UNICODE)." | pagination_base ".$GLOBALS['wp_rewrite']->pagination_base;
if(function_exists('sitr_langs')){ $L=sitr_langs(); $o[]="KALBOS: ".json_encode($L,JSON_UNESCAPED_UNICODE); }
$bd=getenv('HOME').'/atsargine-'.str_replace('.','-',$h); $bl=[]; foreach(glob("$bd/pries-*.jsonl")?:[] as $p){ $n=0;$sl=0; foreach(file($p) as $ln){ $n++; if(strpos($ln,'["slug"')===0) $sl++; } $bl[]=basename($p,'.jsonl')." $n".($sl?" (slug $sl)":''); } $o[]="KOPIJOS: ".implode('; ',$bl);
$t=get_option('blogdescription'); $o[]="ŠŪKIS: $t | pavadinimas: ".get_option('blogname');
foreach(get_posts(['post_type'=>'post','post_status'=>'any','numberposts'=>10]) as $p) $o[]="ĮRAŠAS {$p->ID} [{$p->post_status}] {$p->post_title} | /{$p->post_name}/ | {$p->post_modified_gmt}";
$u=ABSPATH.'../../kabinam.lt/public_html/wp-content/uploads/zz-kwp'; @mkdir($u); @file_put_contents("$u/.htaccess","Header set X-Robots-Tag \"noindex, nofollow\"\n"); file_put_contents("$u/pp1-$h.txt",implode("\n\n",$o)."\n"); echo "$h: ".count($o)." eilučių įrašyta\n";
