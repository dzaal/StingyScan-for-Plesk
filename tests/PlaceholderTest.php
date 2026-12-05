<?php
// Folder placeholders ("Silence is golden"): recognised by size and code, never by wording alone
require_once __DIR__.'/../plib/library/VtPlaceholder.php';
function check(bool $ok,string $what):void{if(!$ok)throw new RuntimeException('Failed: '.$what);}
$yes=["","<?php","<?php\n","<?php\n// Silence is golden.\n","<?php \n\t // Silence is golden.","<?php // You don't belong here. ?>\n","<?php\n/**\n * Nothing to see here.\n */\n",
 "<?php\n\nif ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n\n//Nothing to see here\n\nheader( 'HTTP/1.0 403 Forbidden' );\n",
 "<?php\n/**\n * Silence is golden.\n *\n * @package Redux Framework\n */\n\ndefined( 'ABSPATH' ) || exit;;\n",
 "<?php\nheader( \$_SERVER['SERVER_PROTOCOL'] . ' 404 Not Found' );\nheader( 'Status: 404 Not Found' );\n","<?php\n// Silence is golden.\n?>\n","<?php die(); ?>","<?php exit('Silence is golden'); ?>",
 "<?php http_response_code(403); exit;","Silence is golden.","<?php defined('WPINC') or die;"];
foreach($yes as $i=>$s)check(VtPlaceholder::is($s),"placeholder $i: ".json_encode($s));
$no=["<?php eval(\$_POST['x']);","<?php // Silence is golden.\nsystem(\$_GET['c']);","<?php header('Location: https://evil.test/');","<?php header('Location: /');","<?php include 'x.php';",
 "<?php echo 'hi';","<?= 1 ?>","<?php \$a=\$_SERVER['HTTP_X'];","<?php header(\$_SERVER['HTTP_REFERER']);","<script src=//evil.test></script>","<?php exit(base64_decode('eA=='));",
 "<?php defined('FOO') || exit;","<?php `id`;","<?php\n// Silence is golden.\n".str_repeat('/',600),"<?php \$f='sys'.'tem';\$f('id');","<?php assert(\$_GET[1]);","<?php new Foo;","<?php // x\n@\$_GET[0](\$_GET[1]);"];
foreach($no as $i=>$s)check(!VtPlaceholder::is($s),"not a placeholder $i: ".json_encode($s));
echo "Placeholders: ".count($yes)." placeholder variants recognised, ".count($no)." disguised or real code rejected\n";
