<!-- START content blog home [21] -->

<?php


require_once __DIR__.'/blog-images.php';
error_log("Blog: Start Blog Home Layout");
$bloglimit = '' ;
if ($slugID == 1) { // If on home page showing latest blogs only limite to 8
    $bloglimit = 'LIMIT 8' ;
}
//Get Bog listing
$selectblog = "SELECT * FROM `blog` WHERE `showonweb` = 'Yes' AND `archived`= '0' ORDER BY `date` DESC ".$bloglimit ."";
$queryblog = DB::run($conn, $selectblog);
$numblog = ($queryblog)->rowCount();
//echo "sql: ".$selectblog ;
echo "<div class='col-lg-12 mainbody'>" ; // Heading across full width
  //  echo "<p>Num Blogs: ".$numblog."</p>" ;
    if ($rowcontent["showheading"] == 'Yes' )
    {
        echo "<h1>"	. $rowcontent["heading"] . "</h1>" ;
    }
  //  echo "<p>Num Blogs: ".$numblog".</p>" ;

    echo "<div class='row row-cols-1 row-cols-md-4 g-4 justify-content-center'>" ;
       
        //    echo "<div class='card-group'>" ;
        //Loop here
        while ($rowblog = ($queryblog)->fetch(PDO::FETCH_ASSOC) ) {
            
            $lastUpdatedMessage = getTimeRangeMessage($rowblog["modified"]);
            $createdMessage = getTimeRangeMessage($rowblog["date"]);
            $text = $rowblog["text"] ;
            $shorttext = $rowblog["shorttext"] ;
            
            $introtext = generate_shorttext($text, $shorttext);
        
            $blogMedia = siteBlogImages((int)$rowblog['id']);
            $image = $blogMedia['cover']['url'] ?? '/filestore/images/blogimage-to-follow.jpg';

            echo "<div class='col'>" ;

                echo "<div class='card' style=''>" ;
                
                    echo "<a href='".$baseURL."/"."dj-oli-blog/".$rowblog["id"]."/".rawurlencode($rowblog["slug"])."'>" ;

                    //echo "<img src='".$baseURL."/filestore/images/blog/sm/".$rowblog["imagebanner"]."' class='card-img-top img-fluid' alt='".$rowblog["title"]."'>" ;
                    echo "<img src='".htmlspecialchars($image,ENT_QUOTES,'UTF-8')."' class='card-img-top img-fluid' alt='".htmlspecialchars(($blogMedia['cover']['alt'] ?? '') ?: $rowblog['title'],ENT_QUOTES,'UTF-8')."' loading='lazy'>" ;

                    echo "<div class='card-body'>" ;
                        echo "<h5 class='card-title'>".htmlspecialchars($rowblog["title"],ENT_QUOTES,'UTF-8')."</h5>" ;
                        echo "<p class='card-text'>".$introtext."</p>" ;
                        echo "<p class='card-text'><small class='text-muted'>Last updated ".$lastUpdatedMessage."</small></p>" ;
                    echo "</div>" ;

                    echo "</a>" ;

                echo "</div>" ;

            echo "</div>" ;

        }
    //echo "</div>" ;

    echo "</div>" ;

echo "</div>" ;


?>
<!-- END content blog home -->