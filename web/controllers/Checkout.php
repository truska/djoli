<?php

/**
 * Checkout class
 * 
 * @version    1.0.0
 * @author     Salva TDR
 * 
 * @var string $orderno    Order Number
 * @var array $checkout    Checkout data
 */
class Checkout
{
   protected $orderno;
   protected $userID;
   protected $checkout;

   function __construct($orderno, $userid)
   {
      $this->orderno = $orderno;
      $this->userID = $userid;
   }


   /**
    * Get order from order_checkoutdetail
    *
    * @return array 
    */
   public function getOrder()
   {
      $response = [];

      $query = "SELECT * FROM `order_checkoutdetail` 
      WHERE `orderno` = '{$this->orderno}'
      AND `userid` = '{$this->userID}'";
      $result = DB::query($query);
      $count = ($result)->rowCount();

      if ($count > 0) {
         $orderCheckout = ($result)->fetch(PDO::FETCH_ASSOC);

         $response = [
            'status' => 'success',
            'code' => 200,
            'data' => $orderCheckout
         ];
      } else {
         $response = [
            'status' => 'no_data',
            'code' => 400,
            'message' => 'No orders found'
         ];
      }

      return $response;
   }

   /**
    * Check if the order is deliverable
    *
    * This function checks if the order is deliverable or not.
    *
    * @return boolean  Return true if order is deliverable, false if not
    */
   public function isOrderDeliverable()
   {
      $orderno = $this->orderno;

      $sqlgetisdeliverable = "SELECT * FROM `cart` 
      WHERE `orderno` = '$orderno'";
      $querygetisdeliverable = DB::query($sqlgetisdeliverable);

      $countdeliverable = 0;

      while ($resgetdeliverable = ($querygetisdeliverable)->fetch(PDO::FETCH_ASSOC)) {
         $productid = $resgetdeliverable["proid"];

         $sqlgetprocode = "SELECT * FROM `products` 
         WHERE `id` = $productid 
         AND isdeliverable = 'No'";
         $querygetprocode = DB::query($sqlgetprocode);
         $countprodev = ($querygetprocode)->rowCount();

         if ($countprodev > 0) { // If product is not deliverable
            $countdeliverable++;
            continue;
         }

         $sqlgetattrdev = "SELECT * FROM `product_order_attr` 
         WHERE `orderno` = '$orderno'";
         $querygetattrdev = DB::query($sqlgetattrdev);

         while ($resgetattrdev = ($querygetattrdev)->fetch(PDO::FETCH_ASSOC)) {
            $subattrid = $resgetattrdev["subattr_id"];
            $attrid = $resgetattrdev["attr_id"];

            if ($subattrid != 0) {
               $sqlgetsubattr = "SELECT * FROM `product-subattribute` 
               WHERE `id` = '$subattrid' 
               AND `isdeliverable` = 'No'";
               $querygetsubattr = DB::query($sqlgetsubattr);
               $countsubattr = ($querygetsubattr)->rowCount();

               if ($countsubattr > 0) { // If subattribute is not deliverable
                  $countdeliverable++;
               }
            } else {
               $sqlgetattr = "SELECT * FROM `product-attribute` 
               WHERE `id` = $attrid 
               AND `isdeliverable` = 'No'";
               $querygetattr = DB::query($sqlgetattr);
               $countattr = ($querygetattr)->rowCount();

               if ($countattr > 0) { // If attribute is not deliverable
                  $countdeliverable++;
               }
            }
         }
      }

      if ($countdeliverable > 0) { // If at least one item is not deliverable
         return false;
      } else { // If all items are deliverable
         return true;
      }
   }

   public function getCountry($id = null)
   {
      $response = [];
      if ($id != null) {
         $query = "SELECT * FROM `country` 
         WHERE `id` = $id";
         $result = DB::query($query);
         $count = ($result)->rowCount();
   
         if ($count > 0) {
            $country = ($result)->fetch(PDO::FETCH_ASSOC);
            $response = [
               'status' => 'success',
               'code' => 200,
               'data' => $country
            ];
         } else {
            $response = [
               'status' => 'no_data',
               'code' => 400,
               'message' => 'No country found'
            ];
         }
      }else {
         $response = [
            'status' => 'no_data',
            'code' => 400,
            'message' => 'No country found'
         ];
      }

      return $response;
   }

