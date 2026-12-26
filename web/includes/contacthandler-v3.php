<?php
	//	ini_set('log_errors', 1);
	//	ini_set('error_log', './php-error.log');
	//	error_reporting(E_ALL);

	//	error_log("Here we go");
?>
<w-c data-top="contacthandlerv3|"></w-c>
<div class="container" data-top="contacthandlerv3|11">

   <style>
      .contact-response {
         background-color: transparent;
         color: #1a1a1a;
         margin-left: auto;
         margin-right: auto;
         margin-top: 100px;
         margin-bottom: 200px;
      }

   </style>

   <section class="row contact-response">
      <div class="col-lg-10 col-lg-offset-1 body-area-top" style='background-color: cadetblue; height:400px;' >

         <div class="row">

            <div class="col-xs-12 col-sm-12 col-md-12 contacthandler">
               <div class="row">
                  <div class="contacthandler">

                     <?php
                     /*Validating variables*/

			// Get Form fields from Datbase
			$selectformfields = "SELECT * FROM `cms_contact_forms_fields` WHERE `contactformid` = '1'  AND `showonweb` = 'Yes' AND `archived` = '0' ORDER BY `sort` ";
			$queryformfields = DB::run($conn, $selectformfields);
			$queryformfields1 = DB::run($conn, $selectformfields); // For setting variables
			$queryformfields2 = DB::run($conn, $selectformfields); // For Database Write
			$queryformfields3 = DB::run($conn, $selectformfields); // For Email
		//	$numformfields = mysqli_num_rows($queryformfields);

			if ($queryformfields) {
				$form_data = [];
				
				while ($rowformfields = ($queryformfields)->fetch(PDO::FETCH_ASSOC)) {
					$form_field_name = $rowformfields['name'];
					$database_field_name = $rowformfields['databasefield'];
					$database_field_title = $rowformfields['title'];
					if (isset($_POST[$form_field_name]) && !empty($database_field_name)) {
						$field_value = DB::escape($conn, $_POST[$form_field_name]);
						$form_data[] = [
							'form_field_name' => $form_field_name,
							'database_field_name' => $database_field_name,
							'database_field_title' => $database_field_title,
							'field_value' => $field_value
						];
					}
				}
				// Now you can use $form_data array which contains all the dynamic names and their sanitized values
				foreach ($form_data as $name => $value) {
					// Dynamically create variables
					${$name} = $value;
				}

			} else {
				echo "Error: " . DB::error($conn);
			}

			// set up some data handling for form to work
			$protect = $email ;
			$email = $actemail ;
			$type = $_POST['type'] ;
				  
                     // HoneyPot checkes -->
					 $protect = DB::escape($conn, $_POST['protect']);
                     $protect .= DB::escape($conn, $_POST['name']);
                     $protect .= DB::escape($conn, $_POST['email']);
					  
					  if($protect){$protectcheck = 'FAIL';}else{$protectcheck = 'PASS';}
					  
                     $file = $_FILES['uploaded_file'];

                     $sourcepage = $_POST["sourcepage"];
                     $sourceform = $_POST["sourceform"];
                     $sourceref = $_POST['sourceref'];  

                     $pageurl = $_POST['pageurl'];
					 $type = $_POST['type'] ;
					  
                     $sourceupload = $_POST['upload'];

                     $today = date("D M j Y G:i:s T"); // Sat Mar 10 17:16:18 MST 2001
                     $pagename = $_SERVER["PHP_SELF"] . " - " .  $_SERVER["REQUEST_URI"] . "";
                     $iplocation = $_SERVER['REMOTE_ADDR'];
                     $status = "Not Set";

					 $sourcesubject = "Web ". $type." Form" ;

                     // Check if the uploaded file is a PDF and within the size limit
                     if ($sourceupload == 'Yes') {
                        $checkResult = checkAttachment($file);
                        if ($checkResult !== true) {
                           echo $checkResult;
                        }
						 else
						{ 
                           // Upload the PDF file to the server
                           $uploadResult = uploadPDF($file);
                           if ($uploadResult['status'] !== true) {
                              echo $uploadResult['message'];
                           }
                        }
                     }
					  
					// Add captcha
					 if (isset($_POST['g-recaptcha-response'])) {
                         $captcha = $_POST['g-recaptcha-response'];
                      }

                     // Captcha 3 Integrated
                      $url = "https://www.google.com/recaptcha/api/siteverify";
                      $data = [
                         'secret' =>  $prefs['prefCaptchaSecretKeyVer3'],
                         'response' => $_POST['token'],
                         'remoteip' =>  $_SERVER['REMOTE_ADDR']
                      ];

                      $options = array(
                         'http' => array(
                            'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                            'method' => 'POST',
                            'content' => http_build_query($data)
                         )
                      );
					  
                      $context = stream_context_create($options);
                      $response = file_get_contents($url, false, $context);
                      $res = json_decode($response, true);

					  if ($res['success'] == true || $captcha != '' || $_POST['prefCaptcha'] != '') {
					  }
					  
					  if($_POST['prefCaptcha']=='yes') {
						  
						  
						  // ADD Local Spam Check
						  //Paid Option set in Preferences
                         // Spam Default 
						  $spamCheck = '0';

                      if ($prefs['prefIPSpamLookup'] == 'Yes') {
                            include("includes/contactspam.php");
                         }

						$today = date("D M j Y G:i:s T");               // Sat Mar 10 17:16:18 MST 2001
						$pagename = $_SERVER["PHP_SELF"] . " - " .  $_SERVER["REQUEST_URI"] . "" ;
						$iplocation = $_SERVER['REMOTE_ADDR'] ;
						  	
						// Write to Database
						  if ($spamCheck < $prefs['prefspamNoWrite']) {

							// Prepare arrays for columns and values
							$columns = [];
							$values = [];

							foreach ($form_data as $field) {
								if (!empty($field['database_field_name']) && !empty($field['field_value'])) {
									$columns[] = $field['database_field_name'];
									$values[] = $field['field_value'];
								}
							}

								// Define extra fields and their values
								$extra_names = ['ip', 'ipcountry','ipcountry_code','ipregion_code','ipcity','ipzipcode','iploc','iptimezone','spam','spamdebug','url','sourcepage','protect'];
								$extra_values = [$iplocation, $ipcountry_code,$ipcountry_code,$ipregion_code,$ipcity,$ipzipcode,$iploc,$iptimezone,$spamCheck,$spamdebug,$pageurl,$sourcepage,$protect];

								// Merge extra fields and values with the dynamic ones
								$columns = array_merge($columns, $extra_names);
								$values = array_merge($values, $extra_values);

								// Extract specific variables from the array
								$realname = '';
								$type = '';
								foreach ($form_data as $field) {
									if ($field['form_field_name'] == 'realname') {
										$realname = $field['field_value'];
									} elseif ($field['form_field_name'] == 'formfieldname') {
										//$type = $field['field_value'];
									}
								}

							//	echo "Extracted Realname: " . $realname . "<br>"; // Display the extracted value for debugging purposes
							//  echo "Extracted Type: " . $type . "<br>"; // Display the extracted value for debugging purposes

							if (!empty($columns) && !empty($values)) {
								$columns_string = implode(", ", $columns);
								$values_string = implode("', '", array_map(function($value) use ($conn) {
									return DB::escape($conn, $value);
								}, $values));

								$sqlcontact = "INSERT INTO `contactforms` ($columns_string) VALUES ('$values_string')";
							}

							//echo "<p>SQL Contact: ".$sqlcontact."</p>" ;
							  						  
							  $querycontact = DB::run($conn, $sqlcontact) ;
							
							  if($querycontact) {
									$contactid = (int) ($conn)->lastInsertId();
								//	echo "New record created successfully [".$contactid."]<br>";
									echo $status = "Written to DB id = ".$contactid."<br>" ;
								}
								else
								{
									echo "Error: " . $sqlcontact . "<br>" . DB::error($conn);
									echo $status = "NOT Written to DB" ;
								}
						  }
						 
						  if ($spamCheck <= $prefs['prefspamNoSend']) {
						  
							//SET UP SEND criteria / variable
							$eol = "\r\n"; // Correct EOL sequence for email headers
							$toemail = filter_var($prefs['prefManagerEmail'], FILTER_VALIDATE_EMAIL);
							$fromemail = filter_var($prefs['prefFromEmail'], FILTER_VALIDATE_EMAIL);
							$fromName = $prefs['prefSiteName'];
							$cc = filter_var($prefs['prefEmail'], FILTER_VALIDATE_EMAIL);
							$bcc = filter_var($prefs['prefBCCEmail'], FILTER_VALIDATE_EMAIL);
							$reply = '' ;

							$to =  $toemail ;
							$from = 'From: '. $fromName.' <'.$fromemail.'>'.$eol ;
							if ($reply) {
								$from .= 'Reply-to: ' . $reply . $eol;
							}
							if ($cc) {
								$from .= 'CC: ' . $cc . $eol;
							}
							if ($bcc) {
								$from .= 'BCC: ' . $bcc . $eol;
							}

							$warncol = '#000000';
							if($protectcheck == 'FAIL'){$warncol = 'red';}
							if($protectcheck == 'PASS'){$warncol = 'green';}
							if($spamCheck < 10){$warncolspam = 'green';}
							if($spamCheck > 9){$warncolspam = 'red';}
						  
						  // Send the email with the attachment
						 	$msg = "Web Site Form Submission<br>" ;
							$msg .= "Honeypot Check:  [<span style='color:".$warncol.";'>".$protectcheck."</span>] | ";
							$msg .= "Spam Check:  [<span style='color:".$warncolspam.";'>".$spamCheck."</span>]<br>";
							$msg .= "<table border=1 CELLPADDING=2 CELLSPACING=10 style='width:600px'>" ;
							foreach ($form_data as $field) {
								$msg .= "<tr><td>" . htmlspecialchars($field['database_field_title']) . "</td><td>" . htmlspecialchars($field['field_value']) . "</td></tr>";
							}

							// Add spam and IP stuff to bottom of email
							$msg .= '<tr><td>From IP</td><td>'.$iplocation."</td></tr>";
							$msg .= '<tr><td>IP Country</td><td>'.$ipcountry_code." | Allow: ".$countrycheck." with ".$countryspamscore." extra points</td></tr>";
							$msg .= '<tr><td>IP City</td><td>'.$ipcity."</td></tr>";
							$msg .= '<tr><td>IP Region</td><td>'.$ipregion_code."</td></tr>";
							$msg .= '<tr><td>IP Postcode</td><td>'.$ipzipcode."</td></tr>";
							$msg .= '<tr><td>IP Loc</td><td>'.$iploc."</td></tr>";
							$msg .= '<tr><td>IP Timeone</td><td>'.$iptimezone."</td></tr>";
							$msg .= '<tr><td>recaptcha</td><td>'.$prefs['prefCaptcha']." | ver: ".$prefs['prefCaptchaVer']." | ".$res['success']."</td></tr>";
							$msg .= '<tr><td>Protect (honeypot)</td><td>'. $protectcheck . " [" . $protect . "]</td></tr>";
							$msg .= '<tr><td>Status</td><td>'.$status."</td></tr>";
							$msg .= '<tr><td>Upload File</td><td>'.$sourceupload."</td></tr>";
							$msg .= '<tr><td>Spam Score</td><td>'.$spamCheck." - [ ".$prefs['prefspamNoSend']." | ".$prefs['prefspamNoWrite']."]</td></tr>";
							$msg .= '<tr><td>Contact Form ID</td><td>'.$contactid."</td></tr>";

						  	$msg .= "</table><br><br>" ;
						  	$msg .= "<hr>".$spamdebug."<hr>" ;
										  						 
							if ($prefs['prefIsDev'] == 'Yes') {
							   $subjectaffix = "<DEV> " . $prefs['prefPrefix'];
							}
							else
							{
							   $subjectaffix = $prefs['prefPrefix'];
							}

                        	$subject =  $sourcesubject . " - " . $realname . " [" . $subjectaffix . "]:-:[ ".$spamCheck." ]";
					 
						 	$message = $msg;
						  
							$attachment = dirname(__FILE__) . '/../wccms/uploadfiles/' . $uploadResult['file_name'];
						 	$attachment_name = $uploadResult['file_name'];
						 
							//echo "<br>Upload: ".$sourceupload."<br>" ;

							if ($sourceupload == 'Yes') {						 
								
								if (sendMailWithAttachment($to, $from, $subject, $message, $attachment, $attachment_name)) {
									echo '<br>'.$type.' Email sent successfully<br>';
									//   echo 'captcha: '.$_POST['prefCaptcha']."<br>";
									//   echo 'spam check: '.$spamCheck."<br>";
								} 
								else 
								{
								echo '<br>'.$type.' Job Email Failed to send the email<br>';
									//		echo 'captcha: '.$_POST['prefCaptcha']."<br>";
									//	echo 'spam check: '.$spamCheck."<br>";
									//	echo 'DB SQL: '.$spamCheck."<br>";
								}
							}
							else 
							{
															
								if (sendMailWithAttachment($to, $from, $subject, $message)) {
									echo "<br><span style='color:yellow'>".$type." Contact Email sent successfully</span><br>";
									} 
									else 
									{
									echo "<br><span style='color:red'>".$type." Contact Email FAILED to send the email</span><br>";
									}
							}
						}
						  
   							//      echo "<h2>Job Done</h2>" ;	
							$delay = 5 ;
							$url = $baseURL ."/" . $_POST["sourcepage"] . "" ;
							//$url = $baseURL ."/" .$pageurl ;
						  	if ($segs[1]) {$url .= "/".$segs[1] ;}
							//  echo "<p>back to built : ".$segs[1]."</p>" ;
						  	//echo "<p>bounce back URL : ".$url."</p>" ;


							echo "<meta http-equiv=\"Refresh\" content=\"" . $delay . "; URL=" . $url . "\">";

					  }
					  else
					  {
					  // Need code to handle failures
					  }

	
                     ?>
                  </div> <!-- End class contacthandler -->
               </div>
            </div>
         </div>

      </div>
   </section>
</div>

