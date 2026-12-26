<!-- START content-blog [20] -->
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
// The section URL without an article ID displays the listing.
if (empty($segs[1])) {
    include __DIR__ . '/content-blog-home.php';
    return;
}
$blogId = filter_var($segs[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$queryblog = DB::query("SELECT * FROM blog WHERE id = ? AND showonweb = 'Yes' AND archived = 0", [$blogId ?: 0]);
$numblog = $queryblog->rowCount();
$rowblog = $queryblog->fetch();
if (!$rowblog) {
    if (!headers_sent()) { http_response_code(404); }
    echo '<p>Blog post not found.</p>';
    return;
}

// A post may opt into a registered detail layout; 0 retains the original template.
require_once __DIR__.'/../../private/BlogLayouts.php';
$blogDetailFile=cmsBlogDetailLayoutFile(DB::connection(),(int)$rowblog['layout']);
if($blogDetailFile){include $blogDetailFile;return;}

$lastUpdatedMessage = getTimeRangeMessage($rowblog["modified"]);

echo "<div class='col-lg-12 mainbody' style=''>" ; // Heading across full width
    echo "<a href='".$baseURL."/blog-index'><p class='text-right' style='padding-top:15px;'><< Back to Blog Listings</a>" ;
    //echo "<p>SQL@ ".$selectblog."</p>" ;
    echo "<div class='row'>" ;
       
        // Top area

        //Check short txt
        $text = $rowblog["text"] ;
        $shorttext = $rowblog["shorttext"] ;
        $video = $rowblog["video"] ;
        
        $introtext = generate_shorttext($text, $shorttext);

        require_once __DIR__.'/blog-images.php';
        $blogMedia=siteBlogImages((int)$rowblog['id']);
        $numgallery=count($blogMedia['gallery']);
        $escapeBlogImage=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');

        // Option 2 - title only
            echo "<div class='col-12'>" ;
                echo "<h1>"	. htmlspecialchars($rowblog["title"],ENT_QUOTES,'UTF-8') . "</h1>" ;
            echo "</div>" ;

        // Content Area
        echo "<div class='col-12 col-md-6'>" ;
            if($numgallery>0){
                $first=$blogMedia['gallery'][0];
                echo '<a href="'.$escapeBlogImage($first['large'] ?? $first['url']).'" class="MagicZoom img-fluid" id="djoli" data-options="cssClass: mz-show-arrows;zoomPosition: inner;"><img src="'.$escapeBlogImage($first['display'] ?? $first['url']).'" alt="'.$escapeBlogImage($first['alt']).'"></a>';
                echo '<div class="row" style="padding-top:20px;">';
                foreach($blogMedia['gallery'] as $galleryImage){
                    echo '<div class="col-3"><a data-zoom-id="djoli" href="'.$escapeBlogImage($galleryImage['large'] ?? $galleryImage['url']).'" data-image="'.$escapeBlogImage($galleryImage['display'] ?? $galleryImage['url']).'"><img src="'.$escapeBlogImage($galleryImage['url']).'" class="img-fluid" alt="'.$escapeBlogImage($galleryImage['alt']).'" loading="lazy"></a>';
                    if($galleryImage['caption']!=='')echo '<p class="image-caption">'.$escapeBlogImage($galleryImage['caption']).'</p>';
                    echo '</div>';
                }
                echo '</div>';
            }
            else // check for a video
            {
                if($video) {
                    echo "<div class='video-container' id='vimeo-video'>" ;
                        echo "<iframe src='https://player.vimeo.com/video/".$video."' frameborder=0 allow=fullscreen allowfullscreen></iframe>" ;
                        //echo "<iframe src='https://player.vimeo.com/video/984507039?h=b08d4da197' frameborder=0 allow=fullscreen allowfullscreen></iframe>" ;
                    echo "</div>" ;
                }
            } 

        echo "</div>" ;

        echo "<div class='col-12 col-md-6'>" ;
            echo "<span class='card-text'>".$rowblog["text"]."" ;
            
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
        if($rowblog["text1"]) {
            echo "<div class='col-12'>" ;
                echo "<div class='card-text' style=''>".$rowblog["text1"]."</div>" ;
            echo "</div>" ;
        }

        echo "<div class='card-text text-end'><em>Blog Published: ".date('d-m-Y', strtotime($rowblog['date']))."</em></div>";
        
        
    echo "</div>" ;
echo "</div>" ;

?>
<!-- END content-blog -->