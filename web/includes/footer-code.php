<!-- START footer-code -->

<script src="https://unpkg.com/swiper@14.4.0/swiper-bundle.min.js"></script>

<!-- Bootstrap Stuff -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>




<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/prettify/188.0.0/prettify.min.js"></script>
<script>
   try {
      prettyPrint();
   } catch (e) {}
</script>

  <!-- <script src="<?php echo $baseURL; ?>/js/custom.js"></script> -->


<script>
   var swiper = new Swiper(".mySwiper", {
      slidesPerView: 1,
      spaceBetween: 10,
      fadeEffect: {
         crossFade: true
      },
      autoplay: true,
      pagination: {
         el: ".swiper-pagination",
         clickable: true,
      },
      effect: "fade",
      breakpoints: {
         640: {
            slidesPerView: 1,
            spaceBetween: 10,
         },
         768: {
            slidesPerView: 1,
            spaceBetween: 10,
         },
         1024: {
            slidesPerView: 1,
            spaceBetween: 10,
         },
      },
   });

   var swiper = new Swiper(".HotSwiper", {
      spaceBetween: 10,
      autoplay: true,
      pagination: {
         el: ".swiper-pagination",
         clickable: true,
      },
      navigation: {
         nextEl: ".swiper-button-next",
         prevEl: ".swiper-button-prev",
      },
      breakpoints: {
         640: {
            slidesPerView: 2,
            spaceBetween: 10,
         },
         768: {
            slidesPerView: 3,
            spaceBetween: 10,
         },
         1024: {
            slidesPerView: 4,
            spaceBetween: 10,
         },
      },
   });
</script>

<script>
   // $(document).on('click','a.nav-link',function(){
   // 	$(this).parent().find().addClass("active");
   // });

   $("a.clickdown").on('click', function() {
      $(".announcementbx").slideToggle();
   });

   $("a.close").on('click', function() {
      $(".announcementbx").slideUp();
   });

   $('.dropdown-menu a.dropdown-toggle').on('click', function(e) {
      if (!$(this).next().hasClass('show')) {
         $(this).parents('.dropdown-menu').first().find('.show').removeClass("show");
      }

      var $subMenu = $(this).next(".dropdown-menu");
      $subMenu.toggleClass('show');

      $(this).parents('li.nav-item.dropdown.show').on('hidden.bs.dropdown', function(e) {
         $('.dropdown-submenu .show').removeClass("show");

      });

      return false;
   });
</script>





<!-- END footer-code -->
<?php include __DIR__ . '/super-announcement.php'; ?>

<?php include __DIR__ . '/scroll-tools.php'; ?>
