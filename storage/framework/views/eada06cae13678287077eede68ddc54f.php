<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->
    <title><?php echo $__env->yieldContent('title'); ?></title>
    <meta name="description" content="<?php echo $__env->yieldContent('description'); ?>">

    <!-- Bootstrap -->
    <link href="/css/app.css" rel="stylesheet">
    <link href="/css/dataTables.bootstrap.css" rel="stylesheet">
    <link href="/css/dashboard.css" rel="stylesheet">
    <link href="/css/bootstrap-datepicker3.css" rel="stylesheet">

    <style>
        body {
            padding-top: 70px;
            padding-bottom: 100px;
        }
        .red-row {
            background-color: red;
            color: white;
        }
        .yellow-row {
            background-color: yellow;
        }
        .orange-row {
            background-color: orange;
            color: white;
        }
    </style>


    <!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/html5shiv/3.7.2/html5shiv.min.js"></script>
    <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
    <![endif]-->
</head>
<body id="app-layout">
<nav class="navbar navbar-inverse navbar-fixed-top">
    <div class="container">
        <div class="navbar-header">

            <!-- Collapsed Hamburger -->
            <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#spark-navbar-collapse">
                <span class="sr-only">Toggle Navigation</span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>

            <!-- Branding Image -->
            <a class="navbar-brand" href="<?php echo e(url('/')); ?>">
                ТОО "ЮК-ДАСУ
            </a>
        </div>

        <div class="collapse navbar-collapse" id="spark-navbar-collapse">

            <!-- Right Side Of Navbar -->
            <ul class="nav navbar-nav navbar-right">
                <!-- Authentication Links -->
                <?php if(Auth::guest()): ?>
                    <li><a href="<?php echo e(url('/auth/login')); ?>">Логин</a></li>
                    
                <?php else: ?>
                    <li class="dropdown">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-expanded="false">
                            <?php echo e(Auth::user()->name); ?> <span class="caret"></span>
                        </a>

                        <ul class="dropdown-menu" role="menu">
                            <li><a href="<?php echo e(url('/auth/logout')); ?>"><i class="fa fa-btn fa-sign-out"></i>Выход</a></li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="row">
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <?php echo $__env->make('partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php echo $__env->make('partials.success', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    </>
</div>

<div class="container-fluid">
    <div class="row">
        <div class="col-sm-3 col-md-2 sidebar">
            <ul class="nav nav-sidebar">
                <li><a href="/admin/users">Пользователи<span class="sr-only">(current)</span></a></li>
                <li><a href="/admin/employees">Сотрудники</a></li>
                <li><a href="/admin/nodes">Узлы</a></li>
            </ul>
        </div>

        <?php echo $__env->yieldContent('content'); ?>
    </div>
</div>

<!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->
<script src="/js/app.js"></script>
<script type="text/javascript" src="/js/bootstrap-datepicker.js"></script>
<script type="text/javascript" src="/js/bootstrap-datepicker.ru.js"></script>
<script>
    $(document).ready(function(){
        $pn = location.pathname;
        if ($pn === "/admin") {
            $pn = $pn + '/users'
        }

        a = $pn.indexOf("/", 1);
        b = $pn.lastIndexOf("/");
        if (a != b) {
            a = $pn.indexOf("/", a + 1);
            $pn = $pn.substr(0, a);
        }
        $(".nav-sidebar > li.active").removeClass("active");
        $('li a[href = "' + $pn + '"]').parent().addClass("active");
    });
</script>
<!-- Include all compiled plugins (below), or include individual files as needed -->
<?php echo $__env->yieldContent('scripts'); ?>
</body>
</html><?php /**PATH /Users/nikitadragunov/Code/laravel/teplouchet/resources/views/admin/layouts/master.blade.php ENDPATH**/ ?>