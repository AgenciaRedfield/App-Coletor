<?php
require 'c:\xampp\htdocs\AppConferenciaV3\config\init_config.php';
$sql = "SELECT * FROM TABLE(" . DB_WEBSCHEMA . ".megag_pkg_confsepar.fn_listquebraconflote(891942, 1))";
$stmt = $conn->prepare($sql);
$stmt->execute();
print_r($stmt->fetch(PDO::FETCH_ASSOC));
