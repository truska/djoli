<!-- START inc-guestlogin.php -->
<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$prefix = $prefs["prefPrefix"] ?? "";
$log = $prefs["prefFrontendLog"] ?? "No";
include("logrecord.php");

$page = $segs[0]; // get page name

if (!isset($_SESSION["userid"])) { // if user is not logged in
  $_SESSION["userid"] = 1; // set userid to 1 (guest)
  $orderno = date("jnyGis"); // set orderno to current date
  $_SESSION["orderno"] = "$orderno"; // set session orderno to orderno
} else {
  if (empty($_SESSION['orderno'])) {
    echo "New orderno: $orderno";
    $_SESSION["orderno"] = $orderno; // set session orderno to orderno
  }
}

if ($page == "cartv2" || $page == "checkout") { // if page is cartv2 or checkout
  $u = $_SESSION["userid"];

  if (!isset($_SESSION["check"])) { // if check is not set
    $_SESSION["check"] = "1";
  }

  $check = $_SESSION["check"];

  if (!isset($_SESSION['orderno']) && $u == "1"  && $check == "1") { // if orderno in session is not set, userid is 1 and check is 1
    //echo "<script>alert('no cookie value $check')</script>";
    $_SESSION["check"] = "2";
    echo "<script>
      alert('Browser Cookie issue, log in to continue'); 
      window.location='https://" . $_SERVER['HTTP_HOST'] . "/loginv2'
    </script>";
  } else {
    $_SESSION["check"] = "1";
  }
} 

?>
<!-- END inc-guestlogin.php -->