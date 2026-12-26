<?php
class EmailSender
{
   private $from;
   private $to;
   private $subject;
   private $headers;
   private $message;
   private $BCC = 'clients@truska.com';
   private $CC;

   public function __construct($from, $to, $subject, $message, $style = null, $CC = null, $BCC = null)
   {
      $this->from = $from;
      $this->to = $to;
      $this->subject = $subject;
      $msg = '<!DOCTYPE html>';
      $msg .= '<html lang="en">';
      $msg .= '<head>';
      $msg .= '<meta charset="utf-8">';
      $msg .= '<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">';
      if ($style != null) {
         $msg .= '<style>';
         $msg .= $style;
         $msg .= '</style>';
      }
      $msg .= '</head>';
      $msg .= '<body>';
      $msg .= $message;
      $msg .= '</body>';
      $msg .= '</html>';
      $this->message = $msg;
      if ($BCC != null) {
         // Check if BCC is an array
         if (is_array($BCC)) {
            $this->BCC = implode(',', $BCC);
         }else {
            $this->BCC = $BCC;
         }
      }

      $headers[] = 'MIME-Version: 1.0';
      $headers[] = 'Content-type: text/html; charset=iso-8859-1';
      $headers[] = 'From: ' . $this->from;
      $headers[] = 'Bcc: ' . $this->BCC;
      if ($CC != null  || $CC != '') { // If $CC is different from null or empty string, add it to the headers
         $this->CC = $CC;
         $headers[] = 'Cc: ' . $this->CC;
      }

      // Additional headers
      // $headers[] = 'To: Mary <mary@example.com>, Kelly <kelly@example.com>';

      $this->headers = $headers;
   }

   public function send()
   {
      return mail($this->to, $this->subject, $this->message, implode("\r\n", $this->headers), '-f ' . $this->from);
   }

   public function getMessage()
   {
      return $this->message;
   }

   public function getHeaders()
   {
      return $this->headers;
   }
}
