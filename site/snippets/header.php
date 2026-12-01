<header class="header">
    <h1><a href="<?= $site->url() ?>"><?= $site->title() ?></a></h1>
    <nav class="nav">
        <?php if ($site->infoText()->isNotEmpty() && $site->infoLabel()->isNotEmpty()): ?>
            <button class="nav-label slider-toggle" type="button" aria-controls="info-slider"
                aria-expanded="false"><?= $site->infoLabel() ?></button>
        <?php endif ?>
        <?php if ($site->contactText()->isNotEmpty() && $site->contactLabel()->isNotEmpty()): ?>
            <button class="nav-label slider-toggle" type="button" aria-controls="contact-slider" aria-expanded="false">
                <?= $site->contactLabel() ?></button>
        <?php endif ?>
        <button class="nav-label show-all" type="button" hidden>show all</button>
    </nav>
</header>