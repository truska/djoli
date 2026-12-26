<w-c data-top="FileName"></w-c>

<?php
if ($debug == 'Yes') {
	echo "<script>alert('Starts Spam Checker')</script>";
}

/*
	$ipdetails = file_get_contents('http://freegeoip.net/json/'.$_SERVER['REMOTE_ADDR']);
*/
// CHECK and Set IP Data - https://ipinfo.io/
$ipdetails = json_decode(file_get_contents("http://ipinfo.io/{$iplocation}/json"));

$ipcity = $ipdetails->city; // -> "Mountain View"
$ipregion_code = $ipdetails->region; // -> "Region Code"
$ipcountry_code = $ipdetails->country; // -> "Mountain View"
$ipzipcode = $ipdetails->postal; // -> "Mountain View"
$iploc = $ipdetails->loc; // -> "Mountain View"
$iptimezone = $ipdetails->timezone; // -> "Mountain View"

// IP Rules
//By Country/Region

//HoneyPot Rules
if ($alt3 != "" or $alt4 != "") {
	$spamCheck = $spamCheck + 30;
	$spamdebug = $spamdebug . " HoneyPot Failed (BOT) | " . $alt3 . " | " . $alt4 . " [" . $spamCheck . "]<br>";
} else {
	//$spamCheck = $spamCheck;  // No Change
	$spamdebug = $spamdebug . " HoneyPot Passed | " . $alt3 . " | " . $alt4 . " [" . $spamCheck . "]<br>";
}

// Get excluded country list
$selectspamcountry = "SELECT `allowform`, `formspamscore` FROM `country` 
WHERE `code` = '{$ipcountry_code}' ";

$queryspamcountry = DB::run($conn, $selectspamcountry);
$rowspamcountry = ($queryspamcountry)->fetch(PDO::FETCH_ASSOC);

$countrycheck = $rowspamcountry["allowform"];
$countryspamscore = $rowspamcountry["formspamscore"];

if ($countrycheck == 'No') {
	$spamCheck = $spamCheck + 101;
	$spamdebug = $spamdebug . " FAILED Banned Country Check by IP [" . $spamCheck . "]<br>";
} else {
	$spamCheck = $spamCheck + $countryspamscore;  // No Change
	//$spamdebug = $spamdebug . " Passed Not from Banned Country Check - But with " . $countryspamscore . " Spam Country points [" . $spamCheck . "]<br>";
}

// Any other spam from IP
$selectspamips = "SELECT DISTINCT `ip` FROM `contactforms` WHERE `spam` > 20  ";
$queryspamips = DB::run($conn, $selectspamips);
while ($rowspamips = ($queryspamips)->fetch(PDO::FETCH_BOTH)) {
	if ($iplocation == $rowspamips["ip"]) {
		$spamCheck = $spamCheck + 20;
		$spamdebug = $spamdebug . " Already a Spammer IP - " . $iplocation . " | " . $rowspamips["ip"] . " [" . $spamCheck . "]<br>";
	}
}

// Form Content Rules
//Check Name Field
//No numbers
$myString = $realname;

if (preg_match('~[0-9]+~', $myString)) {
	$spamCheck = $spamCheck + 2;
	$spamdebug = $spamdebug . " FAILED No digits in Name + 2 Points [" . $spamCheck . "]<br>";
} else {
	//$spamCheck = $spamCheck;  // No Change
	//$spamdebug = $spamdebug . " Passed No digits in Name [" . $spamCheck . "]<br>";
}

// Caps as last two digits but Not all in Caps - ie aBB would fail but ABB will pass
$checkString1 = substr($realname, -2);
$checkString2 = substr($realname, -3, 1);

if (ctype_upper($checkString1) and ctype_lower($checkString2)) {
	$spamCheck = $spamCheck + 3;
	$spamdebug = $spamdebug . " FAILED Cap check in Name + 3 Points [" . $spamCheck . "]<br>";
} else {
//	$spamCheck = $spamCheck; // No Change
	//$spamdebug = $spamdebug . " Passed Cap check in Name [" . $spamCheck . "]<br>";
}

//NO Link in Name
if (strpos($myString, 'http') > 0  or strpos($myString, 'https:') > 0) {
	$spamCheck = $spamCheck + 20;
	$spamdebug = $spamdebug . " FAILED Link in  Name + 20 Points [" . $spamCheck . "]<br>";
} else {
	//$spamCheck = $spamCheck; // No Change
	//$spamdebug = $spamdebug . " Passed No Link in Name [" . $spamCheck . "]<br>";
}

// Company Name Field
if ($company) {
	$myString1 = $company;
	//NO Link in Company
	if (strpos($myString1, 'http') > 0  or strpos($myString1, 'https:') > 0) {
	//	$spamCheck = $spamCheck + 20;
		$spamdebug = $spamdebug . " FAILED Link in  Company + 20 Points [" . $spamCheck . "]<br>";
	} else {
	//	$spamCheck = $spamCheck; // No Change
		//$spamdebug = $spamdebug . " Passed No Link in Company [" . $spamCheck . "]<br>";
	}
}

