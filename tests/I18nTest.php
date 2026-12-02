<?php
require __DIR__.'/../plib/library/VtI18n.php';
function ok($v,$why){if(!$v)throw new RuntimeException($why);}
ok(VtI18n::detect('nl-NL','de-DE')==='nl','Plesk preference');
ok(VtI18n::detect('xx','fr-CA;q=.5,de-DE;q=.9,en;q=0')==='de','Browser quality ordering');
ok(VtI18n::detect('','pt-BR')==='en','English fallback');
ok(VtI18n::detect('it_IT','en')==='it','Italian regional Plesk locale');
ok(VtI18n::detect('xx','tr-TR;q=.9,en;q=.5')==='tr','Turkish browser preference');
ok(VtI18n::supported('../../fr')===null,'Reject paths');
foreach(['nl'=>'Instellingen opslaan','de'=>'Einstellungen speichern','fr'=>'Enregistrer les paramètres','es'=>'Guardar configuración','it'=>'Salva impostazioni','tr'=>'Ayarları kaydet'] as $lang=>$value){
 ok(VtI18n::text('Save settings',[],$lang)===$value,$lang.' translation');
 ok(VtI18n::text('example.nl',[],$lang)==='example.nl','Data unchanged');
 ok(count(VtI18n::catalog($lang))===count(VtI18n::catalog('en')),'Catalog parity');
}
ok(VtI18n::text('  Save settings ',[],'nl')==='  Instellingen opslaan ','Whitespace preserved');
ok(VtI18n::htmlText('<script>', 'nl')==='&lt;script&gt;','HTML escaped');
echo "Locale selection, regional codes, seven catalog parity, fallback and escaping passed\n";
