</main>
<footer>
    <div class="page-container">
        <?php
        $footercompanyInfo = $GLOBALS['footercompanyInfo'] ?? null;
        $footerOpeningHours = $GLOBALS['footerOpeningHours'] ?? [];
        ?>
        <div class="site-footer__details">
            <div class="site-footer__contact">
                <?php if (!empty($footercompanyInfo)): ?>
                    <img class="site-footer__logo"
                         src="<?= htmlspecialchars($footercompanyInfo['logoKey'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="Glitterhaus Cinema logo">
                    <address>
                        <span><?= htmlspecialchars($footercompanyInfo['address'], ENT_QUOTES, 'UTF-8') ?></span>
                        <a href="tel:<?= htmlspecialchars($footercompanyInfo['phoneNumber'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($footercompanyInfo['phoneNumber'], ENT_QUOTES, 'UTF-8') ?></a>
                        <a href="mailto:<?= htmlspecialchars($footercompanyInfo['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($footercompanyInfo['email'], ENT_QUOTES, 'UTF-8') ?></a>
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