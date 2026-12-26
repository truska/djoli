<!-- START include-canonical.php -->

<?php
//Chonicle Code 
if($segs[0] == 'welcome' ){
	echo "<link rel='canonical' href='".$baseURL."' />" ;
}




if($segs[0] == 'news' AND $segs[1]) {
	echo "<link rel='canonical' href='".$baseURL."/news' />" ;
}


if($segs[0] == 'news-story' AND $segs[2] ){
	//get artist details based on  $segs[1] id;
	$selectcanonical = "SELECT `id`,`slug` FROM `news` WHERE `id` = ".$segs[1]." ";
	$querycanonical = DB::run($conn, $selectcanonical);
	$rowcanonical = ($querycanonical)->fetch(PDO::FETCH_ASSOC) ;
	if($rowcanonical["slug"] == $segs[2]) { //if slug = url no cononical needed
		}
		else
		{
			echo "<link rel='canonical' href='".$baseURL."/news-story/".$rowcanonical["id"]."/".$rowcanonical["slug"]."' />" ;
		}
}

if($segs[0] == 'news-story' AND $segs[2] == ''){
	//get artict details based on  $segs[1] id;
	$selectcanonical = "SELECT `id`,`slug` 	FROM `news` WHERE `id` = ".$segs[1]." ";
	$querycanonical = DB::run($conn, $selectcanonical);
	$rowcanonical = ($querycanonical)->fetch(PDO::FETCH_ASSOC) ;

	echo "<link rel='canonical' href='".$baseURL."/news-story/".$rowcanonical["id"]."/".$rowcanonical["slug"]."' />" ;
}
	

?>

<!-- END include-canonical.php -->