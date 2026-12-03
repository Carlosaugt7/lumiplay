<?php
require __DIR__ . '/lib/bootstrap.php';

start_session();

if (isset($_SESSION['reseller_id'])) {
    audit('reseller_logout', 'Revendedor #' . $_SESSION['reseller_id']);
}

unset($_SESSION['reseller_id'], $_SESSION['reseller_last_seen']);

header('Location: ' . panel_path('/reseller_login.php'));
exit;
