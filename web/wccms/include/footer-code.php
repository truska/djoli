<!-- START footer-code -->

<!-- ✅ Bootstrap Bundle (with Popper.js) -->
 <!--
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-Fy6S3B9q64WdZWQUiU+q4/2Lc9npb8tCaSX9FK7E8HnRr0Jz8D6OP9dO5Vg3Q9ct" crossorigin="anonymous"></script>
-->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

 <!-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script> -->

<!-- ✅ jQuery UI (required for .sortable()) -->
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/smoothness/jquery-ui.css">


<!-- ✅ Slidebar / Accordion / Utility Scripts -->
<!-- <script class="include" type="text/javascript" src="js/jquery.dcjqaccordion.2.7.js"></script> --> <!-- No longer used -->
<script src="js/jquery.scrollTo.min.js"></script>
<script src="js/jquery.nicescroll.js" type="text/javascript"></script>
<script src="js/respond.min.js"></script>
<script src="js/slidebars.min.js"></script>

<!-- ✅ DataTables JS -->
<script src="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.5.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.5.2/js/buttons.bootstrap4.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/1.5.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.5.2/js/buttons.print.min.js"></script>
<script src="https://cdn.datatables.net/buttons/1.5.2/js/buttons.colVis.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.2.3/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.2.3/js/responsive.bootstrap4.min.js"></script>

<!-- ✅ Form validation & wizard -->
<script src="js/bootstrap-validator.min.js" type="text/javascript"></script>
<script src="js/jquery.steps.min.js" type="text/javascript"></script>
<script src="js/jquery.validate.min.js" type="text/javascript"></script>

<!-- ✅ Common page-wide and specific scripts -->
<script src="js/common-scripts.js"></script>
<script src="js/jquery.stepy.js"></script>
<script src="js/gritter.js" type="text/javascript"></script>
<!-- <script src="js/pulstate.js" type="text/javascript"></script> -->

<!-- Flatpickr Date picker for managed formating -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13"></script>

<!-- <script>console.log("✅ footer-code.php loaded");</script> -->

<!-- END footer-code -->

<script src="js/announcement-editor.js?v=1"></script>

<?php if (!empty($cmsScrollControls)):
    $scrollToolsAssetBase = '';
    include __DIR__.'/../../includes/scroll-tools.php';
    unset($scrollToolsAssetBase);
?>
<script src="js/eye-gaze-scroll.js?v=<?= filemtime(__DIR__.'/../js/eye-gaze-scroll.js') ?>" defer></script>
<?php endif; ?>

<?php include __DIR__.'/archive-dialog.php'; ?>
