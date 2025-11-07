<?php
require __DIR__ . '/includes/auth.php';

logout_resident();

header('Location: index.php');
exit();
