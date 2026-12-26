<?php
ob_start();
// Turn off error reporting
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);


$toast = [];
$pageType = '' ; // Used to prevent controller/formField.php from Loading on Preference editing page(s)
require_once (__DIR__ . '/setting/main-top-files.php');

if (isset($_SESSION['useremail']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
   header('Location: ' . $BASE_URL . '/wccms/dashboard.php');
   exit;
}

if (isset($_POST['submitReset'])) { // Reset password
   $toast = [];
   $email = securityCheck($_POST['resetEmail']);

   $sql = "SELECT * FROM `cms_adminlogin` 
   WHERE `username` = '$email'";
   $adminUser = (DB::query($sql))->fetch(PDO::FETCH_ASSOC);

   if ($adminUser !== false) { // User exists
      $sqlgetusercode = "SELECT * FROM `recoverpassword` 
      WHERE `email` = '$email'";
      $resrow = (DB::query($sqlgetusercode))->fetch(PDO::FETCH_ASSOC);

      if ($resrow !== false) {
         $resetCode = $resrow["emailcode"];
      } else {
         // Create a token with email+time
         $resetCode = md5($email . time());
         // Insert new reset code
         $sql = "INSERT INTO `recoverpassword` (`email`, `emailcode`) VALUES ('$email', '$resetCode')";
         $resultInsert = DB::query($sql);
      }

      // Send recovery email
      $to = $email;
      $subject = "{$prefs['prefCompanyName']} - Password Reset Email";
      $time = time();
      $headers = "MIME-Version: 1.0" . "\r\n";
      $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
      $headers .= "From: " . $prefs['prefManagerEmail'];

      $message = "<h3>Click link below Reset your account password for your CMS system </h3><h4><a href='$BASE_URL/wccms/reset.php?$resetCode'>Click Here </a></h4><h6>Thank you<br>wITeCanvas Admin Team</h6>";

      if (mail($to, $subject, $message, $headers)) {
         $toast[] = array(
            "message" => "Kindly Check your email",
            "type" => "success",
            "redirect" => "$BASE_URL/wccms"
         );
      }
   } else { // User not exists
      $toast[] = array(
         "message" => "Email not found",
         "type" => "error"
      );
   }
}

if (isset($_POST["sbt"])) {
   unset($_SESSION['cms_login_pending']);
   $username = trim(DB::escape(DB::connection(), $_POST["username"]));
   $password = trim(DB::escape(DB::connection(), $_POST["password"]));
   $passwordhash = md5($password);

   // Start new code | salva TDR
   $user = new CMSUser($username);

   // 1. send 2FA code
   $code = rand(100000, 999999);
   $from = $prefs['prefManagerEmail'];
   $to = $username;
   $isOk = $user->signIn($username, $passwordhash);
      
     // $username1 = $_SESSION["useremail"] ;
   
      if ($isOk && empty($user->getUser()['archived'])) { // Check credentials and account status

      $logtable = "cms_adminlogin";
      $action = "LogIn" ;
      $sqlquery = "N/A";
      $notes = "User LOGGED IN" ;
      $recordnumber = 0 ;


      if($prefs['pref2fa'] === 'Yes') { // check if 2FA enabled
         $notes = "User LOGGED IN with 2FA" ;
         session_regenerate_id(true);
         $account = $user->getUser();
         $_SESSION['cms_login_pending'] = [
            'username' => $account['username'], 'remember' => isset($_POST['stay_logged_in']),
            'expires' => time() + 600,
         ];
      
         // Proceed with the login with 2FA
         $save2fa = $user->save2fa($to, $code); // Save 2FA code to the database

         
         $response = $user->send2fa($from, $to, $code); // Send 2FA code to the user

         if ($response['status'] == 200) {
            $toast[] = array(
               "message" => "2FA code sent to your email",
               "type" => "success",
               "redirect" => "$BASE_URL/wccms/2fa.php?u=$username"
            );
         } 
         else 
         {
            $toast[] = array(
               "message" => "Error sending 2FA code",
               "type" => "error"
            );
         }
      }
      else
      {
         // Proceed with the login without 2FA
         $notes = "User LOGGED IN without 2FA" ;

         $resuser = $user->getUser();
         $username = $resuser["username"];
         $fname = $resuser["firstname"];
         $lname = $resuser["surname"];
         $recordnumber = $resuser["id"];
         $full = "$fname $lname";

         $rememberOk = CmsRememberLogin::completeLogin($resuser, isset($_POST['stay_logged_in']));

         saveLogV2($username, $action, $sqlquery, $logtable, 'SUCCESS', $notes, $recordnumber);

         $toast[] = array(
               "message" => $rememberOk ? "Login successful. Taking you to the dashboard." : "Login successful. Seven-day login could not be enabled; please contact your administrator.",
               "type" => "success",
               "redirect" => "$BASE_URL/wccms/dashboard.php" // Redirect to the dashboard or desired page
         );

      }
   }
   else 
   {     
      $logtable = "N/A";
      $action = "Login Attempt" ;
      $sqlquery = "N/A";
      $notes = "User Login Failed" ;
      $recordnumber = 0 ;

      saveLogV2($username, $action, $sqlquery, $logtable, 'FAILED', $notes, $recordnumber);
      echo "<script>alert('Invalid Username or Password!')</script>";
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
   <meta name="keyword" content="wITeCanvas CMS">
   <link rel="shortcut icon" href="img/favicon.html">
   <meta name='robots' content='noindex, nofollow'>
   

   <title>WiteCanvas CMS</title>

   <!-- Bootstrap core CSS -->
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
   <link href="css/bootstrap-reset.css" rel="stylesheet">
   <!--external css-->
   <link href="js/font-awesome/css/font-awesome.css" rel="stylesheet" />
   <!-- Custom styles for this template -->
   <link href="css/style.css" rel="stylesheet">
   <link href="css/style-responsive.css" rel="stylesheet" />
   <style>
      .form-signin { width:100%; max-width:420px; }
      .form-signin input[name="username"], .form-signin input[name="password"] { font-size:18px; line-height:1.4; }
      .stay-logged-in { display:flex; align-items:center; gap:8px; min-height:32px; margin:4px 0; padding:0; color:#263442; font-size:14px; cursor:pointer; }
      .stay-logged-in input { flex:0 0 18px; width:18px; height:18px; margin:0; }
      .stay-logged-in:focus-within { outline:3px solid #174ea6; outline-offset:2px; }
      #stay-logged-in-help { color:#555; font-size:12px; margin-bottom:12px; }
      #forgotPassword {
         border-radius: 10px;
         padding: 2rem;

      }
   </style>
   <script src="/wccms/js/Toast.js"></script>
<?php require_once __DIR__ . '/../../private/DevelopmentBanner.php'; renderDevelopmentBannerHead(); ?>
<?php include __DIR__ . '/../includes/password-controls.php'; ?>
</head>

<body class="login-body">
<?php renderDevelopmentBanner(); ?>

   <div class="container">

      <form class="form-signin" method="post">
         <h2 class="form-signin-heading">sign in now</h2>
         <div class="login-wrap">
            <input type="text" class="form-control" name="username" placeholder="User ID" autocomplete="username" aria-label="User ID" autofocus>
            <input type="password" class="form-control" name="password" placeholder="Password" autocomplete="current-password" aria-label="Password">

            <div class="remember-login-option"<?= isset($_SESSION['cms_remember_hash']) && (int) ($_SESSION['cms_remember_until'] ?? 0) > time() ? ' hidden' : '' ?>>
            <label class="stay-logged-in" for="stay-logged-in">
               <input type="checkbox" id="stay-logged-in" name="stay_logged_in" value="1" aria-describedby="stay-logged-in-help">
               <span>Stay logged in for 7 days</span>
            </label>
            <p id="stay-logged-in-help">Use this on your own device. Logging out ends it.</p>
            </div>
            <button class="btn btn-lg btn-login btn-block" type="submit" name="sbt">Sign in</button>
            <p style="font-size:12px; color:#555555;">Forgotten Password? <span
                  style="cursor: pointer; font-weight: bold;"
                  onclick="document.getElementById('forgotPassword').showModal()">CLICK HERE</span><br>or contact your
               manager or site admin</p>
         </div>

         <!-- Modal -->
         <div aria-hidden="true" aria-labelledby="myModalLabel" role="dialog" tabindex="-1" id="myModal"
            class="modal fade">
            <div class="modal-dialog">
               <div class="modal-content">
                  <div class="modal-header">
                     <h4 class="modal-title">Forgot Password ?</h4>
                     <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                     </button>
                  </div>
                  <div class="modal-body">
                     <p>Enter your e-mail address below to reset your password.</p>
                     <input type="text" name="email" placeholder="Email" autocomplete="off"
                        class="form-control placeholder-no-fix">

                  </div>
                  <div class="modal-footer">
                     <button data-dismiss="modal" class="btn btn-default" type="button">Cancel</button>
                     <button class="btn btn-success" type="button">Submit</button>
                  </div>
               </div>
            </div>
         </div>
      </form>

      <dialog id="forgotPassword">
         <form method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>">
            <h4>Insert your email to get a recovery email</h4>
            <div class="form-group">
               <label>Email:</label>
               <input type="text" class="form-control" name="resetEmail" placeholder="yoremail@domain.com" autofocus="">
            </div>
            <button class="btn btn-primary" type="submit" name="submitReset">Submit</button>
            <button class="btn btn-secondary" type="button"
               onclick="document.getElementById('forgotPassword').close()">Cancel</button>
         </form>
      </dialog>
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
               }, 2000);"; // Redirect delay
            }
         }
         ?>
      });
   </script>
</body>


</html>
<!-- END index -->