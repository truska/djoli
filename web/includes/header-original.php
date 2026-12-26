<?php require_once __DIR__ . '/../../private/DevelopmentBanner.php'; renderDevelopmentBanner(); ?>
<!-- START header -->
<?php
include("includes/inc-guestlogin.php");	

$userData = $USER->getUser();

$userid = $userData['id'];
$orderno = $USER->getOrderNo();

if ($USER->getIsGuest()) {
	$hideheader1 = "style='display:none';";
	$showheader = "";
	$userfname = '';
	$userlname = '';
} else {
	$hideheader1 = "";
	$showheader = "style='display:none';";
	$userfname = $userData["firstname"];
	$userlname = $userData["surname"];
}

// include("includes/include-top-bar.php");


if($prefs["prefIsDev"] == 'Yes') {
?>
	<style>
		/*
	.devheader {
		background-color:tomato ;
	}
	.headercontact p ,
	.headercontact p a ,
	.headercontact p a:link,
	.headercontact p a:visited {
		font-size:16px;
		font-weight:300;
		line-height: 30px;
	}
	p .secondcol ,
	p a .secondcol ,
	p a:link .secondcol ,
	p a:visited .secondcol {
		color: #F99D25;
	}

	.secondcol a ,
	.secondcol a:link ,
	.secondcol a:visited {
		color: #fff;
	}
	
	.secondcol a:hover ,
	.secondcol a:active ,
	.secondcol a:focus {
		color: #F99025;
	}
	*/
	</style>
	<!-- #F99025; -->
<?php
}
?>

<!-- DJOli -->
<div class="" style="background-color:#000"> 
	<div class="container" style="background-color:#000"> 

		<div class="row">
			<div class="col-md-8" style="padding-top:20px;">
				<div class="col-md-12">
					<a href="<?php echo $baseURL ; ?>">
						<img src="<?php echo $baseURL . "/filestore/images/logos/" . getLogo($prefs) ; ?>" title="<?php echo getCompanyName($prefs) ; ?>" alt="<?php echo getCompanyName($prefs) ; ?>" class="img-fluid logo"> 
					</a>				
				</div>
				<div class="col-md-12">
				<?php
					include("includes/include-menu.php") ;
				?>
				</div>
			</div>


			<div class="d-none d-md-block col-hidden col-md-4" style="padding-top:20px; padding-right:0px;">
				<?php
					if (getEmail($prefs))
					{
						echo "<span class='secondcol header-email'><a href='mailto:" . getEmail($prefs) . "'><strong><i class='fas fa-at'></i> &nbsp;</strong> " . getEmail($prefs) . "</a></span>" ;
					}

					$profileimage = 'dj-oli-header-profile-a.jpg';
					if ($_SERVER['REMOTE_ADDR'] == $prefs['prefTruskaIP']
					or $_SERVER['REMOTE_ADDR'] == $prefs['prefClientIP']
					or $_SERVER['REMOTE_ADDR'] == $prefs['prefClient1IP']
					or $_SERVER['REMOTE_ADDR'] == $prefs['prefCoderIP'] ) 
					{
					$profileimage = 'dj-oli-header-profile-b.jpg';
					}

				?>

					<img src="<?php echo $baseURL;?>/filestore/images/content/<?php echo $profileimage;?>" title="<?php echo getCompanyName($prefs) ; ?>" alt="<?php echo getCompanyName($prefs) ; ?>" class="img-fluid"> 
			</div>
		</div>

	</div>
</div>


<?php
// 	include("includes/include-menu.php") ;
	
//	include("includes/content-banner-home.php"); // moved to above footer
	include("includes/announcement.php");
?>
<!-- END header -->