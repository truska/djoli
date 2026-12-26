<?php
function savelog($userid, $page, $reason, $query, $other, $querysts, $orderno)
{
   require __DIR__ . '/../../private/bootstrap.php';
   $ip = $_SERVER['REMOTE_ADDR'];
   $ExactBrowserNameUA = $_SERVER['HTTP_USER_AGENT'];

   if (strpos(strtolower($ExactBrowserNameUA), "safari/") and strpos(strtolower($ExactBrowserNameUA), "opr/")) {
      // OPERA
      $ExactBrowserNameBR = "Opera";
   } else if (strpos(strtolower($ExactBrowserNameUA), "safari/") and strpos(strtolower($ExactBrowserNameUA), "chrome/")) {
      // CHROME
      $ExactBrowserNameBR = "Chrome";
   } else  if (strpos(strtolower($ExactBrowserNameUA), "msie")) {
      // INTERNET EXPLORER
      $ExactBrowserNameBR = "Internet Explorer";
   } else  if (strpos(strtolower($ExactBrowserNameUA), "firefox/")) {
      // FIREFOX
      $ExactBrowserNameBR = "Firefox";
   } else  if (strpos(strtolower($ExactBrowserNameUA), "safari/") and strpos(strtolower($ExactBrowserNameUA), "opr/") == false and strpos(strtolower($ExactBrowserNameUA), "chrome/") == false) {
      // SAFARI
      $ExactBrowserNameBR = "Safari";
   } else {
      // OUT OF DATA
      $ExactBrowserNameBR = "OUT OF DATA";
   }

   $sqlin = "INSERT INTO frontend_log (userid,page,reason,query,browser,date_time,ip_addr,other_info,querystatus,orderno) VALUES ($userid,'$page','$reason','$query','$ExactBrowserNameBR',now(),'$ip','$other','$querysts','$orderno')";
   $queryin = DB::run($conn, $sqlin);
}
