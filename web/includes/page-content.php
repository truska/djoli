<!-- START page-content - # 2 -->
<style>
	.pagecontentarea {
		background: #bbb url("https://dj-oli.co.uk/filestore/images/content/bgdefault.jpg") ;
		background-repeat: no-repeat;
		background-size: cover;
		background-position: center center;
		background-attachment: fixed;
	}
</style>
<div class="pagecontentarea"> <!-- Start Container -->	
	<div class="container" style="background-color:#eee;"> <!-- Start Container -->	
	<?php

	//echo "pageid: ".$rowpage['id']."<br>";


	$selectcontent = "SELECT * FROM `content` WHERE `page` = '" . $rowpage['id'] . "' AND `showonweb` = 'Yes' AND `archived`= 0 ORDER BY `sort`  ";
	$querycontent = DB::run($conn, $selectcontent);
	$num_rows = ($querycontent)->rowCount();
	//echo "rows = " .$num_rows . "<br>";
	//echo "SQL = " .$selectcontent . "<br>";
	$contentcount = 1;
	$contentitems = ''; 
	
	error_log("Page Content SQL".$selectcontent);
	/*
	echo "<p>" ;
	echo $sort."<br>" ;
	echo $cookie."<br>" ;
	echo $selectcontent."<br>" ;
	echo "</p>" ;
	*/
		while ($rowcontent = ($querycontent)->fetch(PDO::FETCH_ASSOC) )
		{
			error_log("Page Content ID: ".$rowcontent['id']);
			//echo $rowcontent["title"] . " | " . $rowcontent["layout"] . "<br>" ;
			$selectcontentlayout = "SELECT `id`, `url`,`name` FROM `layout` WHERE `id` = " . $rowcontent['layout'] . " ";
			$querycontentlayout = DB::run($conn, $selectcontentlayout);
			$rowcontentlayout = ($querycontentlayout)->fetch(PDO::FETCH_ASSOC) ;

				$layoutname = $rowcontentlayout["name"] ;
				error_log("Content Layout ID: ".$rowcontent['layout']);
				error_log("Layout ID: ".$rowcontentlayout['id']);

				error_log("Page Layout URL: ".$rowcontentlayout["url"]);
			//	echo $rowpage["title"] . " | " . $pageLayout . "<br>" ;
			//	echo $rowcontent["title"] . " | " . $rowcontent["layout"] . " | " . $rowcontentlayout["url"] . "<br>" ;
			//	echo $rowcontent["title"] . " | " . $rowcontent["layout"] . " | " . $rowcontentlayout["url"] . "<br>" ;
			//	echo "padding: " . $rowcontent["padding-top"] . " | " . $rowcontent["padding-bottom"] . " | ". $rowcontent["id"]."<br>" ;
			//	include("includes/" . $rowcontentlayout["url"] . "") ; 
			

			if ($rowcontent["padding-top"] > 0 ) {
				$paddingtop = "padding-top:".$rowcontent["padding-top"]."px"; 
			}
			else
			{
				$paddingtop = "0px";
			}
			if ($rowcontent["padding-bottom"] > 0 ) {
				$paddingbottom = "padding-bottom:". $rowcontent["padding-bottom"]."px"; 
			}
			else
			{
				$paddingbottom = "0px";
			}
			// Mobile
			if (($rowcontent["padding-top-mobile"] ?? 0) > 0 ) {
				$paddingtopmobile = "padding-top:".$rowcontent["padding-top-mobile"]."px"; 
			}
			else
			{
				$paddingtopmobile = "0px";
			}
			if (($rowcontent["padding-bottom-mobile"] ?? 0) > 0 ) {
				$paddingbottommobile = "padding-bottom:". $rowcontent["padding-bottom-mobile"]."px"; 
			}
			else
			{
				$paddingbottommobile = "0px";
			}
			?>
			<!--
			<style>
				.content-<?php echo $rowcontent["id"] ;?> {
					<?php echo $paddingtop ;?> ;
					<?php echo $paddingbottom ;?> ;
				}
					
				@media  (max-width: 767px) {
					.content-<?php echo $rowcontent["id"] ;?> {
							<?php echo $paddingtopmobile ;?> ;
							<?php echo $paddingbottommobile ;?> ;
					}
				}
			</style>
			-->
		<?php
		include("includes/" . $rowcontentlayout["url"] . "") ; 
			
			// Build Coding help message
			$contentitems = $contentitems . "<br>".$rowcontent["id"]." - ". $layoutname ." - ".$rowcontentlayout["url"]." [".$rowcontentlayout["id"]."]" ;

			$contentcount ++ ;
		}
		error_log("Page Loaded and Finished: ". $contentitems);

		?>
	</div>
</div>
<!-- END page-content -->