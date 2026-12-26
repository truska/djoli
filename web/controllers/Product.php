<?php

/**
 * Product class
 *
 * @version    1.0.0
 * @package    Salva TDR
 **/
class Product
{
   function __construct()
   {
   }

   public static function getProduct($productID)
   {
      $response = [];

      $query = "SELECT * FROM `products` 
      WHERE `id` = $productID";
      $result = DB::query($query);
      $count = ($result)->rowCount();

      if ($count == 0) {
         $response = [
            'status' => 'no_data',
            'code' => 400,
            'message' => 'Product not found'
         ];
      } else {
         $product = ($result)->fetch(PDO::FETCH_ASSOC);

         $response = [
            'status' => 'success',
            'code' => 200,
            'data' => $product
         ];
      }

      return $response;
   }
}