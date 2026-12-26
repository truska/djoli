<?php
// Preserve the old media cards for home-page previews and video listings.
if(($segs[0] ?? '')!=='my-mixes'){include __DIR__.'/content-media-home-original.php';return;}
// This page also has a recent-media element: render one paginated index only.
if(!empty($publicMixIndexRendered))return;
$publicMixIndexRendered=true;
include __DIR__.'/content-mix-index.php';
