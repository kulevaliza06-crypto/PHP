<?php $page = basename($_SERVER['PHP_SELF']); ?>
<div class="navbar">
    <h1>Sanatatea pielii</h1>
    <nav>
        <a href="index.php" <?= $page=='index.php'?'class="active"':'' ?>>Dashboard</a>
        <a href="pacienti.php" <?= $page=='pacienti.php'?'class="active"':'' ?>>Pacienti</a>
        <a href="investigatii.php" <?= $page=='investigatii.php'?'class="active"':'' ?>>Investigatii</a>
        <a href="rezultate.php" <?= $page=='rezultate.php'?'class="active"':'' ?>>Rezultate</a>
    </nav>
</div>
