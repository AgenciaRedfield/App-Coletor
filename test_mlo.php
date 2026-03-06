<?php
require_once __DIR__ . '/config/db_connect.php';
try {
    $stmt = $conn->query("SELECT * FROM consinco.mlo_cargaecontroletq WHERE rownum = 1");
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        print_r(array_keys($row));
    } else {
        echo "No data.";
    }
} catch (Exception $e) {
    echo $e->getMessage();
}
