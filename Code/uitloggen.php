<?php
session_start();
session_destroy();
header("Location: reallogin.php");
exit;
