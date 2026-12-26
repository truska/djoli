<!-- START content-media-home [21] -->

<?php
require_once __DIR__.'/../../private/MediaLinks.php';
require_once __DIR__.'/../../private/CmsImages.php';
$mixImageLibrary=new CmsImages(DB::connection(),null,'mix');
$type = $rowcontent['mediatype'] ?? '';
if ($segs[0] === 'my-mixes') { $type = 'musicmix'; }
if ($segs[0] === 'my-videos') { $type = 'video'; }
$selectmedia = "SELECT * FROM feeds WHERE showonweb = 'Yes' AND mediatype = ? AND archived = 0 ORDER BY date DESC";
if (isset($mediaLimit)) { $selectmedia .= ' LIMIT ' . max(1, (int) $mediaLimit); }
$querymedia = DB::query($selectmedia, [$type]);
$nummedia = ($querymedia)->rowCount();

echo "<div class='col-lg-12 mainbody' style=''>" ; // Heading across full width
    if ($rowcontent["showheading"] == 'Yes' )
    {
        echo "<h1>"	. $rowcontent["heading"] . "</h1>" ;
    }
    if ($rowcontent["subheading"]  )
    {
        echo "<h3>"	. $rowcontent["subheading"] . "</h3>" ;
    }
    if ($rowcontent["text"]  )
    {
        echo ""	. $rowcontent["text"] . "" ;
    }


 //  echo "<div class='row'>" ; 
echo "<div class='row row-cols-1 row-cols-md-4 g-4 justify-content-center'>" ;
       
    //    echo "<div class='card-group'>" ;
            //Loop here
            while ($rowmedia = ($querymedia)->fetch(PDO::FETCH_ASSOC) ) {

                $lastUpdatedMessage = getTimeRangeMessage($rowmedia["date"]);

                if($rowmedia['mediatype']==='musicmix'){
                    $mixArtwork=array_values(array_filter($mixImageLibrary->items($mixImageLibrary->snapshot((int)$rowmedia['id'])),static fn($item)=>$item['published'] && $item['url']!==''));
                    $firstArtwork=$mixArtwork[0] ?? null;
                    $image=$firstArtwork?(isset($firstArtwork['variants']['sm'])?'/filestore/'.$firstArtwork['variants']['sm']['path']:$firstArtwork['url']):$baseURL.'/filestore/images/content/image-to-follow.jpg';
                }
                elseif($rowmedia["image"]) {
                    //check if image exists
                    $imagefilename = $_SERVER['DOCUMENT_ROOT'] . "/filestore/images/content/" . stripslashes($rowmedia["image"]) ;
                    if (file_exists($imagefilename)) {
                        $image = $baseURL."/filestore/images/content/".$rowmedia["image"]."" ;
                    }
                    else
                    {
                        $image = $baseURL."/filestore/images/content/image-to-follow.jpg" ;
                    }
            }
            else
            {
                $image = $baseURL."/filestore/images/content/image-to-follow.jpg" ;
            }

                $url = 'blank' ;

                if($rowmedia["mediasource"] == 'mixcloud') {
                    $url = cmsFeedUrl($rowmedia);
                }

                if($rowmedia["mediasource"] == 'vimeo') {
                    $url = "https://vimeo.com/".$rowmedia["mediaref"] ;
                }

                if($rowmedia["mediasource"] == 'youtube') {
                    $url = "https://www.youtube.com/watch?v=".$rowmedia["mediaref"] ;
                }
                
                    echo "<div class='col'>" ;
                        echo "<div class='card' style=''>" ;
                            if($url)echo "<a href='".htmlspecialchars($url,ENT_QUOTES,'UTF-8')."' target='_blank' rel='noopener'>" ;
                            echo "<img src='".htmlspecialchars($image,ENT_QUOTES,'UTF-8')."' class='card-img-top img-fluid' alt='".htmlspecialchars($rowmedia['title'],ENT_QUOTES,'UTF-8')."' loading='lazy'>" ;
                            echo "<div class='card-body'>" ;
                                echo "<h5 class='card-title'>".htmlspecialchars($rowmedia['title'],ENT_QUOTES,'UTF-8')."</h5>" ;
                                echo "<p class='card-text'>".($rowmedia["shorttext"] ?? '')."</p>" ;
                                echo "<p class='card-text'><small class='text-muted'>".$lastUpdatedMessage."</small></p>" ;
                            echo "</div>" ;
                            if($url)echo "</a>" ;
                        echo "</div>" ;
                    echo "</div>" ;

            }
                echo "</div>" ;


        echo "</div>" ;
 //   echo "</div>" ;
echo "</div>" ;
?>
<!-- END content-media-home -->