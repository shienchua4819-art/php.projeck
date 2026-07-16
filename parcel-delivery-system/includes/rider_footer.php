    </main>

    <nav class="rider-bottom-nav">
        <a href="<?= BASE_URL ?>/rider/dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-icon">&#9635;</span><span>Parcels</span>
        </a>
        <a href="<?= BASE_URL ?>/rider/history.php" class="<?= $activeNav === 'history' ? 'active' : '' ?>">
            <span class="nav-icon">&#128337;</span><span>History</span>
        </a>
        <a href="<?= BASE_URL ?>/rider/profile.php" class="<?= $activeNav === 'profile' ? 'active' : '' ?>">
            <span class="nav-icon">&#128100;</span><span>Profile</span>
        </a>
        <a href="<?= BASE_URL ?>/logout.php">
            <span class="nav-icon">&#8629;</span><span>Log Out</span>
        </a>
    </nav>

</div>

<script src="<?= BASE_URL ?>/assets/js/ajax.js"></script>
<script src="<?= BASE_URL ?>/assets/js/tracking.js"></script>
<script src="<?= BASE_URL ?>/assets/js/rider.js"></script>
<?= $extraScripts ?? '' ?>
</body>
</html>
