<!-- START content-contact.php  Layout id= 9 -->
<script src='https://www.google.com/recaptcha/api.js'></script>
<script type="text/javascript" src="js/custom.js"></script>
<style>
   .topcontent {
      padding-top: 30px;
   }
</style>

<?php
$selectData = "SELECT `id`,`name`,`value` FROM `preferences` 
WHERE `name` = 'prefCaptcha' ";
$queryValue = DB::run($conn, $selectData);
$data = ($queryValue)->fetch(PDO::FETCH_ASSOC);

$selectData = "SELECT `id`,`name`,`value` FROM `preferences` 
WHERE `name` = 'prefCaptchaSeretKey' ";
$queryValue = DB::run($conn, $selectData);
$data1 = ($queryValue)->fetch(PDO::FETCH_ASSOC);

$selectData = "SELECT `id`,`name`,`value` FROM `preferences` 
WHERE `name` = 'prefCaptchaSiteKey' ";
$queryValue = DB::run($conn, $selectData);
$data2 = ($queryValue)->fetch(PDO::FETCH_ASSOC);
?>

<div class="contactcontent contet-<?php echo $rowcontent["id"]; ?>">
   <div class="container">
      <div class="row">
         <?php
         if ($contentcount == '1') {
            echo "<div class='col-md-6 topcontent'>";
            if ($rowcontent["showheading"] == 'Yes') {
               echo "<h1 class='titletext'>" . $rowcontent["heading"] . "</h1>";
            }
         }

         if ($contentcount > '1') {
            echo "<div class='col-md-6 '>";
            echo "<hr>";
            if ($rowcontent["showheading"] == 'Yes') {
               echo "<h2 class='titletext'>" . $rowcontent["heading"] . "</h2>";
            }
         }

         if ($rowcontent["subheading"]) {
            echo "<h3 class='titletext'>" . $rowcontent["subheading"] . "</h3>";
         }

         if ($rowpage["id"] == '1') // Home page
            echo "<div class='lgtext'>";

         echo $rowcontent["text"];
         //	<p class="text-center pt-1 pb-0">Slightle larger text in pare - to be used home page</p>

         if ($rowpage["id"] == '1') // Home page
            echo "</div>";
         //	echo "<p>Content id:" . $rowcontent["id"] . " | Content Count = " . $contentcount . "</p>" ;
         echo "<h3>hello</h3>";
         echo "<p><strong>" . getCompanyName($prefs) . "</strong></p>";
         echo "<p>" . getAddressShort($prefs) . "</p>";

         echo "<p><a href='tel:" . getTel2($prefs) . "'>";
         echo "<i class='fas fa-phone'></i>&nbsp;&nbsp;" . getTel1($prefs) . "";
         echo "</a></p>";
         echo "<p><a href='mailto:" . getEmail($prefs) . "'><i class='far fa-at'></i>&nbsp;&nbsp;" . getEmail($prefs) . "</a></p>";

         echo "</div>";
         ?>

         <div class="col-md-6 topcontent"> <!-- right col -->
            <?php
            if ($rowcontent["subhead2"]) {
               echo "<h2>"   . $rowcontent["subhead2"] . "</h2>";
            }
            if ($rowcontent["text2"]) {
               echo ""   . $rowcontent["text2"] . "";
            } {
               include("includes/contact-form-v3.php");
               echo "<hr>";
               //include("includes/contact-form.php"); 
               echo "<p>&nbsp;</p>";
            }
            ?>
         </div>
      </div>
   </div>
</div>

<!-- END content-contact.php -->