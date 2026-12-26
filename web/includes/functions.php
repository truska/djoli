<!-- START functions -->
<?php
/** Skip the retired AddThis loader in legacy, database-managed header snippets. */
function withoutRetiredWidgets(string $html): string
{
    return preg_replace(
        '~<script\b[^>]*src=["\'](?:https?:)?//s7\.addthis\.com/[^"\']*["\'][^>]*>\s*</script>~i',
        '',
        $html
    );
}

function loadPrefs($conn)
{
	$prefs = [];
	$selectprefs = "SELECT `name`, `value` FROM `preferences` ORDER BY `prefCat` ";
	$queryprefs = DB::run($conn, $selectprefs);
	while ($rowprefs = ($queryprefs)->fetch(PDO::FETCH_ASSOC)) {
		$prefs[$rowprefs["name"]] = $rowprefs["value"];
	}
	return $prefs;
}

// End loadprefs

function getCompanyName($prefs)
{
	return $prefs['prefCompanyName'];
}
function getSiteName($prefs)
{
	return $prefs['prefSiteName'];
}
function  getAddressLong($prefs)
{
	$prefsAddressLong = '';

	if ($prefs['prefAddress1']) {
		$prefsAddressLong = $prefs['prefAddress1'];
	}
	if ($prefs['prefAddress2']) {
		$prefsAddressLong = $prefsAddressLong . ", " . $prefs['prefAddress2'];
	}
	if ($prefs['prefTown']) {
		$prefsAddressLong = $prefsAddressLong  . ", " . $prefs['prefTown'];
	}
	if ($prefs['prefCounty']) {
		$prefsAddressLong = $prefsAddressLong  . ", " . $prefs['prefCounty'];
	}
	if ($prefs['prefCountry']) {
		$prefsAddressLong = $prefsAddressLong  . ", " . $prefs['prefCountry'];
	}
	if ($prefs['prefPostcode']) {
		$prefsAddressLong = $prefsAddressLong  . ", "   . $prefs['prefPostcode'];
	}

	return $prefsAddressLong;
}
function  getAddressShort($prefs)
{
	$prefsAddressShort = '';

	if ($prefs['prefAddress1']) {
		$prefsAddressShort = $prefs['prefAddress1'];
	}
	if ($prefs['prefAddress2']) {
		$prefsAddressShort = $prefsAddressShort . "<br>" . $prefs['prefAddress2'];
	}
	if ($prefs['prefTown']) {
		$prefsAddressShort = $prefsAddressShort  . "<br>" . $prefs['prefTown'];
	}
	if ($prefs['prefCounty']) {
		$prefsAddressShort = $prefsAddressShort  . "<br>" . $prefs['prefCounty'];
	}
	if ($prefs['prefCountry']) {
		$prefsAddressShort = $prefsAddressShort  . "<br>" . $prefs['prefCountry'];
	}
	if ($prefs['prefPostcode']) {
		$prefsAddressShort = $prefsAddressShort  . "<br>"   . $prefs['prefPostcode'];
	}

	return $prefsAddressShort;
}
function  getAddressList($prefs)
{
	$prefsAddressList = '';

	if ($prefs['prefAddress1']) {
		$prefsAddressList = "<li>" . $prefs['prefAddress1'] . "</li>";
	}
	if ($prefs['prefAddress2']) {
		$prefsAddressList = $prefsAddressList . "<li>" . $prefs['prefAddress2'] . "</li>";
	}
	if ($prefs['prefTown']) {
		$prefsAddressList = $prefsAddressList  . "<li>" . $prefs['prefTown'] . "</li>";
	}
	if ($prefs['prefCounty']) {
		$prefsAddressList = $prefsAddressList  . "<li>" . $prefs['prefCounty'] . "</li>";
	}
	if ($prefs['prefCountry']) {
		$prefsAddressList = $prefsAddressList  . "<li>" . $prefs['prefCountry'] . "</li>";
	}
	if ($prefs['prefPostcode']) {
		$prefsAddressList = $prefsAddressList  . "<li>"   . $prefs['prefPostcode'] . "</li>";
	}

	return $prefsAddressList;
}
function getEmail($prefs)
{
	return $prefs['prefEmail'];
}
function getTel1($prefs)
{
	return $prefs['prefTel1'];
}
function getTel1Int($prefs)
{
	return $prefs['prefTel1Int'];
}
function getTel2($prefs)
{
	return $prefs['prefTel2'];
}
function getTel2Int($prefs)
{
	return $prefs['prefTel2Int'];
}
function getFax($prefs)
{
	return $prefs['prefFax'];
}
function getGoogleMap($prefs)
{
	return $prefs['prefGoogleMap'];
}
function getLogo($prefs)
{
	return  $prefs['prefLogo'];
}
function getTagline($prefs)
{
	return $prefs['prefTagline'];
}

