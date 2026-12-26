<!-- START content Reviews home [27] -->

<?php


//error_log("Review: Start Review Home Layout");

require_once __DIR__.'/review-media.php';
$reviewListEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
// Published reviews, newest first.
$selectreview = "SELECT * FROM `testimonial` WHERE `showonweb` = 'Yes' AND `archived`= '0' ORDER BY `date` DESC, `id` DESC ";
$queryreview = DB::run($conn, $selectreview);
$numreview = ($queryreview)->rowCount();

echo "<div class='col-lg-12 mainbody review-list'>" ; // Heading across full width
   // echo "<p>Num review: ".$numreview."</p>" ;
    if ($rowcontent["showheading"] == 'Yes' )
    {
        echo "<h1>"	. $rowcontent["heading"] . "</h1>" ;
    }
    //echo "<p>Num Reviews: ".$numreview."</p>" ;

    echo "<div class='row row-cols-1 row-cols-md-4 g-4 justify-content-center'>" ;
       
        //    echo "<div class='card-group'>" ;
        //Loop here
        while ($rowreview = ($queryreview)->fetch(PDO::FETCH_ASSOC) ) {
            
            $lastUpdatedMessage = getTimeRangeMessage($rowreview["modified"]);
            $createdMessage = getTimeRangeMessage($rowreview["date"]);
            $text = $rowreview["text"] ;
            $shorttext = $rowreview["shorttext"] ;
            if($rowreview["company"]) {
                $fromline = $rowreview["from"]." [".$rowreview["company"]."]" ;
            }
            else
            {
                $fromline = $rowreview["from"] ;
            }
            
            $introtext = generate_shorttext($text, $shorttext);
        
            $reviewListImages=siteReviewImages($conn,$rowreview);
            $image=$reviewListImages[0]['url'] ?? '';

            echo "<div class='col'>" ;

                echo "<div class='card' style=''>" ;
                
                    echo "<a href='".$baseURL."/dj-oli-review/".$rowreview["id"]."'>" ;

                    //echo "<img src='".$baseURL."/filestore/images/reviews/sm/".$rowreview["imagebanner"]."' class='card-img-top img-fluid' alt='".$rowreview["name"]."'>" ;
                    if($image!=='')echo "<img src='".$reviewListEscape($image)."' class='card-img-top img-fluid' alt='".$reviewListEscape($rowreview["name"])."' loading='lazy'>" ;

                    echo "<div class='card-body'>" ;
                        echo "<h5 class='card-title'>".$reviewListEscape($rowreview["name"])."</h5>" ;
                        echo "<p class='card-text'>".$reviewListEscape(html_entity_decode(strip_tags($introtext),ENT_QUOTES|ENT_HTML5,'UTF-8'))."<br>" ;
                        echo "<em>".$reviewListEscape($fromline)."</em></p>" ;
                        echo "<p class='card-text'><small class='text-muted'>Read Full Review</small></p>" ;
                        //echo "<p class='card-text'><small class='text-muted'>Last updated ".$lastUpdatedMessage."</small></p>" ;
                       // echo "num gallery = ".$numgallery."<br>" ;
                       // echo "images name = ".$image."<br>" ;
                    echo "</div>" ;

                    echo "</a>" ;

                echo "</div>" ;

            echo "</div>" ;

        }
    //echo "</div>" ;

    echo "</div>" ;

echo "</div>" ;


?>
<!-- END content reviews home -->