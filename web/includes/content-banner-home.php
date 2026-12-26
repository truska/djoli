<!-- START content banner home [5] --> 
<?php
	error_log("Banner: Start Content Banner Home Layout #5");
//Get Banner Images
$selectbanner = "SELECT * FROM `banner` WHERE `page` = '".$slugID."' AND `showonweb` = 'Yes' AND `archived` = '0' ORDER BY `sort`  ";
$querybanner = DB::run($conn, $selectbanner);
$numbanner = ($querybanner)->rowCount();
$bannercounter = 0 ;
$active = 'active' ;

//echo "<p>SQL banners: ".$selectbanner."</p>" ;
//echo "<p>Num banners: ".$numbanner."</p>" ;

if ($numbanner > 0){
?>
  <div class="<?= !empty($storyPageLayoutActive)?'story-banner-wrap':'' ?>" style="padding:0px;">

    <div id="carouselExampleCaptions" class="carousel slide carousel-fade">
      <div class="carousel-indicators">
        <?php
          do {
              echo "<button type='button' data-bs-target='#carouselExampleCaptions' data-bs-slide-to='".$bannercounter."' class='".$active."' aria-current='true' aria-label='Slide ".$bannercounter."'></button>" ;
              $active = '' ;
              $bannercounter ++ ;
          }
          while ($bannercounter < $numbanner);

          ?>
            <!--
                  <button type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide-to="1" aria-label="Slide 2"></button>
                  <button type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide-to="2" aria-label="Slide 3"></button>
            -->
      </div>

      <div class="carousel-inner">

        <?php
          $active = 'active' ;
            while ($rowbanner = ($querybanner)->fetch(PDO::FETCH_ASSOC) ) {

                  echo "<div class='carousel-item ".$active."'>" ;
                    echo "<img src='".$baseURL."/filestore/images/content/".$rowbanner["image"]."' class='d-block w-100' alt='...'>" ;
                    echo "<div class='carousel-caption d-none d-md-block'>" ;
                      echo "<h3>".$rowbanner["title"]."</h3>" ;
                    echo "<h5>".$rowbanner["subtitle"]."</h5>" ;
                    echo "</div>" ;
                  echo "</div>" ;
                  $active = '';
                  
            }
        ?>

      </div>

      <button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Previous</span>
      </button>

      <button class="carousel-control-next" type="button" data-bs-target="#carouselExampleCaptions" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Next</span>
      </button>
    </div>

</div>
  <?php
}
?>
<!-- END content banner home --> 