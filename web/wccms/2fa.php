<?php
ob_start();
$toast = [];
$pageType = '' ; // Used to prevent controller/formField.php from Loading on Preference editing page(s)
require_once (__DIR__ . '/setting/main-top-files.php');

$pendingLogin = $_SESSION['cms_login_pending'] ?? null;
if (!$pendingLogin || $pendingLogin['expires'] <= time()
    || !hash_equals($pendingLogin['username'], (string) ($_GET['u'] ?? ''))) {
   unset($_SESSION['cms_login_pending']);
   header('Location: ' . $BASE_URL . '/wccms/index.php');
   exit;
}

if (isset($_POST['submit2fa'])) {
   $username = trim(DB::escape(DB::connection(), $_GET["u"]));
   $code = trim(DB::escape(DB::connection(), $_POST["2fa"]));

   $user = new CMSUser($username);
   $check2fa = $user->check2fa($username, $code);
   $recordnumber = (int) ($user->getUser()['id'] ?? 0);

   $logtable = "N/A";
   $action = "2fa CHECK" ;
   $sqlquery = "N/A";
   $notes = "User 2FA Checked" ;

   if ($check2fa['status'] == 200 && $user->getUser() && empty($user->getUser()['archived'])) {
      $resuser = $user->getUser();
      $fname = $resuser["firstname"];
      $lname = $resuser["surname"];
      $full = "$fname $lname";
      $rememberOk = CmsRememberLogin::completeLogin($resuser, $pendingLogin['remember']);

      saveLogV2($username, $action, $sqlquery, $logtable, 'SUCCESS', $notes, $recordnumber);


      $user->delete2fa($username);

      $toast[] = array(
         "message" => $rememberOk ? $check2fa['msg'] : 'Login successful. Seven-day login could not be enabled; please contact your administrator.',
         "type" => "success",
         "redirect" => "$BASE_URL/wccms/dashboard.php",
      );
   } else {

      saveLogV2($username, $action, $sqlquery, $logtable, 'FAIL', $notes, $recordnumber);

      $toast[] = array(
         "message" => $check2fa['msg'],
         "type" => "error",
      );
   }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="utf-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta name="description" content="2fa verification - wITeCanvas CMS">
   <meta name="author" content="wITeCanvas">
   <meta name="keyword" content="wITeCanva, cms, truska, digita">
   <link rel="shortcut icon" href="img/favicon.html">
   <meta name="robots" content="noindex, nofollow">

   <title>2fa verification - wITeCanvas CMS</title>

   <!-- Bootstrap core CSS -->
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
   <link href="css/bootstrap-reset.css" rel="stylesheet">
   <!--external css-->
   <link href="js/font-awesome/css/font-awesome.css" rel="stylesheet" />
   <!-- Custom styles for this template -->
   <link href="css/style.css" rel="stylesheet">
   <link href="css/style-responsive.css" rel="stylesheet" />
   <script src="/wccms/js/Toast.js"></script>
<?php require_once __DIR__ . '/../../private/DevelopmentBanner.php'; renderDevelopmentBannerHead(); ?>
<link rel="stylesheet" href="/wccms/css/auth.css?v=<?= filemtime(__DIR__ . '/css/auth.css') ?>">
</head>

<body class="login-body cms-auth-page">
<?php renderDevelopmentBanner(); ?>
   <div class="container">
      <form class="form-signin" method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>?u=<?= htmlspecialchars(rawurlencode($pendingLogin['username']), ENT_QUOTES, 'UTF-8'); ?>">
         <h2 class="form-signin-heading">Verify your sign-in</h2>
         <div class="login-wrap">
            <p class="auth-intro">Enter the verification code sent to your email.</p>
            <?php if (!empty($toast) && ($toast[0]['type'] ?? '') === 'error'): ?><div class="auth-notice" role="alert">That code was not accepted. Please try again.</div><?php endif; ?>
            <div class="form-group">
               <label class="auth-field-label" for="verification-code">Verification code</label>
               <input type="text" class="form-control" id="verification-code" name="2fa" placeholder="6-digit code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
            </div>
            <button class="auth-primary-button" type="submit" name="submit2fa">Confirm</button>
         </div>
      </form>
   </div>

   <!-- js placed at the end of the document so the pages load faster -->
   <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
   <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

   <script>
      $(document).ready(function () {
         <?php
         if (count($toast) > 0) {
            echo "const toast = new Toast('" . $toast[0]['message'] . "', '" . $toast[0]['type'] . "');";
            echo "toast.show();";
            if ($toast[0]['redirect']) {
               echo "setTimeout(() => { 
                  window.location.href = '{$toast[0]['redirect']}'; 
               }, 4000);";
            }
         }
         ?>
      });
   </script>
</body>
</html>