// Subject Line Rules

// Message content Rules
//Get words from database
$searchstring = $message;
$selectspamwords = "SELECT `word`, `score` FROM `spamwords` 
WHERE `showonweb` = 'No' ";
$queryspamwords = DB::run($conn, $selectspamwords);

while ($rowspamwords = ($queryspamwords)->fetch(PDO::FETCH_BOTH)) {
	$searchword = $rowspamwords["word"];
	$flag = stristr($searchstring, $searchword);
	
	if ($flag) {
		$spamCheck = $spamCheck + $rowspamwords["score"];
		$spamdebug = $spamdebug . " FAILED Bad Words check in Message - (" . $searchword . " + " . $rowspamwords["score"] . " Points) [" . $spamCheck . "]<br>";
		$spamdebug = $spamdebug . " Flag : [".$flag."] - <br>";
	} else {
	//$spamCheck = $spamCheck;
	//	$spamdebug = $spamdebug . " Passed Bad Word Check [".$searchword."] - [" . $spamCheck . "]<br>";
		$spamdebug = $spamdebug . " Flag : [".$flag."] - <br>";
	//	$spamdebug = $spamdebug . " Search String : [".$searchstring."] - Search Word : [".$searchword."] - <br>";
	}
}


//NO Link in Message
/*
if(strpos($searchstring, 'http:') > 0 OR strpos($searchstring, 'https:') > 0 ) {
	$spamCheck = $spamCheck + 10 ;
	$spamdebug = $spamdebug . " FAILED Link in  Message + 10 Points<br>" ;
} else {	
	$spamCheck = $spamCheck ; // No Change
	$spamdebug = $spamdebug . " Passed No Link in Message<br>" ;
}
*/

// Email containing check criteria will fail
$str = $email;
$pattern1 = "/ericjones/i";
$emailcheck1 = preg_match($pattern1, $str);
$emailcheckcount = $emailcheckcount + $emailcheck1;

$pattern2 = "/fiqtezecuj/i";
$emailcheck2 = preg_match($pattern2, $str);
$emailcheckcount = $emailcheckcount + $emailcheck2;


$pattern3 = "/57thetip/i";
$emailcheck3 = preg_match($pattern3, $str);
$emailcheckcount = $emailcheckcount + $emailcheck3;

if ($emailcheckcount > 0) {
	$spamCheck = $spamCheck + 30;
	$spamdebug = $spamdebug . " FAILED Targeted Email check [8] + 30 Points [" . $spamCheck . "]<br>/n";
} else {
	//$spamCheck = $spamCheck; // No Change
	//$spamdebug = $spamdebug . " Passed Targeted email [8] check OK [" . $spamCheck . "]<br>/n";
}

// Name containing check criteria will fail
$str = $realname;
$pattern1 = "/testing/i";
$namecheck1 = preg_match($pattern1, $str);
$namecheckcount = $namecheckcount + $namecheck1;

$pattern2 = "/fiqtezecuj/i";
$namecheck2 = preg_match($pattern2, $str);
$namecheckcount = $namecheckcount + $namecheck2;

if ($namecheckcount > 0) {
	$spamCheck = $spamCheck + 30;
	$spamdebug = $spamdebug . " FAILED Targeted Name [8] + 30 Points [" . $spamCheck . "]<br>/n";
} else {
	//$spamCheck = $spamCheck; // No Change
	//$spamdebug = $spamdebug . " Passed Targeted Name [8] check OK [" . $spamCheck . "]<br>/n";
}

// Tele starting with an 8 will fail
//$checkTele = substr($tele, 0,1);
if (substr($tele, 0, 1) == '8') {
	$spamCheck = $spamCheck + 20;
	$spamdebug = $spamdebug . " FAILED Tele [8] + 20 Points [" . $spamCheck . "]<br>";
} else {
//	$spamCheck = $spamCheck; // No Change
	//$spamdebug = $spamdebug . " Passed Tele [8] check OK [" . $spamCheck . "]<br>";
}

// Mobile starting with an 8 will fail
//$checkmobile = substr($tele, 0,1);
if (substr($mobile, 0, 1) == '8') {
	$spamCheck = $spamCheck + 20;
	$spamdebug = $spamdebug . " FAILED Mobile [8] + 20 Points [" . $spamCheck . "]<br>";
} else {
	//$spamCheck = $spamCheck; // No Change
	//$spamdebug = $spamdebug . " Passed Mobile [8] check OK [" . $spamCheck . "]<br>";
}

// REUSULT Passed back to Handler
$spamdebug = $spamdebug . "Final Spam Score = " . $spamCheck . "<br>";
?>
