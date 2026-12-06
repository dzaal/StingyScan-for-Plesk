<?php
// Content of plugins that are no longer active (bbPress leftovers and the like) is recognised from active_plugins.
require __DIR__.'/../plib/library/VtDbScan.php';
function check(bool $ok,string $what):void{if(!$ok)throw new RuntimeException('Failed: '.$what);}
$p=new PDO('sqlite::memory:');$p->exec("ATTACH ':memory:' AS w");$p->exec('CREATE TABLE w.wp_options(option_name TEXT,option_value TEXT)');
$p->prepare('INSERT INTO w.wp_options VALUES(?,?)')->execute(['active_plugins',serialize(['woocommerce/woocommerce.php','akismet/akismet.php'])]);
$x=VtDbScan::inactivePluginPostTypes($p,'w','wp_');
check(($x['reply']??'')==='bbpress'&&($x['topic']??'')==='bbpress','bbPress not active: forum posts are leftovers');
check(!isset($x['product']),'WooCommerce active: products are live');
check(($x['tribe_events']??'')==='the-events-calendar','The Events Calendar not active');
$p->exec('DELETE FROM w.wp_options');
check(VtDbScan::inactivePluginPostTypes($p,'w','wp_')===[],'unreadable plugin list: assume nothing');
echo "Inactive plugin post types passed\n";
