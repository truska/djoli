<!-- START config.php -->
<?php
//require_once('stripe/vendor/autoload.php');
	
	if ($prefs['prefStripeStatus'] == 'test' OR $prefs['prefStripeStatus'] == 'Test') {
		$stripPK = $prefs['prefStripePKTest'];
		$stripSK = $prefs['prefStripeSKTest'];

		$stripe = array(
			"secret_key"      => $prefs['prefStripeSKTest'],
			"publishable_key" => $prefs['prefStripePKTest']
		);
	}

	if ($prefs['prefStripeStatus'] == 'live' OR $prefs['prefStripeStatus'] == 'Live'){
		$stripPK = $prefs['prefStripePKLive'];
		$stripSK = $prefs['prefStripeSKLive'];

		$stripe = array(
			"secret_key"      => $prefs['prefStripeSKLive'],
			"publishable_key" => $prefs['prefStripePKLive']
		);
	}

?>
<!-- END config.php -->