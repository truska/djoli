<?php
require_once __DIR__ . '/../../private/db.php';

/**
 * Paypal class
 *
 * Class to manage Paypal payments
 * 
 **/
class Paypal
{
   private $paypalId;
   private $paypalIdTest;
   private $sandbox;
   private $returnUrl;
   private $cancelUrl;
   private $notifyUrl;
   private $currency;
   private $paypalUrl;

   public function __construct()
   {
      $this->initializePaypalConfig();
   }

   private function initializePaypalConfig()
   {
      $baseURL = "http://{$_SERVER['SERVER_NAME']}";

      $sqlGetPaypalInfo = "SELECT * FROM preferences 
      WHERE `name` LIKE '%paypal%'";
      $queryGetPaypalInfo = (DB::query($sqlGetPaypalInfo))->fetchAll(PDO::FETCH_ASSOC);

      foreach ($queryGetPaypalInfo as $respaypal) {
         $name = $respaypal["name"];
         $value = $respaypal["value"];

         if ($name == "prefPaypalBusiness") {
            $this->paypalId = $value;
         }

         if ($name == 'prefPaypalBusinessTest') {
            $this->paypalIdTest = $value;
         }

         if ($name == "prefPaypalReturnURL") {
            $this->returnUrl = "$baseURL/$value";
         }

         if ($name == "prefPaypalCancelURL") {
            $this->cancelUrl = "$baseURL/$value";
         }

         if ($name == "prefPaypalMode") {
            $this->sandbox = ($value === 'test') ? true : false;
         }
      }

      $this->notifyUrl = 'ipn.php';
      // Get the currency from preferences_shop table
      $queryC = "SELECT `name`, `value` FROM `preferences_shop` WHERE 
      `name` LIKE 'prefCurrency'";
      $resultC = (DB::query($queryC))->fetch(PDO::FETCH_ASSOC);
      $this->currency = $resultC["value"];
      // End currency
      $this->paypalUrl = $this->sandbox ? "https://www.sandbox.paypal.com/cgi-bin/webscr" : "https://www.paypal.com/cgi-bin/webscr";
   }

   public function getPaypalId()
   {
      return $this->sandbox ? $this->paypalIdTest : $this->paypalId;
   }

   public function isSandbox()
   {
      return $this->sandbox;
   }

   public function getReturnUrl()
   {
      return $this->returnUrl;
   }

   public function getCancelUrl()
   {
      return $this->cancelUrl;
   }

   public function getNotifyUrl()
   {
      return $this->notifyUrl;
   }

   public function getCurrency()
   {
      return $this->currency;
   }

   public function getPaypalUrl()
   {
      return $this->paypalUrl;
   }

}
