<?php
session_start();
session_unset();
session_destroy();
header("Location: ../index.php?page=includes/PC_Builder.inc.php");
exit();
