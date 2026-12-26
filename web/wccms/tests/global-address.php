<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../../../private/db.php';require __DIR__.'/../../../private/SiteImageLibrary.php';
ob_start();require __DIR__.'/../../includes/functions.php';ob_end_clean();
function addressCheck(bool $value,string $message):void{if(!$value)throw new RuntimeException($message);}
$conn=DB::connection();$library=new SiteImageLibrary($conn);
$before=DB::query('SELECT name,value FROM preferences ORDER BY id')->fetchAll();$beforeSettings=DB::query('SELECT name,value FROM cms_site_settings ORDER BY name')->fetchAll();
function addressFooter(PDO $conn):string{
 $prefs=DB::run($conn,'SELECT name,value FROM preferences')->fetchAll(PDO::FETCH_KEY_PAIR);$baseURL='https://dev-djoli.witecanvas.com';
 ob_start();include __DIR__.'/../../includes/footer.php';return ob_get_clean();
}
$conn->beginTransaction();
try{
 $global=siteGlobalSettings($conn);
 $values=['email'=>$global['email'],'signup_url'=>$global['signup_url'],'facebook_url'=>$global['facebook_url'],'tagline'=>$global['tagline'],
    'address1'=>'  12 Example & <House>  ','address2'=>' Suite 2 ','town'=>'Kendal','county'=>'Cumbria','postcode'=>'LA9 1AA'];
 $save=static function(array $values)use($conn,$library):void{$library->saveGlobal(['revision'=>SiteImageLibrary::revision(siteGlobalSettings($conn))]+$values);};
 $save($values);$saved=siteGlobalSettings($conn);
 addressCheck(siteGlobalAddressLines($saved)===['12 Example & <House>','Suite 2','Kendal','Cumbria','LA9 1AA'],'Address save/load/order failed');
 $html=addressFooter($conn);addressCheck(str_contains($html,'12 Example &amp; &lt;House&gt;<br>Suite 2<br>Kendal<br>Cumbria<br>LA9 1AA'),'Footer address missing or unescaped');
 $values['address1']='';$values['address2']='';$values['postcode']='';$save($values);
 $html=addressFooter($conn);addressCheck(str_contains($html,'class="feature-footer-address">Kendal<br>Cumbria</div>'),'Blank fields left empty lines or labels');
 addressCheck(getAddressShort(['prefTown'=>'Kendal','prefCounty'=>'Cumbria'])==='Kendal<br>Cumbria','Contact address has a leading blank line');
 addressCheck(getAddressShort(['prefAddress1'=>'<House> & Co'])==='&lt;House&gt; &amp; Co','Contact address is not escaped');
 $values['town']=' ';$values['county']='';$save($values);
 addressCheck(siteGlobalAddressLines(siteGlobalSettings($conn))===[],'Whitespace address not treated as blank');
 addressCheck(!str_contains(addressFooter($conn),'class="feature-footer-address"'),'Empty address container remained visible');
 foreach(['address1'=>"First\nSecond",'postcode'=>str_repeat('A',33)] as $key=>$bad){$badInput=$values;$badInput[$key]=$bad;$blocked=false;try{$save($badInput);}catch(RuntimeException $error){$blocked=true;}addressCheck($blocked,'Invalid address field accepted');}
}finally{$conn->rollBack();}
addressCheck(DB::query('SELECT name,value FROM preferences ORDER BY id')->fetchAll()===$before,'Address test changed preferences');
addressCheck(DB::query('SELECT name,value FROM cms_site_settings ORDER BY name')->fetchAll()===$beforeSettings,'Address test changed settings');
echo "PASS: five address fields save/load, trimming, ordering, escaped footer/contact output, blank fields skipped, fully empty address hidden, validation and unchanged source settings. All changes rolled back.\n";
