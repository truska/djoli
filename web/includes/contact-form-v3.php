<!-- START contact-form-v3 -->
<?php
if($formid) {
   
}
else
{
$formid = 1 ;
}
?>
<?php
		ini_set('log_errors', 1);
		ini_set('error_log', './php-error.log');
		error_reporting(E_ALL);

		error_log("Here we go");
?>
<script src="https://cdn.tiny.cloud/1/<?php echo $prefs["prefTinyMCE"]; ?>/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>

<style>
    .ohnohoney{
        opacity: 0;
        position: absolute;
        top: 0;
        left: 0;
        height: 0;
        width: 0;
        z-index: -1;
    }
    .smalllable {
        font-size: 10px;
    }
</style>

<form class="cmxform" id="commentForm" method="post" action="contacthandler" data-top="contact-form|">


    <!-- Hidden Fields -->
    <input type="hidden" class="form-control" name="sourcepage" value="<?php echo $rowpage["slug"] ; ?>">
	<input type="hidden" class="form-control" name="sourceform" value="Contact>">
	
    <input type="hidden" class="form-control" name="upload" value="No">  <!-- No File Uploads afacilitated with this form -->

    <input type="hidden" class="form-control" id="captcha-token" name="token" value="">

    <input type="hidden" class="form-control" id="type" name="type" value="Contact"> 

    <!-- Honey Pot Fields -->
    <label class="ohnohoney" for="name"></label>
    <input class="ohnohoney" autocomplete="off" type="text" id="name" name="name" placeholder="Your name here">
    <label class="ohnohoney" for="email"></label>
    <input class="ohnohoney" autocomplete="off" type="email" id="email" name="email" placeholder="Your e-mail here">

    <?php
        // Get Form fields from Datbase
        $selectformfields = "SELECT * FROM `cms_contact_forms_fields` WHERE `contactformid` = ".$formid."  AND `showonweb` = 'Yes' AND `archived` = '0' ORDER BY `sort` ";
        $queryformfields = DB::run($conn, $selectformfields);
      //  $numformfields = mysqli_num_rows($queryformfields);


        while ($rowformfields = ($queryformfields)->fetch(PDO::FETCH_ASSOC) ) {

            // Set Up Variables
            if($rowformfields["required"] = 'Yes') {$required = 'required';} else {$required = '';}
            $selectedYes = '' ;
            $selectedNo = '' ;


            //Get Field type
            $selectfield = "SELECT `id`,`type`,`title` FROM `cms_field` WHERE `id` = ".$rowformfields["field"]."  AND `showonweb` = 'Yes' AND `archived` = '0' " ;
            $queryfield = DB::run($conn, $selectfield) ;
            $rowfield = ($queryfield)->fetch(PDO::FETCH_ASSOC) ;

            if($rowformfields["field"] != 25 ) {      //  Hidden Field
                echo "<div class='form-group'>" ;
                    echo "<label for='exampleInputEmail1'>".$rowformfields["title"]." <span class='smalllable'>".$rowfield["type"]." [".$rowfield["id"]."]</span></label>" ;
            }


                if(
                    $rowformfields["field"] == 1 OR      // VAR
                    $rowformfields["field"] == 7 OR        // Email
                    $rowformfields["field"] == 11 OR        // Search
                    $rowformfields["field"] == 12 OR       // Tele
                    $rowformfields["field"] == 14         // web
                    
                    ) 
                {      
                    echo "<input type='".$rowfield["type"]."' class='form-control $required' name='".$rowformfields["name"]."' placeholder='".$rowformfields["placeholder"]."'>" ;
                }
                
                if($rowformfields["field"] == 17 ) {      //  Simple Yes / No Select

                    if($rowformfields["selected"] == 'Yes') {$selectedYes = 'selected';$selectedYes = '';}
                    if($rowformfields["selected"] == 'No') {$selectedYes = ''; $selectedNo = 'selected';}

                    echo "<select name='".$rowformfields["name"]."' class='form-control'>" ;                            
                        echo "<option value='Yes' ".$selectedYes.">Yes</option>" ;
                        echo "<option value='No' ".$selectedNo.">No</option>" ;
                    echo "</select>" ;
                }

                if($rowformfields["field"] == 18 ) {      //  Select from a table
                    // Get options form table
                    $selecttableoptions = "".$rowformfields["sourcesql"]." " ;
                    $querytableoptions = DB::run($conn, $selecttableoptions) ;
                    $rowtableoptions = ($querytableoptions)->fetch(PDO::FETCH_ASSOC) ;

                    echo "<select name='".$rowformfields["name"]."' class='form-control'>" ;
                        while ($rowtableoptions = ($querytableoptions)->fetch(PDO::FETCH_ASSOC) ) {                    
                            echo "<option value='".$rowtableoptions["id"]."'>".$rowtableoptions["name"]."</option>" ;
                        }
                    echo "</select>" ;
                }

                if($rowformfields["field"] == 19 ) {      //  Text Area Formattable [TinyMCE]
                    echo "<textarea class='form-control' id='basic' name='".$rowformfields["name"]."' rows='".$rowformfields["textarearows"]."'></textarea>" ;
                }

                if($rowformfields["field"] == 20 ) {      //  Text Area Plain
                    echo "<textarea class='form-control' id='message' name='".$rowformfields["name"]."' rows='".$rowformfields["textarearows"]."'></textarea>" ;
                }


                if($rowformfields["field"] == 26 ) {      //  Submit Button = with optinal Captcha

                        if( $prefs['prefCaptcha'] == 'Yes')     //  CAPTCHA
                        {
                            if($prefs['prefCaptchaVer'] == 2){ 
                            ?>
                                <div class="g-recaptcha required" id="recaptcha" data-sitekey="<?php echo $prefs['prefCaptchaSiteKeyV2'] ; ?>"style="display: block;"></div>
                                <p style="color:red;" id="error-recaptcha"></p>
                            <?php 
                            }
            
                            if($prefs['prefCaptchaVer'] == 3) { 
                            ?>
                                <script src="https://www.google.com/recaptcha/api.js?render=<?php echo $prefs['prefCaptchaSiteKeyV3'] ; ?>"></script>
                                    <script>
                                    grecaptcha.ready(function() {
                                        grecaptcha.execute('<?php echo $prefs['prefCaptchaSiteKeyV3'] ; ?>', {action: 'homepage'}).then(function(token) {
                                        document.getElementById("captcha-token").value = token;
                                        });
                                    });
                                    </script>
                            <?php 
                            }
            
                            echo "<input type='hidden' class='form-control' name='prefCaptcha' value='yes'>";
                        //   echo "<h5>Captcha Ver: ".$prefs["prefCaptchaVer"]."<h5>" ;
                            //  echo "<h5>Captcha sitekey2: ".$prefs['prefCaptchaSiteKeyV2']."<h5>" ;
                            //  echo "<h5>Captcha sitekey3: ".$prefs['prefCaptchaSiteKeyV3']."<h5>" ;
                        }
                        else
                        {
                            echo "<input type='hidden' class='form-control' name='prefCaptcha' value='no'>";
                        }    

                        
                    
                    // echo "<h5>Captcha: ".$prefs["prefCaptcha"]."<h5>" ;
                    

                    echo "<p>" ;
                        echo "<input class='submit btn btn-success' id='btn-validate' type='".$rowfield["type"]."' value='".$rowformfields["name"]."'>" ;
                    echo "</p>" ;
                }
                
            if($rowformfields["field"] != 25 ) {      //  Hidden Field
                echo "</div>" ;
            }
        }

    ?>
    <!--
            <div class="form-group">
                <label for="exampleInputEmail1">Your Name</label>
                <input type="text" class="form-control required" name="realname" placeholder="Your Name">
                <span class="error" id="nameError" >Name can only contain alpha-numeric characters</span>
            </div>   
            <div class="form-group">
                <label for="exampleInputEmail1">Company</label>
                <input type="text" class="form-control required" name="company" placeholder="Company/Business Name if applicable">
                <span class="error" id="companyError" >Company can only contain alpha-numeric and selected characters</span>

            <div class="form-group">
                <label for="exampleInputEmail1">Email Address</label>
                <input type="email" class="form-control required" id="eemail" name="actemail" placeholder="Email Address">
                <span class="error" id="emailError" >Enter valid Email Address </span>
            </div>
            
            <div class="form-group">
                <label for="exampleInputEmail1">Contact Number</label>
                <input type="tel" class="form-control required" id="contact" name="tele" placeholder="Telephone">
                <span class="error" id="contactError" >Telephone Day can only contain numeric characters</span>
            </div>

            <div class="form-group">
                <label for="exampleInputEmail1">Postcode</label>
                <input type="text" class="form-control required" id="exampleInputEmail1" name="postcode" placeholder="Postcode">
            </div>

            <div class="form-group">
                <label for="exampleInputEmail1">Message or Question</label>
                <textarea class="form-control"  id="message" name="message" rows="5"></textarea>
                <span class="error" id="messageError" >Messages can only contain alpha-numeric and selected characters</span>
            </div>
        -->
            <!--
            <div class="form-group">
                <label>Mailing List:<br>
                    <input type="checkbox" name="gdpr" value="Yes" style="width:auto;" checked></label>
                    <span style="font-weight:500">
                        <?php echo $preftext['formmaillist'] ; ?> 
                    </span><br><br>
            </div>
            -->
            <!--    CAPTCHA -->
            <?php 		
            /*			  
                if( $prefs['prefCaptcha']=='Yes')
                {
                if($prefs['prefCaptchaVer']==2){ ?>
                    <div class="g-recaptcha required" id="recaptcha" data-sitekey="<?php echo $prefs['prefCaptchaSiteKey'] ; ?>"style="display: block;"></div>
                    <p  style="color:red;" id="error-recaptcha"></p>
                <?php 
                }

                if($prefs['prefCaptchaVer']==3) { ?>
                    <script src="https://www.google.com/recaptcha/api.js?render=<?php echo $prefs['prefCaptchaSiteKeyV3'] ; ?>"></script>
                        <script>
                        grecaptcha.ready(function() {
                            grecaptcha.execute('<?php echo $prefs['prefCaptchaSiteKeyV3'] ; ?>', {action: 'homepage'}).then(function(token) {
                                document.getElementById("captcha-token").value = token;
                            });
                        });
                        </script>
                <?php 
                }

                echo "<input type='hidden' class='form-control' name='prefCaptcha' value='yes'>";
                }
                else
                {
                echo "<input type='hidden' class='form-control' name='prefCaptcha' value='no'>";
                }
                */
            ?>
        <!--     <p>
                <input class="submit btn btn-success" id="btn-validate" type="submit" value="Submit">
            </p>
        -->


