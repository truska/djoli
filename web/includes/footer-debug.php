<!-- START footer debug -->
<style>
	.debugarea {
		color: #fff;
		background-color: darkkhaki;
		font-weight: 200;
		font-size: 16px;
	}
</style>
	<div class="footer_sec debugarea" data-top="footer-debug|">

		<div class="container">

			<div class="row">

				<div class="col-md-3">

					<div class="itemfooter">
						<h3>Access Info</h3>
						<?php
						echo "<p>";
						echo "Page id: " . $slugID . " [$ slugID]<br>";
						echo "segs [0]: " . $segs[0] . "<br>";
						echo "segs [1]: " . $segs[1] . "<br>";
						echo "segs [2]: " . $segs[2] . "<br>";
						echo "segs [3]: " . $segs[3] . "<br>";
						echo "segs [4]: " . $segs[4] . "<br>";
						echo "segs [5]: " . $segs[5] . "<br>";
						echo "</p>";
						echo "<p><a href='".$baseURL."/wccms/dashboard.php' target='_blank'>WCCMS</a></p>" ;
						?>
					</div>
				</div>

				<div class="col-md-3">
					<div class="itemfooter">
						<h3>Preference Info</h3>
						<?php
						echo "<p>";
						echo "Spam Check : " . $prefs["prefCookieCheck"] . "<br>";
						echo "Cookie Check : " . $prefs["prefCookieCheck"] . "<br>";
						echo "Global Debug : " . $GlobalDebug . "<br>";
						echo "IP : " . $_SERVER['REMOTE_ADDR'] . "<br>";
						echo "Tru IP : " . $prefs['prefTruskaIP'] . "<br>";
						echo "</p>";
						?>
						<h3>Spam Check Info</h3>
						<?php
						echo "<p>";
						echo "Spam Check : " . $prefs["prefIPSpamLookup"] . "<br>";
						echo "Spam Send : " . $prefs["prefspamNoSend"] . "<br>";
						echo "Spam Write : " . $prefs["prefspamNoWrite"] . "<br>";
						echo "</p>";
						?>
					</div>
				</div>

				<div class="col-md-3">
					<div class="itemfooter">
						<h3>Shop Info</h3>
						<?php
						echo "<p>";
						echo "Collection : " . $prefs["prefCollection"] . " (predSHOP)<br>";
						echo "Collection : " . $prefs["prefCollection"] . " (prefs)<br>";
						echo "Show Weight : " . $prefs["prefShowWeightCol"] . " (prefs)<br>";
						echo "Show Weight : " . $prefs["prefShowWeightCol"] . " (prefs)<br>";
						echo "Show VAT : " . $prefs["prefShowVAT"] . " (prefs)<br>";

						echo "<h3>Order Info</h3>";
						echo "Site Prefix : " . $prefix . "<br>";
						echo "Cookie cookiedata : " . $cookiedata . "<br>";
						echo "Cookie $ Cookie : " . $_COOKIE[$prefix . "usercookie"] . "<br>";
						echo "Order No  : " . $orderno . "<br>";
						echo "Session Order No  : " . $_SESSION["orderno"] . "<br>";
						echo "</p>";

						?>
					</div>
				</div>

				<div class="col-md-3">
					<div class="itemfooter">
						<h3>SQL Stuff</h3>
						<?php
						echo "<p>";
						echo "Content SQL:<br>";
					//	echo "" . $selectcontent . "</p>";
						echo "<p>Content ids:<br>";
						echo "" . $contentitems . "<hr>";
						echo "</p>";
						?>
					</div>
				</div>

			</div>

		</div>

	</div>

<!-- END footer debug -->