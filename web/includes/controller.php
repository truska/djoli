<!-- START controller -->
<?php
// Get database
require __DIR__ . '/../../private/bootstrap.php';
include("includes/functions.php");

$debug = 'No';
if($debug != 'No' AND $debug != 'Yes') {
echo "<p>Debug: = ".$debug."</p>";
}
//Get Page URL
$pageURL = $_GET['url'] ?? '';
$pageURL = rtrim($pageURL, '/');

/* 2nd level urls and variables */

$pagenumber = basename($pageURL);
//echo "Page Number = " . $pagenumber . "<br>" ;
$segs = explode('/', $pageURL);

foreach ($segs as $key => $value) {
	$segs[$key] = securityCheck($value);
}

if ($debug == 'Yes') {
   echo "<p>Debug = ".$debug."</p>";
   echo "segs[0] = " . $segs[0] . "<br>";
   echo "segs[1] = " . $segs[1] . "<br>";
   echo "segs[2] = " . $segs[2] . "<br>";
   echo "segs[3] = " . $segs[3] . "<br>";
   echo "segs[4] = " . $segs[4] . "<br>";
   echo "segs[5] = " . $segs[5] . "<br>";
   echo "new url = " . $newpageURL = $segs[0] . "/" . $segs[1] . "<br>";
   echo "Page URL = " . $$pageURL . "<br>";
   echo "<hr>Gets:<br>";
   var_dump($_GET);
   foreach ($_GET as $getParam => $value) {
      echo $getParam . ' = ' . $value . PHP_EOL;
   }
}

// ---- Require controllers class ----
// include_once "controllers/paypal.php"; // Not needed on this site

//include("includes/inc-guestlogin.php"); // (move from  header.php)

if ($debug == 'Yes') {
   echo "<p><strong>Check DB Connection </strong><br>";
   $selecttest = "SELECT * FROM `preferences` ";
   echo "select for test : " . $selecttest . "<br>";
   $querytest = DB::run($conn, $selecttest);
   while ($rowtest = ($querytest)->fetch(PDO::FETCH_ASSOC)) { {
         echo "id " . $rowtest["id"] . ": " . $rowtest["name"] . " = " . $rowtest["value"] . "<br> ";
      }
   }
}
echo "</p>";
// Load Functions
$prefs = loadPrefs($conn);

//Deleted as all ref removed - testing - see alos functions.php - function commented out as well
// $prefshop = loadShopPrefs($conn);   
$preftext = loadShopText();
//$prefShopTextV2 = loadShopTextV2();

if ($debug == 'Yes') {
   echo "<p><strong>Check Functions</strong><br>";
   echo "Main Function Company Name: " . getCompanyName($prefs) . "<br>";
   echo "Shop Text: " . $preftext['emptycart'] . "<br>";
}
// Set up Global Debug
$GlobalDebug = 'No';
if (
   $prefs['prefFooterDebugOn'] == 'Yes'
   or $_SERVER['REMOTE_ADDR'] == $prefs['prefTruskaIP']
   or $_SERVER['REMOTE_ADDR'] == $prefs['prefCoderIP']
   or $_SERVER['REMOTE_ADDR'] == $prefs['prefClientIP']
   or $_SERVER['REMOTE_ADDR'] == $prefs['prefClient1IP']
) {
   $GlobalDebug = 'Yes';
}