// End loadprefs specifics 



// Shop Preferences
//Deleted as all ref removed - testing - see alos conroller file - function call commented out as well
/*
function loadShopPrefs($conn)
{
	$selectshopprefs = "SELECT `name`, `value` FROM `preferences_shop` ORDER BY `prefCat` ";
	$queryshopprefs = mysqli_query($conn, $selectshopprefs);
	while ($rowshopprefs = mysqli_fetch_assoc($queryshopprefs)) {
		$prefshop[$rowshopprefs["name"]] = $rowshopprefs["value"];
	}
	return $prefshop;
}
// ??? Is this needed
function getPrefix($prefshop)
{
	return $prefshop['prefFile'];
}
//
*/


function loadShopText()
{
	$preftext = [];
	$selectshoptext = "SELECT `name`,`title`,`text`,`showonweb` FROM `shoptext` 
	ORDER BY `id` ";
	$queryshoptext = (DB::query($selectshoptext))->fetchAll(PDO::FETCH_ASSOC);
	foreach ($queryshoptext as $rowshoptext) {
		$preftext[$rowshoptext["name"]] = $rowshoptext["text"];
	}

	return $preftext;
}

function loadShopTextV2()
{
	$query = "SELECT `name`,`title`,`text`,`showonweb` FROM `shoptext` 
	ORDER BY `id`";
	$result = DB::query($query);
	$numrows = ($result)->rowCount();

	if ($numrows > 0) {
		$data = ($result)->fetchAll(PDO::FETCH_ASSOC);
		$prefShopText = [];

		foreach ($data as $row) {
			if ($row['icon'] != null) {
				$iconQ = "SELECT * FROM `icons` 
				WHERE `id` = '{$row['icon']}'";
				$resultIcons = DB::query($iconQ);
				$numrowsIcons = ($resultIcons)->rowCount();

				if ($numrowsIcons > 0) {
					$icon = ($resultIcons)->fetch(PDO::FETCH_ASSOC);
					$prefShopText[$row['name']]['icon'] = $icon;
				} else {
					$prefShopText[$row['name']]['icon'] = null;
				}
			}
			$prefShopText[$row['name']] = $row;
		}
	} else {
		$prefShopText = [];
	}

	return $prefShopText;
}

// End shop

/* General Functions */

// Load / incluce off site URL (Spam check primarily)
function getter($url)
{
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_HEADER, 0);
	$data = curl_exec($ch);
	curl_close($ch);
	return $data;
}

function valid_email($email)
{
	return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}


function flipdate($dt, $seperator_in, $seperator_out)
{
	return implode($seperator_out, array_reverse(explode($seperator_in, $dt)));
}

/**
 * Security check function
 * 
 * This function is used to check the security of the parameters passed to the function
 * 
 * @param string $param The parameter to be checked
 * @param string $type The type of the parameter
 * @return string|boolean The parameter if it is safe, false otherwise
 */

/**
 * Get the product image
 * 
 * This function is used to get the product image
 * 
 * @param array $product The product data
 * @param string $size The size of the image [lg|sm|xs]
 * 
 * @return string The image URL
 */
