<?php
class Modal
{
   private $content;
   private $formId;
   private $formContent;

   public function __construct($content, $formId = -1, $formContent = '')
   {
      $this->content = $content;
      $this->formId = $formId;
      $this->formContent = $formContent;
   }

   public function show()
   {
      echo '
      <style>
         /* Modal styles */
         .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0);
            transition: background-color 0.3s ease-in-out;
         }

         .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            transform: scale(0);
            transition: transform 0.3s ease-in-out;
         }

         /* Responsive styles */
         @media screen and (max-width: 600px) {
            .modal-content {
               width: 100%;
            }
         }
      </style>

      <div id="myModal" class="modal">
         <div class="modal-content">
            ' . $this->content . '';

            if ($this->formId != -1) echo '
            <form id="' . $this->formId . '">
               ' . $this->formContent . '
            </form>';

            echo '
            <button id="closeModal">Close</button>
         </div>
      </div>

      <script>
         var modal = document.getElementById("myModal");
         var btn = document.getElementById("myBtn");
         var close = document.getElementById("closeModal");

         btn.onclick = function() {
            modal.style.backgroundColor = "rgba(0, 0, 0, 0.4)";
            modal.style.display = "block";
            modal.getElementsByClassName("modal-content")[0].style.transform = "scale(1)";
         }

         close.onclick = function() {
            modal.style.backgroundColor = "rgba(0, 0, 0, 0)";
            modal.getElementsByClassName("modal-content")[0].style.transform = "scale(0)";
            setTimeout(function() {
               modal.style.display = "none";
            }, 300);
         }

         window.onclick = function(event) {
            if (event.target == modal) {
               modal.style.backgroundColor = "rgba(0, 0, 0, 0)";
               modal.getElementsByClassName("modal-content")[0].style.transform = "scale(0)";
               setTimeout(function() {
                  modal.style.display = "none";
               }, 300);
            }
         }
      </script>';
   }
}
