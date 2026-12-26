<?php require_once __DIR__ . '/../../../private/DevelopmentBanner.php'; renderDevelopmentBanner(); ?>
<!-- START header -->
<?php
$user_role = $USER->getUserRole();
$cmsIsTech = CmsAccess::isTech($user);

?>
<header class="header white-bg">

    <?php if ($cmsIsTech): ?>
    <?php if (!empty($simpleDashboard)) { ?>
    <button type="button" class="sidebar-toggle-box dashboard-menu-toggle" aria-controls="sidebar" aria-expanded="false">
        <svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M3 6h18M3 12h18M3 18h18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg><span class="sr-only">Show menu</span>
    </button>
    <?php } else { ?>
    <div class="sidebar-toggle-box">
        <i class="fa fa-bars"></i>
    </div>
    <?php } ?>
    <?php endif; ?>
    <a href="dashboard.php?home=1" class="admin-home-button" aria-label="Home" title="Dashboard home">
        <svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m3 10 9-7 9 7M5 9v12h5v-7h4v7h5V9" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </a>
    <!--logo start-->
    <a href="dashboard.php?home=1" class="logo">w<span>IT</span>eCanvas</a>
	
        <h3 class="d-flex justify-content-center" style="padding-top:10px;"><?php echo $prefs["prefCompanyName"]; ?></h3>

    <div class="top-nav d-flex justify-content-end" style="margin-top:-45px; ">
        <!--search & user info start-->
        <ul class="nav text-right pull-right  top-menu">

            <!-- user login dropdown start-->
            <li class="dropdown">
                <a data-toggle="dropdown" class="dropdown-toggle" href="#">
                    <?php
                    if ($user['image'] == "") {
                        echo '<img class="logged-img-cms" alt="" src="img/avatar1_small.jpg" style="max-width:50px;">';
                    } else {
                        echo '<img class="logged-img-cms" alt="" src="img/profile/' . $user['image'] . '" style="max-width:50px;"">';
                    }
                    ?>
                    <span class="username">Logged in as : <b><?php echo $user['firstname'] . " " . $user['surname']; ?></b></span>

                </a>
                <ul class="dropdown-menu extended logout dropdown-menu-right">
                    <div class="log-arrow-up"></div>

                    <li><a href="logout.php"><i class="fa fa-key"></i> Log Out</a></li>
                </ul>

            </li>

            <!-- user login dropdown end -->
        </ul>
        <!--search & user info end-->
    </div>
</header>

<!-- END header -->