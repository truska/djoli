<!-- START footer -->
<?php
	include("includes/content-banner-home.php");
?>
<div class="footer footer-wrapper">
            <div class="container">
				
				
				
                <div class="row">
                    <div class="col-4 col-sm-4 col-md-3">
                        <div class="footer-menu">
                        
                        	<?php


								$selectfm1 = "SELECT * FROM `menu` WHERE `showonweb` = 'Yes' AND `footercol` = '1' ORDER BY `menu`";
								$queryfm1 = DB::run($conn, $selectfm1);
								$numfm1 = ($queryfm1)->rowCount();

							//	echo "Rows:" . $numfm1."<hr>" ;
								if ($numfm1 > 0) 
								{
									while ($rowfm1 = ($queryfm1)->fetch(PDO::FETCH_ASSOC) ) {
										// Look up URL

										$selectfm1slug = "SELECT `slug` FROM `pages` WHERE `id` = " . $rowfm1["page"] . " AND `showonweb` = 'Yes'";
										$queryfm1slug = DB::run($conn, $selectfm1slug);

										$rowfm1slug = ($queryfm1slug)->fetch(PDO::FETCH_ASSOC) ;
											echo "<p>"  ;
												echo "<a href='".$baseURL."/" . $rowfm1slug["slug"] . "'>";					
													echo "" . $rowfm1["title"] . " " ;
												echo "</a> ";
											echo "</p>" ;
									}
								}

							?>

                        </div>
                    </div>
					
					
                    <div class="col-8 col-sm-4 col-md-3">
                        <div class="footer-info">
							<?php
                            echo "<p>".getCompanyName($prefs)."</p>" ;
                            echo "<p>".getAddressShort($prefs)."</p>" ;
							echo "<p>" ;
							if(getTel1($prefs)){
					        	echo "<p><i class='fa-solid fa-phone'></i> <a href='tel:".getTel1Int($prefs)."'>".getTel1($prefs)."</a><br>" ;
							}
							if(getEmail($prefs)) {
                            	echo "<i class='fas fa-at'></i> <a href='mailto:".getEmail($prefs)."'> ". getEmail($prefs) ."</a>" ;
							}
							echo "</p>" ;

							echo "<p><i class='fab fa-mailchimp'></i> <a href='".$baseURL."/signup'> Sign Up to our Mailing List</a>" ;
							
                            ?>
                        </div>
                    </div>
					                    
                 <!--   <div class="clearfix visible-xs-block"></div>  -->
                    <style>
						.card {background-color: transparent; border:none;}
						.card-body {padding: .25rem;}
					</style>
					
                    <div class="col-md-6 col-sm-2 col-xs- 2">
                        <div class="social-icon">
                        	<h6>Join us:</h6>
                           	<div class="social-img">
                                <p>
									<a href="https://www.facebook.com/oli.peter.545" target="_blank">
										<i class="fa-brands fa-facebook"></i>
									</a>
								</p>

                            </div>
                        </div>
<?php
						// Testimonal in footer	
								$selectreview = "SELECT * FROM `testimonial` WHERE `showonweb` = 'Yes' AND `archived` = '0' ORDER BY RAND( ) LIMIT 1";
								$queryreview = DB::run($conn, $selectreview);
								$rowreview = ($queryreview)->fetch(PDO::FETCH_ASSOC) ;

								if($rowreview["shorttext"]) {
									$reviewtext = $rowreview["shorttext"] ;
								}
								else
								{
									$reviewtext = substr(strip_tags($rowreview["text"]), 0, 200) ;
								}
								//$numreview = mysqli_num_rows($queryreview);
								echo "<h6>Review</h6>";
								echo "<p>".$reviewtext."<br>" ;
								echo "<em>".$rowreview["from"]."</em><br>";
								echo "<span class='float-end'><a href='".$baseURL."/dj-oli-review/".$rowreview["id"]."'>Read Full Review</a> | ";
								echo "<a href='".$baseURL."/review-index'>More Reviews</a></span></p>";
							
							
						?>




                    </div>
                </div>
                
                <div class="row" style="padding-top:30px;">
					
                    <div class="col-md-6">                        
						<div class="copyright-txt">
							<p>Copyright &copy; DJ Oli 2015 - <?php	echo date('Y'); ?><br>
								Policy | Terms and Conditions | GDPR</p>
								<?php // echo $prefs['prefTruskaIP'] ;?><br>
								<?php // echo $_SERVER['REMOTE_ADDR'] ;?></p>
						</div>
                     </div>
                     
					<div class="col-md-6">
						<div class="copyright-txt" style="text-align: right">
							<p><a href="https://www.truska.com" target="_blank" title="Web Hosting by truska.com">Web Hosting by truska.com</a><br></p>
						</div>
					</div>

					<div class="col-md-12">
						<div class="copyright-txt" style="text-align: center">
							<p>Site supported by: <a href="https://www.magictoolbox.com/m" target="_blank" title="Graphis Tools for the web">MagicToolBox</a><br></p>
						</div>
					</div>	

                </div>
				
				
            </div>
	
<!-- Contact Modal from footer -->
<?php
	//include("includes/include-contact-modal-v3.php") ;
?>

<!--
	<div class="footer-chat-btn ">

		<img src="<?php echo $baseURL; ?>/filestore/images/logos/footer-chat.jpg" 
			class="img-fluid" 
			alt="Launch Contact Modal" 
			data-bs-toggle="modal" 
			data-bs-target="#exampleModal" 
			style="cursor: pointer;">


	</div>
-->

<style>
	.footer_sec {
		background-color: #3b286e;
		padding-top: 50px;
		padding-bottom: 50px;
	}

	.socialink .fa,
	.socialink .fab,
	.socialink .fas,
	.socialink .fa a,
	.socialink .fab a,
	.socialink .fas a,
	.socialink .fa a:link,
	.socialink .fab a:link,
	.socialink .fas a:link,
	.socialink .fa a:visited,
	.socialink .fab a:visited,
	.socialink .fas a:visited {
		color: #fff;
		font-size: 2rem;
	}

	.socialink .fa a:hover,
	.socialink .fab a:hover,
	.socialink .fas a:hover,
	.socialink .fa a:focus,
	.socialink .fab a:focus,
	.socialink .fas a:focus,
	.socialink .fa a:active,
	.socialink .fab a:active,
	.socialink .fas a:active {
		color: #BF1E2E;
	}

	.itemfooter h3 {
		color: #fff;
		font-weight: 400;
		padding-bottom: 15px;
	}
/*
	li,
	li a,
	li a:link,
	li a:visited {
		color: #fff;
		font-size: 14px;
	}

	li a:hover,
	li a:focus,
	li a:active {
		color: #BF1E2E;
	}
	*/
</style>


<!--END footer -->