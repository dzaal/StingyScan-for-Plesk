<?php
require_once __DIR__.'/../plib/library/VtSiteChecks.php';
function sc($condition,$message){if(!$condition)throw new RuntimeException($message);}
function rules(array $x):array{return array_column($x,'rule');}

// ── Location rules ─────────────────────────────────────────────
$w=[''];
sc(rules(VtSiteChecks::pathFindings('wp-content/uploads/2024/05/x.php',$w,false))===['php-in-uploads'],'PHP in uploads');
sc(VtSiteChecks::pathFindings('wp-content/uploads/index.php',$w,true)===[],'Comment-only placeholder in uploads is ignored');
sc(in_array('php-in-uploads',rules(VtSiteChecks::pathFindings('wp-content/uploads/a.php.jpg',$w,null))),'Double extension in uploads');
sc(rules(VtSiteChecks::pathFindings('wp-login.php',$w))===[],'Core root file');
sc(rules(VtSiteChecks::pathFindings('wordfence-waf.php',$w))===[],'Wordfence WAF loader');
sc(rules(VtSiteChecks::pathFindings('wp-config.php',$w))===[],'wp-config.php in install');
sc(rules(VtSiteChecks::pathFindings('about.php',$w))===['unknown-root-php'],'Unknown root PHP');
sc(rules(VtSiteChecks::pathFindings('wp-content/object-cache.php',$w))===[],'Known drop-in');
sc(rules(VtSiteChecks::pathFindings('wp-content/x7.php',$w))===['unknown-wp-content-php'],'Unknown wp-content PHP');
sc(rules(VtSiteChecks::pathFindings('wp-content/plugins/akismet/akismet.php',$w))===[],'Plugin PHP is not a location finding');
sc(rules(VtSiteChecks::pathFindings('wp-content/themes/t/.cache.php',$w))===['hidden-php'],'Hidden PHP');
sc(rules(VtSiteChecks::pathFindings('wp-content/themes/t/img/logo.php.png',$w))===['double-extension'],'Double extension');
sc(rules(VtSiteChecks::pathFindings('wp-content/plugins/p/key.php.sig',$w))===[],'Signature file is not a double extension');
sc(rules(VtSiteChecks::pathFindings('wp-content/uploads/backup/wp-config.php',$w,false))===['php-in-uploads','stray-wp-config'],'Stray wp-config.php');
// Sub-folder install and wp-config.php one level above it
$w=['blog'];
sc(rules(VtSiteChecks::pathFindings('wp-config.php',$w))===[],'wp-config.php above a sub-folder install');
sc(rules(VtSiteChecks::pathFindings('blog/shell.php',$w))===['unknown-root-php'],'Unknown PHP in sub-folder install root');
sc(rules(VtSiteChecks::pathFindings('shell.php',$w))===[],'Outside any install only generic rules apply');
// Not WordPress at all
sc(rules(VtSiteChecks::pathFindings('index.php',[]))===[],'No WordPress, ordinary PHP');
sc(rules(VtSiteChecks::pathFindings('.x.phtml',[]))===['hidden-php'],'Hidden PHP outside WordPress');

sc(VtSiteChecks::isPlaceholder("<?php\n// Silence is golden.\n"),'Silence is golden');
sc(VtSiteChecks::isPlaceholder("<?php /* nothing */ ?>\n"),'Block comment placeholder');
sc(!VtSiteChecks::isPlaceholder("<?php // x\neval(\$_POST['a']);"),'Code is not a placeholder');
sc(!VtSiteChecks::isPlaceholder(str_repeat(' ',5000)),'Too long');

// ── Walk over a real temporary tree ────────────────────────────
$base=sys_get_temp_dir().'/sc'.bin2hex(random_bytes(4));$root=$base.'/sub/httpdocs';
foreach(['wp-includes','wp-content/uploads/2025','wp-content/plugins/akismet','private'] as $d)mkdir($root.'/'.$d,0755,true);
file_put_contents($root.'/wp-includes/version.php','<?php $wp_version="6.7";');file_put_contents($root.'/wp-load.php','<?php');
file_put_contents($root.'/wp-content/uploads/index.php',"<?php\n// Silence is golden.");
file_put_contents($root.'/wp-content/uploads/2025/cache.php','<?php eval($_POST["x"]);');
file_put_contents($root.'/wp-content/uploads/2025/photo.jpg','jpg');
file_put_contents($root.'/up.php','<?php');
symlink('/etc',$root.'/etc-link');symlink($base.'/sub/private',$root.'/ok-link');
$walk=VtSiteChecks::walk($root,$base.'/sub');
sc($walk['installs']===[''],'Install found');
$read=fn($rel)=>@file_get_contents($root.'/'.$rel,false,null,0,4097)?:null;
$loc=VtSiteChecks::locationFindings($walk,$read);$byFile=array_column($loc,null,'file');
sc(isset($byFile['wp-content/uploads/2025/cache.php'])&&$byFile['wp-content/uploads/2025/cache.php']['severity']==='high','Uploads PHP found');
sc(!isset($byFile['wp-content/uploads/index.php']),'Placeholder skipped');
sc(isset($byFile['up.php'])&&isset($byFile['etc-link']),'Root PHP and outgoing link');
sc(!isset($byFile['ok-link']),'Link inside subscription is fine');
sc($loc[0]['severity']==='high','Most severe first');
exec('rm -rf '.escapeshellarg($base));