function getProductImage($product, $size = "lg")
{
	$baseURL = "/filestore/images/products/";
	$prodsku = $product["sku"];
	$prodimage = $product['image'];

	if (!empty($prodimage)) { // Check if there is an image in the product
		$prodimage = $baseURL . $prodimage;
		//   $imagesource = "product table image";
	} else { // If there is no image in the product, check the gallery
		$selectproductimage = "SELECT * FROM `product_gallery` 
		  WHERE `sku` = '$prodsku' 
		  AND `showonweb` = 'Yes' 
		  ORDER BY `sort`";
		$result = DB::query($selectproductimage);
		$numproductimage = ($result)->rowCount();
		$rowproductimage = ($result)->fetch(PDO::FETCH_ASSOC);

		$prodimage = "/filestore/images/products/sm/no-image.jpg";

		if ($numproductimage > 0) { // If there is an image in the gallery, use it
			// Depending on the size required, get the image
			$prodimage = $rowproductimage["{$size}image"];
		}
	}

	return $prodimage;
}



// Function to check if the uploaded file is a PDF and within the size limit | salva TDR - 11.02.2023
function checkAttachment($file)
{
	$allowedTypes = [
		'application/pdf',
		'application/msword',
		'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
	];
	$allowedExtensions = ['pdf', 'doc', 'docx'];
	$maxSize = 5000000; // 5 MB

	// Validate the file input
	if (!isset($file['type']) || !isset($file['size'])) {
		return 'Invalid file input.';
	}

	// Check MIME type using PHP's finfo class to prevent spoofing
	$finfo = new finfo(FILEINFO_MIME_TYPE);
	$fileType = $finfo->file($file['tmp_name']);

	// Check file type
	if (!in_array($fileType, $allowedTypes)) {
		return 'Invalid file type. Only PDF and Word files are allowed.';
	}
	// Check file extension
	if (!in_array(pathinfo($file['name'], PATHINFO_EXTENSION), $allowedExtensions)) {
		return 'Invalid file extension. Only PDF and Word files are allowed.';
	}

	// Check file size
	if ($file['size'] > $maxSize) {
		return 'File size exceeds the limit of 5 MB.';
	}

	return true;
}

/**
 * Function to upload the PDF file to the server
 * 
 * @param array $file
 * @return array
 */
function uploadPDF($file)
{
	$uploadPath = __DIR__ . '/../wccms/uploadedfiles/';

	// Generate a unique name for the file and sanitize the file name
	$fileName = time() . '_' . basename(preg_replace("/[^a-zA-Z0-9._-]/", '', $file['name']));
	$fullPath = $uploadPath . $fileName;

	// Move the uploaded file to the uploads folder
	if (move_uploaded_file($file['tmp_name'], $fullPath)) {
		return [
			'status' => true,
			'file_name' => $fileName
		];
	} else {
		return [
			'status' => false,
			'file_name' => $fileName,
			'full_path' => $fullPath,
			'message' => 'Failed to upload the file.'
		];
	}
}

// Function to send the email with attachment | salva TDR - 11.02.2023
///AI rewrite version


