<?php
/** The keys are deleted with the plugin. Translations stay in the database, so that work is not lost by accident; to delete them too: the tab Tools, or define('SITR_DELETE_ALL', true) in wp-config.php before deleting the plugin. */
if (!defined('WP_UNINSTALL_PLUGIN')) exit;
global $wpdb;
wp_clear_scheduled_hook('sitr_work'); wp_clear_scheduled_hook('sitr_twins');
foreach (['sitr_key', 'sitr_key_deepl', 'sitr_key_openai', 'sitr_scan_key', 'sitr_queue', 'sitr_error', 'sitr_deepl_glossary'] as $o) delete_option($o);
if (!(defined('SITR_DELETE_ALL') && SITR_DELETE_ALL) && !get_option('sitr_delete_all')) return;
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}sitr, {$wpdb->prefix}sitr_pages");
$wpdb->query("DELETE FROM $wpdb->options WHERE option_name LIKE 'sitr\\_%'");