// ── WP-CLI core output ─────────────────────────────────────────
$c=VtSiteChecks::parseCore(0,'',"Success: WordPress installation verifies against checksums.\n");
sc($c['status']==='verified','Core verified');
$c=VtSiteChecks::parseCore(1,'',"Warning: File doesn't verify against checksum: wp-includes/load.php\nWarning: File should not exist: wp-includes/x.php\nWarning: File should not exist: about.php\nError: WordPress installation doesn't verify against checksums.\n");
sc($c['status']==='modified'&&$c['count']===3&&$c['files'][1]['file']==='wp-includes/x.php','Core modified');
$c=VtSiteChecks::parseCore(1,'',"Error: Couldn't get checksums from WordPress.org.\n");
sc($c['status']==='unavailable'&&str_contains($c['note'],'WordPress.org'),'Core unavailable');
sc(VtSiteChecks::unknownIncludeRoot("Error: Parameter errors:\n unknown --include-root parameter"),'Old WP-CLI detected');

// ── WP-CLI plugin output ───────────────────────────────────────
$list=json_encode([['name'=>'akismet','status'=>'active'],['name'=>'premium-x','status'=>'active'],['name'=>'hello','status'=>'inactive'],['name'=>'mu-loader','status'=>'must-use']]);
$p=VtSiteChecks::parsePlugins(1,json_encode([['plugin_name'=>'akismet','file'=>'class.akismet.php','message'=>'Checksum does not match'],['plugin_name'=>'akismet','file'=>'x.php','message'=>'File was added']]),
  "Warning: Could not retrieve the checksums for version 2.1 of plugin premium-x, skipping.\nError: Only verified 1 of 2 plugins (1 failed, 1 skipped).\n",$list);
sc($p['status']==='modified'&&$p['count']===2&&$p['verified']===['akismet']&&$p['skipped']===['premium-x'],'Plugins modified/skipped');
$p=VtSiteChecks::parsePlugins(0,'',"Success: Verified 1 of 1 plugins.\n",json_encode([['name'=>'akismet','status'=>'active']]));
sc($p['status']==='verified'&&$p['verified']===['akismet'],'Plugins verified');
$p=VtSiteChecks::parsePlugins(1,'',"Error: Error establishing a database connection.\n",'');
sc($p['status']==='unavailable'&&$p['verified']===[],'No database, no verification');

// ── Official copies ────────────────────────────────────────────
$integrity=[['path'=>'','core'=>VtSiteChecks::parseCore(1,'',"Warning: File doesn't verify against checksum: wp-includes/load.php\n"),
  'plugins'=>VtSiteChecks::parsePlugins(1,json_encode([['plugin_name'=>'akismet','file'=>'x.php','message'=>'File was added']]),"Warning: Could not retrieve the checksums for version 2 of plugin premium-x, skipping.\nError: Only verified 1 of 2 plugins.\n",$list)]];
sc(VtSiteChecks::isOfficial('wp-includes/js/jquery/jquery.js',$integrity),'Untouched core file is official');
sc(VtSiteChecks::isOfficial('xmlrpc.php',$integrity),'Core root file is official');
sc(!VtSiteChecks::isOfficial('wp-includes/load.php',$integrity),'Modified core file is not official');
sc(VtSiteChecks::isOfficial('wp-content/plugins/akismet/class.akismet.php',$integrity),'Untouched plugin file is official');
sc(!VtSiteChecks::isOfficial('wp-content/plugins/akismet/x.php',$integrity),'Added plugin file is not official');
sc(!VtSiteChecks::isOfficial('wp-content/plugins/akismet/readme.txt',$integrity),'Unverified readme is not official');
sc(!VtSiteChecks::isOfficial('wp-content/plugins/premium-x/a.php',$integrity),'Skipped plugin is not official');
sc(!VtSiteChecks::isOfficial('wp-content/uploads/a.php',$integrity),'Uploads are never official');
sc(!VtSiteChecks::isOfficial('wp-content/themes/t/functions.php',$integrity),'Themes are not verified');
$bad=[['path'=>'','core'=>['status'=>'unavailable'],'plugins'=>['status'=>'unavailable']]];
sc(!VtSiteChecks::isOfficial('wp-includes/load.php',$bad),'Nothing official without a comparison');
$sub=[['path'=>'blog']+$integrity[0]];
sc(VtSiteChecks::isOfficial('blog/wp-includes/load2.php',$sub)&&!VtSiteChecks::isOfficial('wp-includes/load2.php',$sub),'Sub-folder install');

$s=VtSiteChecks::summary(['location'=>$loc,'location_total'=>count($loc),'integrity'=>$integrity,'official'=>2]);
sc($s['core_modified']===1&&$s['plugin_modified']===1&&$s['plugins_skipped']===1&&$s['official']===2&&$s['location_high']===1,'Summary');
echo "SiteChecksTest: OK\n";