</form>


<style type="text/css">
	.error {
    color: red;
    font-size: 12px;
    display: none;
    font-weight: bold;
}
</style>

	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>
	<script src="http://www.truskacms.co.uk/js/jquery.js"></script>
	<script src="http://www.truskacms.co.uk/js/jquery.validate.js"></script>
	<script>
		$( '#btn-validate' ).click(function(){
		  var $captcha = $( '#recaptcha' ),
		      response = grecaptcha.getResponse();
		  
		  	if (response.length === 0) {		  
		    	$( '#error-recaptcha').text( "reCAPTCHA is mandatory" );
			    if( !$captcha.hasClass( "error" ) ){
			      $captcha.addClass( "error" );
			    }
			    $("#commentForm").submit(function(e){
					e.preventDefault();
				});
		  	}
		  	else{		  
				$("#commentForm").submit(function(e){
					e.currentTarget.submit();
				});
			}
		});
		$().ready(function() {
			// validate the comment form when it is submitted
			jQuery.validator.addMethod("fname", function(value, element) {
			  return this.optional(element) ||  /[^ 0-9]/.test(value);
			}, "Name can only contain alpha-numeric characters.");

			jQuery.validator.addMethod("fcompany", function(value, element) {
			  return this.optional(element) ||  /[^ 0-9]/.test(value);
			}, "Company can only contain alpha-numeric and selected characters.");

			jQuery.validator.addMethod("fmsg", function(value, element) {
			  return this.optional(element) ||  /[^ 0-9]/.test(value);
			}, "Messages can only contain alpha-numeric and selected characters.");

			jQuery.validator.addMethod("fnumber", function(value, element) {
			  return this.optional(element) ||  /^[ 0-9-+]+$/.test(value);
			}, "Telephone can only contain numeric characters and minimum 10 numbers.");

			$("#commentForm").validate({
			rules: {
				lastname: "required",
				realname: {
					required: true,
					minlength: 3,
					fname: true
				},
				Company: {
					required: true,
					fcompany:true
				},
				tele: {
					required: true,
					minlength: 10,
					fnumber: true
				},
				email: {
					required: true,
					email: true
				},
				dogname: {
					fname: true,
				},
				dogbreed: {
					fname: true,
				},
				dogage: {
					fname: true,
				},
				message: {
					fmsg:true
				},
				agree: "required"
			},
			messages: {
				//realname: "Name can only contain alpha-numeric characters.",
				//Company: "Company can only contain alpha-numeric and selected characters.",
				email: "Enter valid Email Address",
				//tele: "Telephone can only contain numeric characters and minimum 10 numbers.",
			}
		});
		});
	</script>
	<script>
		tinymce.init({
			selector: 'textarea#basic',
			height: 300,
			plugins: [
				'advlist', 'autolink', 'lists',  'charmap', 'preview',
				'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
				'insertdatetime',  'table', 'help', 'wordcount'
			],
			toolbar: 'undo redo | blocks | ' +
			'bold italic backcolor | alignleft aligncenter ' +
			'alignright alignjustify | bullist numlist outdent indent | ' +
			'removeformat | help',
			content_style: 'body { font-family:Helvetica,Arial,sans-serif; font-size:16px }'
		});
	</script>

    <!--
        Basic plugins
        		plugins: [
				'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
				'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
				'insertdatetime', 'media', 'table', 'help', 'wordcount'
			],

        Basic toolbar
        	toolbar: 'undo redo | blocks | ' +
			'bold italic backcolor | alignleft aligncenter ' +
			'alignright alignjustify | bullist numlist outdent indent | ' +
			'removeformat | help',


        -->
    <!-- END contact-form-v3 -->