<!-- START include menu -->
<?php
  require_once __DIR__.'/../../private/MediaLinks.php';
  // Get Menu from database
  $selectmenu = "SELECT * FROM `menu` 
  WHERE `submenu` = '0' 
  AND `isdesktop` = 'Yes' 
  AND `ismobile` = 'Yes' 
  AND `showonweb` = 'Yes' 
  AND `archived` = '0' 
  ORDER BY `menu`,`sort`,`id` ";
  $querymenu = DB::run($conn, $selectmenu);
  $nummenu = ($querymenu)->rowCount();
?>

<nav class="navbar navbar-expand-lg" data-bs-theme="dark" aria-label="Main navigation">
  <div class="container-fluid">
    
    <!--<a class="navbar-brand" href="#">Navbar</a>-->

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Open or close main menu">Menu <span class="navbar-toggler-icon" aria-hidden="true"></span>
    </button>


    <div class="collapse navbar-collapse" id="navbarSupportedContent">

      <ul class="navbar-nav me-auto me-auto flex-column flex-lg-row" style="text-align:left;">

      <?php
        while ($rowmenu = ($querymenu)->fetch(PDO::FETCH_ASSOC) ) {

          // Set up parameters
          if($rowmenu["isdropdown"] == 'Yes') {$dropdown = 'dropdown';} else {$dropdown = '';}

            // Get Slug
            $selectmenuslug = "SELECT `slug` FROM `pages` WHERE `id` = ".$rowmenu["page"]." AND `showonweb` = 'Yes' AND `archived` = '0'" ;
            $querymenuslug = DB::run($conn, $selectmenuslug) ;
            //$nummenuslug = mysqli_num_rows($querymenuslug) ;
            $rowmenuslug = ($querymenuslug)->fetch(PDO::FETCH_ASSOC) ;
            if (!$rowmenuslug) continue;
            // echo "<p>".$selectmenuslug."</p>";

          if($rowmenu["isdropdown"] == 'No') {
            echo "<li class='nav-item $dropdown'>" ;
              echo "<a class='nav-link'".((rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') === '/'.trim($rowmenuslug['slug'] ?? '', '/')) ? " aria-current='page'" : "")." href='". htmlspecialchars(rtrim($baseURL,'/').'/'.ltrim($rowmenuslug["slug"] ?? '','/'),ENT_QUOTES,'UTF-8')."'>".htmlspecialchars($rowmenu["title"],ENT_QUOTES,'UTF-8')."</a>" ;
            echo "</li>" ;
          }

            if($rowmenu["isdropdown"] == 'Yes') {

              // Check dropdown
              $selectmenudropdown = "SELECT * FROM `menu` WHERE `menu` = ".$rowmenu["menu"]." AND `submenu` > 0 AND `showonweb` = 'Yes' AND `archived` = '0' AND EXISTS (SELECT 1 FROM pages mp WHERE mp.id=menu.page AND mp.showonweb='Yes' AND mp.archived=0) ORDER BY `submenu`,`sort`,`id`" ;
              $querymenudropdown = DB::run($conn, $selectmenudropdown) ;
              $nummenudropdown = ($querymenudropdown)->rowCount() ;

              echo "<li class='nav-item dropdown'>" ;
                echo "<a class='nav-link dropdown-toggle' href='#' role='button' data-bs-toggle='dropdown' aria-expanded='false'>" ;
                  echo "".htmlspecialchars($rowmenu["title"],ENT_QUOTES,'UTF-8')."" ;
                echo "</a>" ;

                  echo "<ul class='dropdown-menu  flex-column'>" ;

                  if($nummenudropdown > 0) {
                    
                    while ($rowmenudropdown = ($querymenudropdown)->fetch(PDO::FETCH_ASSOC) ) {

                    // Get Slug
                      $selectmenudropdownslug = "SELECT `slug` FROM `pages` WHERE `id` = ".$rowmenudropdown["page"]." AND `showonweb` = 'Yes' AND `archived` = '0'" ;
                      $querymenudropdownslug = DB::run($conn, $selectmenudropdownslug) ;
                      //$nummenudropdownslug = mysqli_num_rows($querymenudropdownslug) ;
                      $rowmenudropdownslug = ($querymenudropdownslug)->fetch(PDO::FETCH_ASSOC) ;
                      if (!$rowmenudropdownslug) continue;
                      echo "<li><a class='dropdown-item' href='".htmlspecialchars(rtrim($baseURL,'/')."/".$rowmenudropdownslug["slug"],ENT_QUOTES,'UTF-8')."'>".htmlspecialchars($rowmenudropdown["title"],ENT_QUOTES,'UTF-8')."</a></li>" ;
                    }
                  }

                  if($nummenudropdown == 0 && $rowmenu["type"] === '') {
                    echo "<li><a class='dropdown-item' href='".htmlspecialchars(rtrim($baseURL,'/').'/'.$rowmenuslug['slug'],ENT_QUOTES,'UTF-8')."'>".htmlspecialchars($rowmenu['title'],ENT_QUOTES,'UTF-8')."</a></li>";
                  }

                  if($nummenudropdown == 0 && $rowmenu["type"] !== '') {

                    if($rowmenu["type"] == 'blog') {
                      $selectmenudropdown = "SELECT * FROM `blog` WHERE `showonweb` = 'Yes' AND `archived` = '0' ORDER BY `date` DESC LIMIT 5 " ;
                    }

                    if($rowmenu["type"] != 'blog') {
                    $selectmenudropdown = "SELECT * FROM `feeds` WHERE `mediatype` = '".$rowmenu["type"]."' AND `showonweb` = 'Yes' AND `archived` = '0' ORDER BY `date` DESC LIMIT 5 " ;

                  }
                    $querymenudropdown = DB::run($conn, $selectmenudropdown) ;
                    $nummenudropdown = ($querymenudropdown)->rowCount() ;

                    //echo "<li><a class='dropdown-item' href='".$baseURL."/".$rowmenuslug["slug"]."'>All</a></li>" ;
                    $allMenuUrl = $rowmenu['type']==='musicmix' ? $baseURL.'/'.($rowmenuslug['slug'] ?? 'my-mixes') : $baseURL.'/blog-index';
                    echo "<li><a class='dropdown-item' href='".htmlspecialchars($allMenuUrl,ENT_QUOTES,'UTF-8')."'>All</a></li>" ;

                    while ($rowmenudropdown = ($querymenudropdown)->fetch(PDO::FETCH_ASSOC) ) {
                     //echo "<p>".$selectmenudropdown."</p>" ;
                      if($rowmenu["type"] == 'blog') {
                        echo "<li><a class='dropdown-item' href='".$baseURL."/".$rowmenuslug["slug"]."/".$rowmenudropdown["id"]."/".$rowmenudropdown["slug"]."'>".htmlspecialchars($rowmenudropdown["title"],ENT_QUOTES,'UTF-8')."</a></li>" ;
                        //echo "<li><a class='dropdown-item' href='".$baseURL."/blog-index/".$rowmenudropdown["id"]."/".$rowmenudropdown["slug"]."'>".htmlspecialchars($rowmenudropdown["title"],ENT_QUOTES,'UTF-8')."</a></li>" ;
                      }
                      else
                      {
                        if($rowmenu['type']==='musicmix'){
                          $mixMenuUrl=cmsFeedUrl($rowmenudropdown);
                          if($mixMenuUrl)echo "<li><a class='dropdown-item' href='".htmlspecialchars($mixMenuUrl,ENT_QUOTES,'UTF-8')."' target='_blank' rel='noopener'>".htmlspecialchars($rowmenudropdown['title'],ENT_QUOTES,'UTF-8')."</a></li>";
                        }else{
                        echo "<li><a class='dropdown-item' href='".$baseURL."/".$rowmenuslug["slug"]."/".$rowmenudropdown["id"]."'>".htmlspecialchars($rowmenudropdown["title"],ENT_QUOTES,'UTF-8')."</a></li>" ;
                        }
                      }
                    }
                  }


                  echo "</ul>" ;
                echo "</li>" ;

            }
          }

      ?>
      </ul>

    </div>

  </div>
</nav>

<!-- END include- menu -->