function sendMailWithAttachment($to, $from, $subject, $message, $attachment = '', $attachment_name = '')
{
	$separator = md5(time());
	$eol = "\r\n";

	$headers = $from . " \r\n";
	$headers .= "MIME-Version: 1.0 \r\n";
	if ($attachment != '' && $attachment_name != '') {
		$headers .= "Content-Type: multipart/mixed; boundary=\"" . $separator . "\"" . $eol . $eol;
	}else {
		$headers .= "Content-Type: text/html; charset=ISO-8859-1" . $eol;
	}
	// $headers .= "Reply-To: no-reply@example.com \r\n";

	$msg = '<!DOCTYPE html>';
	$msg .= '<html lang="en">';
	$msg .= '<head>';
	$msg .= '<meta charset="utf-8">';
	$msg .= '<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">';
	$msg .= '</head>';
	$msg .= '<body>';
	$msg .= $message;
	$msg .= '</body>';
	$msg .= '</html>';
 
	if ($attachment != '' && $attachment_name != '') {
		$attachment = chunk_split(base64_encode(file_get_contents($attachment)));

		$body = "Content-Transfer-Encoding: 7bit" . $eol;
		$body .= "This is a MIME encoded message." . $eol;
	
		$body .= "--" . $separator . $eol;
		$body .= "Content-Type: text/html; charset=\"iso-8859-1\"" . $eol;
		$body .= "Content-Transfer-Encoding: 8bit" . $eol . $eol;
		$body .= $msg . $eol;
	
		$body .= "--" . $separator . $eol;
		$body .= "Content-Type: application/octet-stream; name=\"" . $attachment_name . "\"" . $eol;
		$body .= "Content-Transfer-Encoding: base64" . $eol;
		$body .= "Content-Disposition: attachment" . $eol . $eol;
		$body .= $attachment . $eol;
		$body .= "--" . $separator . "--";
	}else {
		$body = $msg;
	}
/*
	  error_log("To [ $to ]");
	  error_log("Subject [ $subject ]");
	  error_log("Body [ $body ]");
	  error_log("Headers [ $headers ]");
	  echo "<hr>from inside send function<br>" ; 
	  echo "To [ $to ]<br>" ;
	  echo "Headers [ $headers ]<br>" ;
	  echo "Subject [ $subject ]<br>" ;
	//  echo "Body [ $body ]<br>" ;
*/
	  echo "<hr>" ;

	return mail($to, $subject, $body, $headers);
}
function securityCheck($param, $type = null)
{
	switch ($type) {
		case 'number':
			if (is_numeric($param)) {
				return trim(DB::escape(DB::connection(), $param));
			} else {
				return false;
			}
		default:
			return trim(DB::escape(DB::connection(), $param));
	}
}

function getProductGallery($product)
{
	$prodsku = $product["sku"];
	$response = [];

	$selectproductimage = "SELECT * FROM `product_gallery` 
	WHERE `sku` = '$prodsku' 
	AND `showonweb` = 'Yes' 
	ORDER BY `sort`";
	$result = DB::query($selectproductimage);
	$numproductimage = ($result)->rowCount();
	$rowproductimage = ($result)->fetch(PDO::FETCH_ASSOC);

	if ($numproductimage > 0) {
		$galleryimages = explode('|', $rowproductimage["image"]);
		$response['status'] = 'success';
		$response['count'] = count($galleryimages);
		$response['images'] = $galleryimages;
	} else {
		$response['status'] = 'error';
		$response['message'] = 'No gallery found';
	}

	return $response;
}

function getTimeRangeMessage($lastUpdated) {
    // Current date and time
    $now = new DateTime();
    // Convert last updated date to DateTime object
    $lastUpdatedDate = new DateTime($lastUpdated);
    
    // Calculate the difference
    $interval = $now->diff($lastUpdatedDate);

    // Check the difference and return the appropriate message
    if ($interval->days < 1) {
        return "within the last day";
    } elseif ($interval->days < 7) {
        return "within the last week";
    } elseif ($interval->days < 30) {
        return "within the last month";
    } elseif ($interval->days < 90) {
        return "within the last 3 months";
    } elseif ($interval->days < 365) {
        return "within the last year";
    } else {
        return "more than a year ago";
    }
}

function strip_html_tags($text) {
    // Remove HTML tags
    return strip_tags($text);
}

function generate_shorttext($text, $shorttext = null, $char_limit = 150) {
    if ($shorttext) {
        return $shorttext;
    } else {
        // Strip HTML tags
        $stripped_text = strip_html_tags($text);
        // Extract the first char_limit characters and add ellipsis
        $short_text = substr($stripped_text, 0, $char_limit);
        if (strlen($stripped_text) > $char_limit) {
            $short_text .= '...';
        }
        return $short_text;
    }
}
?>
<!-- END functions -->