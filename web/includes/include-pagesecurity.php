<?php

$userid=$_SESSION["userid"];
if(isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') 
    $link = "https"; 
else
    $link = "http"; 
  
// Here append the common URL characters. 
$link .= "://"; 
  
// Append the host(domain name, ip) to the URL. 
$link .= $_SERVER['HTTP_HOST']; 
  
// Append the requested resource location to the URL 
$link .= $_SERVER['REQUEST_URI']; 

$proarray=explode("/",$link);

$payid=$proarray[4];
$orderno=$payid;

if($userid!=1){

    if($orderno!=""){
        $sqlgetorderuser="select * from cart where orderno='$orderno' and userid=$userid";
        $querygetorderuser=DB::run($conn, $sqlgetorderuser);
        $countorder=($querygetorderuser)->rowCount();
        if($countorder==0){
            echo "<script>window.location='/invalid-cart-id'</script>";
        }
    }

    
}
else{
    echo "<script>window.location='/not-logged-in'</script>";


}


?>