// Check For SSL (as set in Prefs) and et up base URL for all internal links
require_once __DIR__ . '/site-origin.php';
$baseURL = siteOrigin(($prefs['prefSSL'] ?? 'No') === 'Yes');
if ($debug == 'Yes') {
   echo "<p><strong>Check URL</strong><br>SSL = " . $prefs['prefSSL'] . "<br>baseURL = " . $baseURL . "</p>";
}
// Select Page  
$querypage = DB::query('SELECT * FROM pages WHERE slug = ?', [$segs[0]]);
$rowpage = $querypage->fetch();
if (!$rowpage) {
   http_response_code(404);
   echo '<title>Page not found</title></head><body><h1>Page not found</h1></body></html>';
   exit;
}
// Review detail URLs must resolve to one published testimonial.
if ($segs[0] === 'dj-oli-review' && isset($segs[1]) && $segs[1] !== '') {
    $routeReviewId = filter_var($segs[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$routeReviewId || !DB::query("SELECT id FROM testimonial WHERE id=? AND showonweb='Yes' AND archived=0", [$routeReviewId])->fetchColumn()) {
        http_response_code(404);
    }
}
$slugID = $rowpage['id'];
$showmenu = $rowpage['showmenu'] ?? null;
if ($debug == 'Yes') {
   echo "<p><strong>Select Page</strong><br>SQL = " . $selectpage . "<br>Page/Slug ID = " .  $slugID . " -|- " . $rowpage['name'] . "</p>";
}

// Select Page layout
$selectLayout = "SELECT * FROM `layout` WHERE `id` = '" . $rowpage["layout"] . "' ";
$queryLayout = DB::run($conn, $selectLayout);
$rowLayout = ($queryLayout)->fetch(PDO::FETCH_ASSOC);
$pageLayout = $rowLayout["url"];
if ($debug == 'Yes') {
   echo "<p><strong>Page layout</strong><br>id = " . $rowpage["layout"] . " | " . $pageLayout . "</p>";
}

// Home Page
if ($prefs['prefHomePage'] == $rowpage['id']) {
   $homePage = "Yes";
} else {
   $homePage = "No";
}
$selectHomePage = "SELECT * FROM `pages` WHERE `id` = " . $prefs['prefHomePage'] . " ";
$queryHomePage = DB::run($conn, $selectHomePage);
$rowHomePage = ($queryHomePage)->fetch(PDO::FETCH_ASSOC);

$homePageURL = $rowHomePage["slug"];
if ($debug == 'Yes') {
   echo "<p><strong>Home Page</strong><br>Is this Home page = " . $homePage . " | Home Page Slug =  " . $homePageURL . "</p>";
}

// Banners
// Page top banner via Banner table
$selectbannerpage = "SELECT * FROM `banner` WHERE `page` = '" . $rowpage['id'] . "' AND `showonweb` = 'Yes' ORDER BY `sort` LIMIT 1 ";
$querybannerpage = DB::run($conn, $selectbannerpage);
$rowbannerpage = ($querybannerpage)->fetch(PDO::FETCH_ASSOC);
$pagetopbannerbg = $rowbannerpage['image'] ?? '';

if ($debug == 'Yes') {
   echo "<p><strong>Banners</strong><br>Top Banner = " . $pagetopbannerbg . "</p>";
}
// Product Image Folders
$lg = $prefs['prefImageFolderLarge'] ?? '';
$md = $prefs['prefImageFolderMedium'] ?? '';
$sm = $prefs['prefImageFolderSmall'] ?? '';
$xs = $prefs['prefImageFolderThumbnail'] ?? '';
if ($debug == 'Yes') {
   echo "<p>";
   echo "Product Images folders<br>";
   echo "Large = " . $lg . " | Medium = " . $md . " | Small = " . $sm . " | Thumbnail = " . $xs . "";
   echo "</p>";
}

// Page Background
if ($rowpage['imagebg']) {
   $pageBackground = $rowpage['imagebg'];
} else {
   $pageBackground = 'bgdefault.jpg';
}
if ($debug == 'Yes') {
   echo "<p><strong>Background Image</strong><br>Image file name = " . $pageBackground . "</p>";
}
// Set Currency
if (!empty($prefs['prefCurSym1'])) {
   $Curr = $prefs['prefCurSym1'];
}
if (!empty($prefs['prefCurrency'])) {
   $Currency = $prefs['prefCurrency'];
}
$collection = $prefs["prefCollection"] ?? "";
?>
<!-- END controller -->