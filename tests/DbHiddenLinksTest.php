<?php
require __DIR__.'/../plib/library/VtDbScan.php';
function check($v,$m){if(!$v)throw new RuntimeException($m);}
$link='<a href="https://www.smokersguide.com/shop/books/27659/smokers_guide_book_19___edition">book</a>';
foreach([
 'Smokers Guide to Amsterdam, visit our&nbsp;'.$link,
 '<span style="display:none">unrelated widget</span>'.$link,
 $link.'<span style="visibility:hidden">unrelated</span>',
 '<style>.widget{display:none}</style>'.$link,
 '<script>var text="display:none";</script>'.$link,
 '<!-- <div style="display:none"> -->'.$link,
 '<a style="font-size:0.8em" href="/books">book</a>',
 '<div style="display:none">hidden</div><div>'.$link.'</div>',
] as $text){$r=VtDbScan::classify($text,'smokersguide.com',[],'posts');check(!in_array('hidden-links',$r['sigs'],true),'Visible link flagged '.json_encode($r));}
foreach([
 '<a style="display:none" href="https://spam.test">spam</a>',
 '<div style="display:none"><span>'.$link.'</span></div>',
 '<a href="/books" style="font-size:0px !important">book</a>',
 '<div style="visibility:hidden">'.$link.'</div>',
 '<div style="left:-1000px">'.$link.'</div>',
] as $text){$r=VtDbScan::classify($text,'smokersguide.com',[],'posts');check(in_array('hidden-links',$r['sigs'],true),'Actually hidden link missed '.json_encode($r));}
$r=VtDbScan::classify('<div style="display:none"><a href="https://spam.test">spam</a></div>'.$link,'smokersguide.com');check(str_contains($r['excerpt'],'spam.test'),'Excerpt points to the wrong link');
echo "Visible self-links, unrelated neighboring styles/comments/scripts, fractional fonts and hidden ancestors passed\n";