   function getCartData($orderno, $userid, $Curr)
   {
      $sqlgetcart = "SELECT *, p.isdeliverable FROM cart AS c 
      INNER JOIN products AS p ON p.id = c.proid 
      WHERE c.orderno = '$orderno' 
      AND c.userid = $userid 
      AND linkedproid = 0";
      $querygetcart = DB::query($sqlgetcart);

      $i = 1;
      $finaltotal = 0;
      $data = "";

      while ($resgetcart = ($querygetcart)->fetch(PDO::FETCH_ASSOC)) {
         $pname = $resgetcart["name"];
         $shortname = $resgetcart["shortname"];
         $pprice = $resgetcart["prototalprice"];
         $isdeliverablepro = $resgetcart["isdeliverable"];
         $proid = $resgetcart["proid"];
         $linkedproid = $resgetcart["linkedproid"];
         $finaltotal += $pprice;
         $finaltotal = number_format($finaltotal, 2);

         $title = $shortname ? $shortname : $pname;

         $attrlist = "";
         $sqlgetattributes = "SELECT * FROM `product_order_attr` 
         WHERE `proid` = $proid";
         $querygetattrributes = DB::query($sqlgetattributes);
         $countsubattr = ($querygetattrributes)->rowCount();

         if ($countsubattr > 0) {
            while ($resgetattribute = ($querygetattrributes)->fetch(PDO::FETCH_ASSOC)) {
               $attrname = $resgetattribute["attr_name"];
               $subattrname = $resgetattribute["subattr_name"];
               $titleattrname = "$attrname $subattrname";
               $attrlist .= "<tr>
                  <td class='leftpanel' id='prodetail$i' colspan=2 style='padding:5px;font-size:12px;display:none'>&nbsp;&nbsp;<i class='fas fa-angle-right'></i> <i>$attrname - $subattrname</i></td>
               </tr>";
            }
         } else {
            $titleattrname = $title;
         }

         $txtcolor = "";

         if ($isdeliverablepro == "No") {
            $txtcolor = "color:red";
         } else {
            $sqlgetattrdev = "SELECT * FROM `product_order_attr` 
            WHERE `proid` = $proid";
            $querygetattrdev = DB::query($sqlgetattrdev);
            $countdev = ($querygetattrdev)->rowCount();

            if ($countdev > 0) {
               while ($resgetattrdev = ($querygetattrdev)->fetch(PDO::FETCH_ASSOC)) {
                  $subattrid = $resgetattrdev["subattr_id"] ? $resgetattrdev["subattr_id"] : 0;
                  $attrid = $resgetattrdev["attr_id"];

                  if ($subattrid != 0) {
                     $sqlgetsubattr = "SELECT * FROM `product-subattribute` WHERE `id` = '$subattrid' 
                     AND `isdeliverable` = 'No'";
                     $querygetsubattr = DB::query($sqlgetsubattr);
                     $countsubattr = ($querygetsubattr)->rowCount();

                     if ($countsubattr > 0) {
                        $txtcolor = "color:red";
                     }
                  } else {
                     $sqlgetattr = "SELECT * FROM `product-attribute` 
                     WHERE `id` = $attrid 
                     AND `isdeliverable` = 'No'";
                     $querygetattr = DB::query($sqlgetattr);
                     $countattr = ($querygetattr)->rowCount();

                     if ($countattr > 0) {
                        $txtcolor = "color:red";
                     }
                  }
               }
            }
         }

         $data .= "<tr>
            <td onclick='showmore($i)' class='leftpanel' style='padding:5px;font-size:13px;$txtcolor' data-toggle='tooltip' data-placement='top'  title='$titleattrname'><i class='fas fa-angle-double-right'></i> $title</td>
            <td class='rightpanel' style='padding:5px'>$Curr $pprice</td>
         </tr>";

         $sqlgetlinked = "SELECT *, p.isdeliverable FROM cart AS c 
         INNER JOIN products AS p ON p.id = c.proid 
         WHERE c.orderno = '$orderno' 
         AND c.userid = $userid 
         AND linkedproid = $proid";
         $querygetlinked = DB::query($sqlgetlinked);
         $countgetlinked = ($querygetlinked)->rowCount();

         if ($countgetlinked > 0) {
            $resgetlinked = ($querygetlinked)->fetch(PDO::FETCH_ASSOC);
            $pname1 = $resgetlinked["name"];
            $shortname1 = $resgetlinked["shortname"];
            $pprice1 = $resgetlinked["prototalprice"];
            $isdeliverablepro1 = $resgetlinked["isdeliverable"];
            $proid1 = $resgetlinked["proid"];
            $finaltotal += $pprice;
            $finaltotal = number_format($finaltotal, 2);

            $title1 = $shortname1 ? $shortname1 : $pname1;
            $titleattrname1 = $title1;

            $data .= "<tr>
               <td onclick='showmore($i)' class='leftpanel' style='padding-top:5px;margin-left:10px;font-size:13px;$txtcolor' data-toggle='tooltip' data-placement='top'  title='$titleattrname1'><i class='fas fa-angle-double-right'></i> $title1</td>
               <td class='rightpanel' style='padding:5px'>$Curr $pprice1</td>
            </tr>";
         }

         $txtcolor = "";
         $i++;
      }

      return $data;
   }

