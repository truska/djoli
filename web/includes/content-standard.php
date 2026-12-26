<!-- START content-standard [8] -->
<style>
.embed-container { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; max-width: 100%; } 
.embed-container iframe, .embed-container object, .embed-container embed { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
</style>	

<?php
	//  Set Col widths	
	error_log("Standard: Start Content Standard Layout #8");

		echo "<div class='col-lg-12 mainbody' style=''>" ; // Heading across full width
			if ($rowcontent["showheading"] == 'Yes' )
			{
				echo "<h1>"	. $rowcontent["heading"] . "</h1>" ;
			}

			echo "<div class='row'>" ; 

				// check div after this - set div for left hand column
					if ($rowcontent["left_width"] == '50%') {echo "<div class='col-lg-6  col-md-6 col-sm-6 col-xs-12 body-area-left'>" ; } 
					if ($rowcontent["left_width"] == '60%') {echo "<div class='col-lg-8  col-md-8 col-sm-6 col-xs-12 body-area-left'>" ; } 
					if ($rowcontent["left_width"] == '70%') {echo "<div class='col-lg-9  col-md-7 col-sm-8 col-xs-12 body-area-left'>" ; } 
					if ($rowcontent["left_width"] == '80%') {echo "<div class='col-lg-10 col-md-7 col-sm-6 col-xs-12 body-area-left'>" ; }
					if ($rowcontent["left_width"] == '100%') {echo "<div class='col-lg-12 col-md-12 col-sm-12 col-xs-12 body-area-left'>" ; }

						if ($rowcontent["subheading"])
						{
							echo "<h2>"	. $rowcontent["subheading"] . "</h2>" ;
						}
						echo ""	. $rowcontent["text"] . "" ;
						if ($prefs["prefDeBug"] == 'Yes') 
						{
							//	echo "<br>Content id = "	. $rowcontent["id"] . "<br>" ;
						}

					echo "</div>" ;
					// END OF LEFT COL
					
					// START OF RIGHT COL - set div for right hand column
					if ($rowcontent["left_width"] == '50%') {echo "<div class='col-lg-6 col-md-6 col-sm-6 col-xs-12 body-area-right'>" ;}
					if ($rowcontent["left_width"] == '60%') {echo "<div class='col-lg-4 col-md-4 col-sm-6 col-xs-12 body-area-right'>" ;} 			
					if ($rowcontent["left_width"] == '70%') {echo "<div class='col-lg-3 col-md-5 col-sm-4 col-xs-12 body-area-right'>" ;} 		
					if ($rowcontent["left_width"] == '80%') {echo "<div class='col-lg-2 col-md-5 col-sm-6 col-xs-12 body-area-right'>" ;} 			
					if ($rowcontent["left_width"] == '100%') {echo "<div class='col-lg-12 col-md-12 col-sm-12 col-xs-12 body-area-right'>" ;} 			
						if ($rowcontent["subheading1"])
						{
							echo "<h2>"	. $rowcontent["subheading1"] . "</h2>" ;
						}

					?>
<?php
						if ($rowcontent["video"])	
						{
							echo "<div class='embed-container'>" ;
								echo "<iframe title='vimeo-player' src='https://player.vimeo.com/video/".$rowcontent["video"]."' frameborder='0' allowfullscreen></iframe>" ;
							echo "</div>";
						}

                        include __DIR__ . '/content-images.php';

						if ($rowcontent["text1"])	
						{
							echo ""	. $rowcontent["text1"] . "" ;
						}

				echo "</div>" ; 

			//echo "</div>" ; 

		echo "</div>" ;

?>
</div> <!-- End Container -->


<!-- END content-standard -->
		