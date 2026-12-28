<!-- START dashboard -->
<?php

// Turn off error reporting
error_reporting(0);
// Turn on error reporting
//error_reporting(1);
$simpleDashboard = true;
$pageType = '' ; // Used to prevent controller/formField.php from Loading on Preference editing page(s)
include('setting/main-top-files.php');
require_once __DIR__.'/controllers/siteStructure.php';
$cmsIsTech=CmsAccess::isTech($user);
$cmsCanMenu=CmsAccess::allowed($conn,$user,'menu');
?>

<!DOCTYPE html>
<html lang="en">
<head>
   <?php
        if ($cmsIsTech) include("controllers/dashboard.php");
        include("include/header-code.php");
   ?>
   <!-- Ensure Bootstrap CSS is included -->
   <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
   <style>
      .dashboard-home .nav-tabs .nav-link { padding: 18px 28px; font-size: 20px; }
      .dashboard-home .nav-link:focus-visible,
      .dashboard-home button:focus-visible,
      .dashboard-home .dashboard-action:focus-visible,
      .dashboard-menu-toggle:focus-visible { outline: 3px solid #174ea6; outline-offset: 4px; }
      .dashboard-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 28px; max-width: 960px; margin: 28px 0; }
      .dashboard-action { display: flex; align-items: center; justify-content: center; gap: 12px; min-height: 80px; padding: 16px; border: 2px solid #215478; border-radius: 10px; background: #edf5fb; color: #153c59; font-size: 21px; font-weight: 600; cursor: default; }
      a.dashboard-action { cursor: pointer; }
      a.dashboard-action:hover { background: #dcecf8; color: #153c59; }
      .dashboard-action small { display: block; margin-top: 12px; font-size: 17px; font-weight: normal; }
      button.dashboard-menu-toggle { margin-top: 8px; margin-right: 15px; padding: 14px 20px; min-height: 56px; border: 2px solid #35404d; border-radius: 6px; background: #fff; color: #263442; font-size: 18px; cursor: pointer; }
      button.dashboard-action {cursor:pointer;}
      #menu-confirm {width:min(580px,calc(100% - 32px));max-height:85vh;overflow:auto;border:2px solid #315b78;border-radius:12px;padding:28px;color:#263442;font-size:18px;}
      #menu-confirm::backdrop {background:rgba(0,0,0,.6);}
      #menu-confirm h2 {font-size:26px;margin:0 0 16px;}
      .menu-confirm-actions {display:flex;flex-wrap:wrap;gap:16px;margin-top:24px;}
      .menu-confirm-actions button,.menu-confirm-actions a {display:inline-flex;align-items:center;justify-content:center;min-height:56px;padding:12px 22px;border:2px solid #315b78;border-radius:7px;background:#fff;color:#173f5a;font-size:18px;font-weight:600;text-decoration:none;}
      .menu-confirm-actions a {background:#245879;color:#fff;}
   </style>
</head>
<body class="dashboard-home">
    <script>
        // Desktop uses this existing class to collapse the sidebar.
        if (window.matchMedia('(min-width: 769px)').matches) {
            document.body.classList.add('is-sidebar-nav-open');
        }
    </script>
    <?php if ($cmsIsTech): ?>
    <script type="text/javascript">
        var counts = <?php echo json_encode($allCountsDataBySection); ?>;
        var sectionNames = <?php echo json_encode($sectionNames); ?>;
        console.log(counts);
    </script>
    <?php endif; ?>

   <section id="container" data-top="dashboard|">
      <?php
      include("include/header.php");
      include("include/sidebar.php");
      ?>
      <!--sidebar end-->
      <!--main content start-->
      <section id="main-content">
         <section class="wrapper">
            <!-- Container for the dynamic cards -->
            <div class="row state-overview d-flex justify-content-left">
               <div class="col-12"></div>

               <div class="col-sm-12 col-md-12">
                   <div class="block-flat" style="padding:0px 0px">
                       <div class="block-flat">
                           <div class="content">
                               <div class="row dash-cols">
                                   <div class="col-sm-12 col-md-12">
                                       <?php if ($cmsIsTech): ?>
                                       <ul class="nav nav-tabs" role="tablist" aria-label="Dashboard">
                                           <li class="nav-item">
                                               <a class="nav-link active" id="home-tab" href="#cms-home" data-toggle="tab" role="tab" aria-controls="cms-home" aria-selected="true">Home</a>
                                           </li>
                                           <li class="nav-item">
                                               <a class="nav-link" id="welcome-tab" href="#profile" data-toggle="tab" role="tab" aria-controls="profile" aria-selected="false">Welcome</a>
                                           </li>
                                           <li class="nav-item">
                                               <a class="nav-link" id="stats-tab" href="#stats" data-toggle="tab" role="tab" aria-controls="stats" aria-selected="false">Stats</a>
                                           </li>
                                       </ul>
                                       <?php endif; ?>

                                       <div class="tab-content mt-3">
                                           <div class="tab-pane fade show active" id="cms-home" role="<?= $cmsIsTech?'tabpanel':'region' ?>" <?= $cmsIsTech?'aria-labelledby="home-tab"':'aria-label="Website tasks"' ?>>
                                               <h2>Manage your website</h2>
                                               <p>Choose a task to get started.</p>
                                               <div class="dashboard-actions">
<?php if(CmsAccess::allowed($conn,$user,'pages')): ?>                                                   <a class="dashboard-action" href="simple-pages.php"><i class="fa fa-file-lines" aria-hidden="true"></i> Pages</a><?php endif; ?>
<?php if(CmsAccess::allowed($conn,$user,'blogs')): ?>                                                   <a class="dashboard-action" href="simple-blogs.php"><i class="fa fa-newspaper" aria-hidden="true"></i> Blogs</a><?php endif; ?>
<?php if(CmsAccess::allowed($conn,$user,'announcements')): ?>                                                   <a class="dashboard-action" href="simple-announcements.php"><i class="fa fa-bullhorn" aria-hidden="true"></i> Announcements</a><?php endif; ?>
<?php if(CmsAccess::allowed($conn,$user,'mixes')): ?>                                                   <a class="dashboard-action" href="simple-mixes.php"><i class="fa fa-headphones" aria-hidden="true"></i> Mixes</a><?php endif; ?>
                                                   <?php if(CmsAccess::allowed($conn,$user,'menu')): ?><button class="dashboard-action" type="button" id="open-menu-confirm" aria-haspopup="dialog" aria-controls="menu-confirm"><i class="fa fa-list" aria-hidden="true"></i> Menu</button><?php endif; ?>
<?php if(CmsAccess::allowed($conn,$user,'design')): ?>                                                   <a class="dashboard-action" href="simple-design.php"><i class="fa fa-images" aria-hidden="true"></i> Global Design</a><?php endif; ?>
<?php if(CmsAccess::allowed($conn,$user,'settings')): ?>                                                   <a class="dashboard-action" href="simple-settings.php"><i class="fa fa-gear" aria-hidden="true"></i> Settings</a><?php endif; ?>
                                                   <?php if(CmsAccess::isAdmin($user)): ?><a class="dashboard-action" href="simple-admin.php"><i class="fa fa-user-shield" aria-hidden="true"></i> Admin</a><?php endif; ?>
<?php if(CmsAccess::allowed($conn,$user,'ai_prompts')): ?><a class="dashboard-action" href="simple-ai-prompts.php"><i class="fa fa-copy" aria-hidden="true"></i> AI Prompts</a><?php endif; ?>
                                               </div>
                                           </div>
                                           <?php if ($cmsIsTech): ?>
                                           <div class="tab-pane fade" id="profile" role="tabpanel" aria-labelledby="welcome-tab">
                                               <h2 class="hthin">Welcome to your Web Site Management</h2>
                                               <p></p>
                                               <div class="row">
                                                   <div class="col-md-5 col-sm-6">
                                                       <h3>Truska CMS</h3>
                                                       <h4>Site: <?php echo $prefs["prefCompanyName"];?></h4>
                                                       <h5>URL: <?php echo $_SERVER['SERVER_NAME'];?></h5>
                                                       <h5>User: <?php echo $user["username"];?></h5>
                                                   </div>
                                                   <div class="col-md-5 col-sm-6">
                                                       <div class="row">
                                                           <div class='col-md-4 col-sm-6 img-fluid'>
                                                               <img src='img/profile/<?php echo $user["image"];?>' style='max-width:150px; '>
                                                           </div>
                                                           <div class='col-md-4 col-sm-6 img-fluid text-align:left'>
                                                               <img src='../filestore/images/logos/icon.png' style='max-width:150px; '>
                                                           </div>
                                                       </div>
                                                   </div>
                                                   <?php
                                                   if ($remoteAddr == $truskaIP) {
                                                   ?>
                                                        <div class="col-md-5 col-sm-6">
                                                            <h5>Tech Stuff - Truska only</h5>
                                                            <p><a href="<?php echo $baseURL ;?>/wccms/admin-database-fields.php" class="btn btn-info btn-lg">Check Database</a></p>
                                                        </div>
                                                    <?php
                                                    }
                                                    ?>
                                               </div>
                                           </div>

                                           <div class="tab-pane fade" id="stats" role="tabpanel" aria-labelledby="stats-tab">
                                               <div id="counts-container"></div>
                                               <script type="text/javascript">
                                                   document.addEventListener('DOMContentLoaded', function() {
                                                       var countsContainer = document.getElementById('counts-container');
                                                       Object.keys(counts).forEach(function(section) {
                                                           var sectionMainContainer = document.createElement('div');
                                                           sectionMainContainer.className = 'container my-3';
                                                           var sectionHeaderRow = document.createElement('div');
                                                           sectionHeaderRow.className = 'row';
                                                           var sectionHeaderCol = document.createElement('div');
                                                           sectionHeaderCol.className = 'col-12';
                                                           var header = document.createElement('h2');
                                                           header.textContent = sectionNames[section] ? sectionNames[section] : 'Section ' + section;
                                                           sectionHeaderCol.appendChild(header);
                                                           sectionHeaderRow.appendChild(sectionHeaderCol);
                                                           sectionMainContainer.appendChild(sectionHeaderRow);
                                                           var cardsRow = document.createElement('div');
                                                           cardsRow.className = 'row';
                                                           counts[section].forEach(function(countData) {
                                                               var colDiv = document.createElement('div');
                                                               colDiv.className = 'col-lg-3 col-md-6';
                                                               var cardSection = document.createElement('section');
                                                               cardSection.className = 'card';
                                                               var symbolDiv = document.createElement('div');
                                                               symbolDiv.className = 'symbol';
                                                               symbolDiv.style.backgroundColor = countData.colour;
                                                               var iElement = document.createElement('i');
                                                               iElement.className = 'fal ' + countData.symbol;
                                                               symbolDiv.appendChild(iElement);
                                                               var valueDiv = document.createElement('div');
                                                               valueDiv.className = 'value';
                                                               var h1Element = document.createElement('h1');
                                                               h1Element.className = 'count';
                                                               h1Element.innerHTML = countData.number;
                                                               var pElement = document.createElement('p');
                                                               pElement.innerHTML = countData.name;
                                                               valueDiv.appendChild(h1Element);
                                                               valueDiv.appendChild(pElement);
                                                               cardSection.appendChild(symbolDiv);
                                                               cardSection.appendChild(valueDiv);
                                                               colDiv.appendChild(cardSection);
                                                               cardsRow.appendChild(colDiv);
                                                           });
                                                           sectionMainContainer.appendChild(cardsRow);
                                                           countsContainer.appendChild(sectionMainContainer);
                                                       });
                                                   });
                                               </script>
                                           </div>
                                           <?php endif; ?>
                                       </div>
                                   </div>
                               </div>
                           </div>
                       </div>
                   </div>
               </div>
            </div>
         </section>
      </section>
      <?php if ($cmsCanMenu): ?>
      <dialog id="menu-confirm" aria-labelledby="menu-confirm-title" aria-describedby="menu-confirm-description">
          <h2 id="menu-confirm-title">Open menu management?</h2>
          <p id="menu-confirm-description">The menu controls how people find their way around the website. Are you sure you want to continue?</p>
          <div class="menu-confirm-actions"><button type="button" id="menu-confirm-no" autofocus>No</button><a href="simple-menu.php">Yes, open menu</a></div>
      </dialog>
      <?php endif; ?>
      <?php include("include/footer-code.php"); ?>
      <script src="js/menu-confirm.js"></script>
      <script>
          (function () {
              var toggle = document.querySelector('.dashboard-menu-toggle');
              if (!toggle) return;
              function updateMenuButton() {
                  var collapsed = window.matchMedia('(min-width: 769px)').matches
                      ? document.body.classList.contains('is-sidebar-nav-open')
                      : !document.body.classList.contains('is-sidebar-nav-open');
                  toggle.setAttribute('aria-expanded', String(!collapsed));
                  toggle.querySelector('span').textContent = collapsed ? 'Show menu' : 'Hide menu';
              }
              toggle.addEventListener('click', updateMenuButton);
              window.addEventListener('resize', updateMenuButton);
              updateMenuButton();
          })();
      </script>
   </section>

<?php

if ($cmsIsTech) {
$section = fetchUniqueSections();
$allCountsDataBySection = [];
$countsDataJson = json_encode($allCountsDataBySection);

if ($countsDataJson === false) {
    $countsDataJson = '[]';
}
}
?>

<!-- Output the counts to JavaScript -->

</body>
</html>
<!-- END dashboard -->