   /**
    * Update cart
    * 
    * @param array $params  Parameters to update
    * @return boolean True if cart updated successfully, false if not
    */
   function updateCart($params) {
      $query = "UPDATE `cart` SET ";
      $i = 0;
      foreach ($params as $key => $value) {
         if ($i == 0) {
            $query .= "`$key` = '$value'";
         } else {
            $query .= ", `$key` = '$value'";
         }
         $i++;
      }
      $query .= " WHERE `orderno` = '{$this->orderno}'";
      $result = DB::query($query);

      if ($result) {
         return true;
      } else {
         return false;
      }
   }

   /**
    * Update order checkout detail
    * 
    * @param array $params  Parameters to update
    * @return boolean True if order checkout detail updated successfully, false if not
    */
   function updateOrderCheckoutDetail($params) {
      $query = "UPDATE `order_checkoutdetail` SET ";
      $i = 0;
      foreach ($params as $key => $value) {
         if ($i == 0) {
            $query .= "`$key` = '$value'";
         } else {
            $query .= ", `$key` = '$value'";
         }
         $i++;
      }
      $query .= " WHERE `orderno` = '{$this->orderno}'";
      $result = DB::query($query);

      if ($result) {
         return true;
      } else {
         return false;
      }
   }

   function getPaymentMethod($id) {
      $response = [];

      $query = "SELECT * FROM `paymentmethod`
      WHERE `id` = $id";
      $result = DB::query($query);
      $count = ($result)->rowCount();

      if ($count > 0) {
         $paymentMethod = ($result)->fetch(PDO::FETCH_ASSOC);

         $response = [
            'status' => 'success',
            'code' => 200,
            'data' => $paymentMethod
         ];
      } else {
         $response = [
            'status' => 'no_data',
            'code' => 400,
            'message' => 'No payment method found'
         ];
      }

      return $response;
   }

   function getShippingMethod($id) {
      $response = [];

      $query = "SELECT * FROM `shippingmethods`
      WHERE `id` = $id";
      $result = DB::query($query);
      $count = ($result)->rowCount();

      if ($count > 0) {
         $shippingMethod = ($result)->fetch(PDO::FETCH_ASSOC);

         $response = [
            'status' => 'success',
            'code' => 200,
            'data' => $shippingMethod
         ];
      } else {
         $response = [
            'status' => 'no_data',
            'code' => 400,
            'message' => 'No shipping method found'
         ];
      }

      return $response;
   }

   function getOrderProducts() {
      $response = [];
      // Get the product and the proquantity column from cart table
      $query = "SELECT p.*, c.proprice, c.proquantity, c.prototalprice FROM `products` AS p 
      INNER JOIN `cart` AS c ON p.id = c.proid 
      WHERE c.orderno = '{$this->orderno}'";
      // $query = "SELECT * FROM `products` WHERE `id` IN (
      //    SELECT `proid` FROM `cart` WHERE `orderno` = '{$this->orderno}'
      // )";
      $result = DB::query($query);
      $count = ($result)->rowCount();

      if ($count > 0) {
         $products = ($result)->fetchAll(PDO::FETCH_ASSOC);

         $response = [
            'status' => 'success',
            'code' => 200,
            'count' => $count,
            'data' => $products
         ];
      } else {
         $response = [
            'status' => 'no_data',
            'code' => 400,
            'message' => 'No products found'
         ];
      }

      return $response;
   }
}