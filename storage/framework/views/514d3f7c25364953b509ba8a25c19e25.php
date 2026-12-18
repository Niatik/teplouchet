<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!--<link href="/css/app.css" rel="stylesheet">-->
    <!--<link href='https://fonts.googleapis.com/css?family=Open+Sans:400,700,300,300italic,400italic,600,600italic,700italic,800,800italic&subset=latin,cyrillic-ext,cyrillic' rel='stylesheet' type='text/css'>-->
    <style>
        html, body, div, span, applet, object, iframe,
        h1, h2, h3, h4, h5, h6, p, blockquote, pre,
        a, abbr, acronym, address, big, cite, code,
        del, dfn, em, img, ins, kbd, q, s, samp,
        small, strike, strong, sub, sup, tt, var,
        b, u, i, center,
        dl, dt, dd, ol, ul, li,
        fieldset, form, label, legend,
        table, caption, tbody, tfoot, thead, tr, th, td,
        article, aside, canvas, details, embed,
        figure, figcaption, footer, header, hgroup,
        menu, nav, output, ruby, section, summary,
        time, mark, audio, video {
            margin: 0;
            padding: 0;
            border: 0;
            /*font-size: 100%;*/
            vertical-align: baseline;
        }
        /* HTML5 display-role reset for older browsers */
        article, aside, details, figcaption, figure,
        footer, header, hgroup, menu, nav, section {
            display: block;
        }
        body {
            line-height: 1;
        }
        ol, ul {
            list-style: none;
        }
        blockquote, q {
            quotes: none;
        }
        blockquote:before, blockquote:after,
        q:before, q:after {
            content: '';
            content: none;
        }
        table {
            border-collapse: collapse;
            border-spacing: 0;
        }
        @font-face {
            font-family: 'Roboto';
            font-style: normal;
            font-weight: normal;
            src: url(fonts/Roboto-Regular.ttf) format('truetype');
        }
        @font-face {
            font-family: 'Roboto';
            font-style: normal;
            font-weight: bold;
            src: url(fonts/Roboto-Bold.ttf) format('truetype');
        }
        .border-table {
            border: 1px solid black;
            width: 100%;
        }

        .label-table {

        }

        th, td {
            padding: 2px 5px 2px 5px;
            text-align: left;
        }
        body {
            font-family: 'Roboto', sans-serif;
            font-size: 12px;
            padding: 10px 50px 10px 50px;
            margin: 10px 10px 10px 10px;
        }
        h1 {
            font-size: large;
            text-align: center;
        }

        .right-label {
            padding-left: 450px;
        }
        img {
            float: right;
        }
        .page-header {
            clear: both;
        }
        .red-row {
            background-color: red;
            color: white;
        }
    </style>
</head>
<body>
    <div class="page-header">
        <h1>
            Отчет
            <br/>
            о потреблении тепловой энергии и теплоносителя
            <br/>
            <?php echo e($period); ?>

        </h1>
    </div>

    <br/>


    <table class="label-table">
        <tr>
            <td>Абонент:</td>
            <td><?php echo e($node->name); ?></td>
            <td class="right-label">Тип Прибора:</td>
            <td><?php echo e($node->device?->name); ?></td>
        </tr>
        <tr>
            <td>Адрес:</td>
            <td><?php echo e($node->address); ?></td>
            <td class="right-label">Номер прибора:</td>
            <td><?php echo e($node->mark_hash); ?></td>
        </tr>
    </table>

    <table class="border-table">
        <thead>
            <tr>
                <?php $__currentLoopData = $col_headers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col_header): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <th data-sortable="false" class="border-table"><?php echo e($col_header); ?></th>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $reading_rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reading_row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($reading_row[count($reading_row) - 1]): ?>
                    <tr class="red-row">
                <?php else: ?>
                    <tr>
                <?php endif; ?>
                    <?php for($i = 0; $i < count($reading_row) - 1; $i++): ?>
                        <td class="border-table"><?php echo e($reading_row[$i]); ?></td>
                    <?php endfor; ?>
                </tr>

            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>

    <br/>

    <?php if(count($reading_rows_sum) > 0): ?>
    <h4>Показания счетчиков:</h4>
    <table class="border_table">
        <thead>
            <tr>
                <?php $__currentLoopData = $col_headers_sum; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col_header): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <th data-sortable="false" class="border-table"><?php echo e($col_header); ?></th>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tr>
        </thead>
        <tbody>
        <?php $__currentLoopData = $reading_rows_sum; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reading_row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr>
                <?php $__currentLoopData = $reading_row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <td class="border-table"><?php echo e($item); ?></td>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
    <?php endif; ?>
</body>
</html><?php /**PATH /Users/nikitadragunov/Code/laravel/teplouchet/resources/views/node/report.blade.php ENDPATH**/ ?>