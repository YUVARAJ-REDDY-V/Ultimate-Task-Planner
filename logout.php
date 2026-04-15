<?php
require_once 'auth.php';
logoutUser();
header('Location: login.php?logout=1');
exit();
?>
