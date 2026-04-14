<?php
session_start();
session_unset();
session_destroy();
header("Location: PaginaDelivery1.php");
exit();
?>
