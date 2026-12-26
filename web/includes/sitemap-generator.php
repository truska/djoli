<w-c code-top="sitemap-generator|"></w-c>
<?php

$dom = new DOMDocument();
$dom->encoding = 'utf-8';
$dom->xmlVersion = '1.0';
$dom->formatOutput = true;
$xml_file_name = 'sitemap-test.xml';

/*
Example fo file content - repeated for each page
<url>
  <loc>https://www.microaid.ie/welcome</loc>
  <lastmod>2020-10-13T21:43:54+00:00</lastmod>
  <priority>1.00</priority>
</url>
*/

/*
//Will be genered from a series of SQL requests to populate the file e.g.

//Will be populated by code based on this
*/

// Front end pages
$selectsitemap = "SELECT * FROM `pages` 
WHERE `googlesitemap` = 'Yes' 
AND `showonweb` = 'Yes' 
AND `archived` = 0 ";
$querysitemap = DB::run($conn, $selectsitemap);

while ($rowsitemap = ($querysitemap)->fetch(PDO::FETCH_ASSOC)) {
	echo "<url>";
	echo "<loc>" . $baseURL . "/" . $rowsitemap["slug"] . "</loc>";
	echo "<lastmod>" . $rowsitemap["date"] . "</lastmod>";
	echo "<priority>1.00</priority>";
	echo "</url>";
}

/*		
	// Products
		// to manage in phpmyadmin
		// SELECT `id`,`name`,`slug`,`showmenu`,`pagesearch`,`googlesitemap`,`showonweb`,`archived` FROM `pages` ORDER BY `pages`.`showonweb` ASC, `pages`.`googlesitemap` ASC
	
		$selectsitemap = "SELECT * FROM `products` WHERE  `showonweb` = 'Yes' AND `archived` = 0 ";
		$querysitemap = mysqli_query($conn,$selectsitemap);
		while ($rowsitemap = mysqli_fetch_assoc($querysitemap) )
		{
			echo "<url>" ;
			  echo "<loc>" . $baseURL . "/product/" . $rowsitemap["id"] . "/" . $rowsitemap["slug"] . "</loc>" ;
			  echo "<lastmod>" . $rowsitemap["date"] . "</lastmod>" ;
			  echo "<priority>1.00</priority>" ;
			echo "</url>" ;
		}
*/

/*
	// Sections
		$selectsitemap = "SELECT * FROM `sections` WHERE  `showonweb` = 'Yes' AND `archived` = 0 ";
		$querysitemap = mysqli_query($conn,$selectsitemap);
		while ($rowsitemap = mysqli_fetch_assoc($querysitemap) )
		{
			echo "<url>" ;
			  echo "<loc>" . $baseURL . "/product/" . $rowsitemap["id"] . "/" . $rowsitemap["slug"] . "</loc>" ;
			  echo "<lastmod>" . $rowsitemap["date"] . "</lastmod>" ;
			  echo "<priority>1.00</priority>" ;
			echo "</url>" ;
		}
*/

$root = $dom->createElement('Movies');

$movie_node = $dom->createElement('movie');

$attr_movie_id = new DOMAttr('movie_id', '5467');

$movie_node->setAttributeNode($attr_movie_id);

$child_node_title = $dom->createElement('Title', 'The Campaign');

$movie_node->appendChild($child_node_title);

$child_node_year = $dom->createElement('Year', 2012);

$movie_node->appendChild($child_node_year);

$child_node_genre = $dom->createElement('Genre', 'The Campaign');

$movie_node->appendChild($child_node_genre);

$child_node_ratings = $dom->createElement('Ratings', 6.2);

$movie_node->appendChild($child_node_ratings);

$root->appendChild($movie_node);

$dom->appendChild($root);

$dom->save($xml_file_name);

echo "$xml_file_name has been successfully created";
?>