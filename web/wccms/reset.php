<?php
ob_start();
$toast = [];
$pageType = '';
include('setting/main-top-files.php'); 

if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
   $link = "https";
else
   $link = "http";
// Here append the common URL characters. 
$link .= "://";
// Append the host(domain name, ip) to the URL. 
$link .= $_SERVER['HTTP_HOST'];
// Append the requested resource location to the URL 
$link .= $_SERVER['REQUEST_URI'];

$proarray = explode("?", $link);
$resetCode = end($proarray);

$query = "SELECT * FROM `recoverpassword` 
WHERE `emailcode` = ?";
$result = DB::query($query, [$resetCode])->fetch(PDO::FETCH_ASSOC);

$validReset = $result !== false;
if ($validReset) {
   $email = $result["email"];
}

if ($validReset && isset($_POST['repwdSubmit'])) {
   $toast = [];
   $password = securityCheck($_POST['password']);
   $rePassword = securityCheck($_POST['repassword']);

   if ($password != $rePassword) {
      $toast[] = array(
         "message" => "Password and Re-Password are not the same",
         "type" => "error"
      );
   } else {
      $user = new CMSUser($email);

      try {
         $responseUpdate = $user->updatePassword($password);

         if ($responseUpdate['status'] == 200) {
            $deleteResetCode = $user->deleteResetCode($resetCode);

            if ($deleteResetCode['status'] == 200) {
               $toast[] = array(
                  "message" => $responseUpdate['msg'],
                  "type" => "success",
                  "redirect" => "$BASE_URL/wccms"
               );
            } else {
               $toast[] = array(
                  "message" => $deleteResetCode['msg'],
                  "type" => "error"
               );
            }
         } else {
            $toast[] = array(
               "message" => $responseUpdate['msg'],
               "type" => "error"
            );
         }
      } catch (\Exception $e) {
         $toast[] = array(
            "message" => $e->getMessage(),
            "type" => "error"
         );
      }
   }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="utf-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <meta name="description" content="">
   <meta name="author" content="wITeCanvas">
   <meta name="keyword" content="">
   <link rel="shortcut icon" href="img/favicon.html">
   <title>Password Reset | WiteCanvas CMS</title>
   <!-- Bootstrap core CSS -->
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
   <link href="css/bootstrap-reset.css" rel="stylesheet">
   <!--external css-->
   <link href="js/font-awesome/css/font-awesome.css" rel="stylesheet" />
   <!-- Custom styles for this template -->
   <link href="css/style.css" rel="stylesheet">
   <link href="css/style-responsive.css" rel="stylesheet" />
   <script></script>

   <script src="/wccms/js/Toast.js"></script>
<?php require_once __DIR__ . '/../../private/DevelopmentBanner.php'; renderDevelopmentBannerHead(); ?>
<?php include __DIR__ . '/../includes/password-controls.php'; ?>
<link rel="stylesheet" href="/wccms/css/auth.css?v=<?= filemtime(__DIR__ . '/css/auth.css') ?>">
</head>

<body class="login-body cms-auth-page">
<?php renderDevelopmentBanner(); ?>

   <div class="container">

      <?php if ($validReset): ?>
      <form autocomplete="off" class="form-signin validate-form" method="post" onsubmit="return validateForm()">
         <h2 class="form-signin-heading">Choose a new password</h2>
         <div class="login-wrap">
            <p class="auth-intro">Enter and confirm your new password below.</p>
            <label class="auth-field-label" for="password1">New password</label>
            <input type="password" autocomplete="new-password" class="form-control" name="password" placeholder="Secure password" id="password1" autofocus>
            <label class="auth-field-label" for="repassword">Confirm new password</label>
            <input type="password" autocomplete="new-password" class="form-control" name="repassword" placeholder="Repeat the password" id="repassword">

            <button class="btn btn-lg btn-login btn-block" type="submit" name="repwdSubmit">Reset password</button>
         </div>
      </form>
      <?php else: ?>
      <div class="form-signin">
         <h2 class="form-signin-heading">Password reset</h2>
         <div class="login-wrap">
            <div class="auth-notice" role="status">This reset link is invalid or has already been used. Please request a new one.</div>
            <a class="auth-primary-button" href="/wccms/index.php">Back to sign in</a>
         </div>
      </div>
      <?php endif; ?>
   </div>

   <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
   <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

   <script>
      function validateForm() {
         const password = document.querySelector('#password1').value;
         const confirm_password = document.querySelector('#repassword').value;

         if (password == "" || confirm_password == "") {
            const toast = new Toast("Password and Retype-Password are required", "error");
            toast.show();
            return false;
         } else {
            if (password != confirm_password) {
               const toast = new Toast("Passwords do not match", "error");
               toast.show();
               return true;
            }
         }
      }

      $(document).ready(function() {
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
<!-- END reset -->