</main>
<footer>
    <div class="page-container">
        <?php
        $footerContactInfo = $GLOBALS['footerContactInfo'] ?? null;
        $footerOpeningHours = $GLOBALS['footerOpeningHours'] ?? [];
        ?>
        <div class="site-footer__details">
            <div class="site-footer__contact">
                <?php if (!empty($footerContactInfo)): ?>
                    <img class="site-footer__logo"
                         src="<?= htmlspecialchars($footerContactInfo['logoKey'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="Glitterhaus Cinema logo">
                    <address>
                        <span><?= htmlspecialchars($footerContactInfo['address'], ENT_QUOTES, 'UTF-8') ?></span>
                        <a href="tel:<?= htmlspecialchars($footerContactInfo['phoneNumber'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($footerContactInfo['phoneNumber'], ENT_QUOTES, 'UTF-8') ?></a>
                        <a href="mailto:<?= htmlspecialchars($footerContactInfo['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($footerContactInfo['email'], ENT_QUOTES, 'UTF-8') ?></a>
                    </address>
                <?php endif; ?>
            </div>
            <div class="site-footer__hours">
                <h2>Opening hours</h2>
                <?php if (!empty($footerOpeningHours)): ?>
                    <ul>
                        <?php foreach ($footerOpeningHours as $hours): ?>
                            <li>
                                <span><?= htmlspecialchars($hours['dayOfTheWeek'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span>
                                    <?php if ($hours['openTime'] === null || $hours['closeTime'] === null): ?>
                                        Closed
                                    <?php else: ?>
                                        <?= htmlspecialchars(substr($hours['openTime'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                        &ndash;
                                        <?= htmlspecialchars(substr($hours['closeTime'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                    <?php endif; ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
        <p class="site-footer__copyright">&copy; <?= date('Y') ?> Glitterhaus Cinema</p>
    </div>
</footer>
</body>
</html>