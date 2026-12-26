<!-- START include-announcementbar.php -->
<?php
// Get announcement
$selectannouncement = "SELECT * FROM `announcement` WHERE `announcement_type` = 'announcement' AND `showfrom` <= CURDATE() AND `showto` >= CURDATE() AND `showonweb` = 'Yes' AND `archived` = '0' ORDER BY `sort` ";
$queryannouncement = DB::run($conn, $selectannouncement);
$numrannouncement = ($queryannouncement)->rowCount();

if ($numrannouncement > 0) {
    $rowannouncement = ($queryannouncement)->fetch(PDO::FETCH_ASSOC);

    $status = ($rowannouncement["status"] == "show") ? 'show' : '';
    $iconClass = ($status == 'show') ? 'fas fa-chevron-circle-up' : 'fas fa-chevron-circle-down';
    $iconOpenColor = $rowannouncement["iconopencolor"];
    $iconCloseColor = $rowannouncement["iconclosecolor"];
?>
<style>
    .collapse-icon {
        cursor: pointer;
        font-size: 2.5rem; /* Increase the size of the icon */
    }
    .announcement h5,
    .announcement p,
    .announcement {
        color: <?php echo $rowannouncement["textcolor"]; ?>;
    }
</style>
<div style="background-color: <?php echo $rowannouncement["bgcolor"]; ?>;">
    <div class="container announcement">
        <div class="row justify-content-center">
            <div id="accordion" class="col-12">
                <div class="card" style="border: 0px; background-color: transparent;">
                    <div class="card-header" id="headingOne" style="display: flex; align-items: center;">
                        <div class="col-11 text-center">
                            <h5 class="mb-0" style="font-size: 1.5rem;" onclick="toggleCollapse()">
                                <?php echo $rowannouncement["heading"]; ?>
                            </h5>
                        </div>
                        <div class="col-1 text-right">
                            <span class="collapse-icon" onclick="toggleCollapse()">
                                <i class="<?php echo $iconClass; ?>" id="collapseIcon" style="color: <?php echo ($status == 'show') ? $iconCloseColor : $iconOpenColor; ?>;"></i>
                            </span>
                        </div>
                    </div>
                    <div id="collapseOne" class="collapse <?php echo $status; ?>" aria-labelledby="headingOne" data-bs-parent="#accordion">
                        <div class="card-body" style="padding: 30px;">
                            <?php echo $rowannouncement["text"]; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    function toggleCollapse() {
        var collapseElement = document.getElementById('collapseOne');
        var collapse = new bootstrap.Collapse(collapseElement, {
            toggle: true
        });
    }

    var collapseElement = document.getElementById('collapseOne');
    var iconOpenColor = '<?php echo $iconOpenColor; ?>';
    var iconCloseColor = '<?php echo $iconCloseColor; ?>';
    
    collapseElement.addEventListener('show.bs.collapse', function () {
        var icon = document.getElementById('collapseIcon');
        icon.classList.remove('fa-chevron-circle-down');
        icon.classList.add('fa-chevron-circle-up');
        icon.style.color = iconCloseColor; // Adjust color for open state
    });

    collapseElement.addEventListener('hide.bs.collapse', function () {
        var icon = document.getElementById('collapseIcon');
        icon.classList.remove('fa-chevron-circle-up');
        icon.classList.add('fa-chevron-circle-down');
        icon.style.color = iconOpenColor; // Adjust color for closed state
    });
</script>

<?php
}
?>
<!-- END include-announcementbar.php -->
