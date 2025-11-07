<?php
require __DIR__ . '/includes/auth.php';

logout_officer();

header('Location: index.php');
exit();
