<!-- START content-review [20] -->
    <style>
            .video-container {
                position: relative;
                padding-bottom: 56.25%; /* 16:9 aspect ratio */
                height: 0;
                overflow: hidden;
                max-width: 100%;
                background: #000;
            }

            .video-container iframe {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
            }

    </style>
<?php
//Get Bog listing
$selectreview = "SELECT * FROM `testimonial` WHERE `id` = ".$segs[1]." AND `showonweb` = 'Yes' AND `archived`= '0' ORDER BY `date`  ";
$queryreview = DB::run($conn, $selectreview);
$numreview = ($queryreview)->rowCount();
$rowreview = ($queryreview)->fetch(PDO::FETCH_ASSOC) ;

$lastUpdatedMessage = getTimeRangeMessage($rowreview["modified"]);

echo "<div class='col-lg-12 mainbody' style=''>" ; // Heading across full width
    echo "<a href='".$baseURL."/review-index'><p class='text-right' style='padding-top:15px;'><< Back to Review Listings</a>" ;
    //echo "<p>SQL@ ".$selectreview."</p>" ;
    echo "<div class='row'>" ;
       
        // Top area

        //Check short txt
        $text = $rowreview["text"] ;
        $shorttext = $rowreview["shorttext"] ;
        $video = $rowreview["video"] ;
        $from = $rowreview["from"] ;
        $company = $rowreview["company"] ;
        $url = $rowreview["url"] ;
        
        $introtext = generate_shorttext($text, $shorttext);

        // Get image 
        if($rowreview["image"]) 
        {
            $image = $baseURL."/filestore/images/reviews/md/".$rowreview["image"] ;
        }
        else 
        {
        // Get image from gallery
            $selectgallery1 = "SELECT * FROM `gallery` WHERE `form_id` = '27' AND `record_id` = '" .$rowreview["id"]. "' AND `showonweb` = 'Yes' AND `archived` = '0' ORDER BY `sort` " ;
        //	echo $selectgallery . "<br>";
            $querygallery1 = DB::run($conn, $selectgallery1);
            $numgallery1 = ($querygallery1)->rowCount();

            if($numgallery > 0 ) {
                $rowgallery = ($querygallery1)->fetch(PDO::FETCH_ASSOC) ;
                $image = $baseURL."/filestore/images/reviews/sm/".$rowgallery["image"] ;
            }
        }
        
        if(!$image AND $numgallery == 0 ) {
            $image = $baseURL."/filestore/images/content/oli-avatar-1_1.jpg" ;
        }

        // Option 2 - title only
            echo "<div class='col-12'>" ;
                echo "<h1>"	. $rowreview["name"] . "</h1>" ;
            echo "</div>" ;

        // Content Area
        echo "<div class='col-12 col-md-6'>" ;
            // Check and Get Images from Gallery
            $selectgallery = "SELECT * FROM `gallery` WHERE `form_id` = '27' AND `record_id` = '" . $segs[1] . "' AND `showonweb` = 'Yes' AND `archived` = '0' ORDER BY `sort` " ;
            //	echo $selectgallery . "<br>";
                $querygallery = DB::run($conn, $selectgallery);
                $numgallery = ($querygallery)->rowCount();

            // If Gallery Images
                $gallerycount = 0 ;
                   // echo "<p> Number gallery Images: ".$numgallery ."</p>" ; 
                   // echo "<p> gallery count: ".$gallerycount ."</p>" ; 
                   // echo "<p>gallery sql: ". $selectgallery ."</p>" ;

            if($numgallery > 0) {

                while($rowgallery = ($querygallery)->fetch(PDO::FETCH_ASSOC)) {

                    if($gallerycount == 0) { // Top Image

                        echo "<a href='".$baseURL."/filestore/images/reviews/lg/".$rowgallery["image"]."' class='MagicZoom img-fluid' id='djoli'
                        data-options='cssClass: mz-show-arrows;zoomPosition: inner;'>" ;
                            echo "<img src='".$baseURL."/filestore/images/reviews/md/".$rowgallery["image"]."'>" ;
                        echo "</a>" ;

                        echo "<div class='row' style='padding-top:20px;'>" ;
                    }

                            echo "<div class='col-3'>" ;
                                echo "<a data-zoom-id='djoli' href='".$baseURL."/filestore/images/reviews/lg/".$rowgallery["image"]."' 
                                    data-image='".$baseURL."/filestore/images/reviews/md/".$rowgallery["image"]."' class=''>" ;
                                    echo "<img src='".$baseURL."/filestore/images/reviews/xs/".$rowgallery["image"]."' class='img-fluid'>" ;
                                echo "</a>" ;
                            echo "</div>" ;
                    
                            $gallerycount ++ ;
                }
                        echo "</div>" ;
            }
            else // check for a video
            {
                if($video) {
                    echo "<div class='video-container' id='vimeo-video'>" ;
                        echo "<iframe src='https://player.vimeo.com/video/".$video."' frameborder=0 allow=fullscreen allowfullscreen></iframe>" ;
                        //echo "<iframe src='https://player.vimeo.com/video/984507039?h=b08d4da197' frameborder=0 allow=fullscreen allowfullscreen></iframe>" ;
                    echo "</div>" ;
                }
                else
                {
                    echo "<img src='".$image."' class='card-img-top img-fluid' alt='".$rowreview["name"]."'>" ;
                }
            }
             
            //echo $image ;
        echo "</div>" ;

        echo "<div class='col-12 col-md-6'>" ;
            echo "<span class='card-text'>".$rowreview["text"]."" ;

            echo "<h6>".$from."</h6>" ;

            if($company){
                if($url){
                    echo "<a href='".$url."' target='_blank'>" ;
                }
                echo "<h6>".$company."</h6>" ;
                if($url){
                    echo "</a>" ;
                }
            }

            
            if($numgallery > 0) {
                if($video) {
                    echo "<div class='video-container' id='vimeo-video'>" ;
                        echo "<iframe src='https://player.vimeo.com/video/".$video."' frameborder=0 allow=fullscreen allowfullscreen></iframe>" ;
                        //echo "<iframe src='https://player.vimeo.com/video/984507039?h=b08d4da197' frameborder=0 allow=fullscreen allowfullscreen></iframe>" ;
                    echo "</div>" ;
                }
            }

           // echo "check server IPs: ".$_SERVER['REMOTE_ADDR'] ." | ". $prefs['prefTruskaIP'] ;

        echo "</div>" ;

        // If much longer text needed use text1 field
        if($rowreview["text1"]) {
            echo "<div class='col-12'>" ;
                echo "<div class='card-text' style=''>".$rowreview["text1"]."</div>" ;
            echo "</div>" ;
        }

        echo "</div>" ;

    echo "</div>" ;
echo "</div>" ;

?>
<!-- END content-review -->