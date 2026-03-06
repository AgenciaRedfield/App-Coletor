<?php


define('DB_HOST', '10.14.35.22');
define('DB_PORT', '1521');
define('DB_SCHEMA', 'consinco');
define('DB_WEBSCHEMA', 'megaweb');
define('DB_SID', 'CONSINCO');
define('DB_USER', 'MEGAWEB');
define('DB_PASSWORD', 'HOMOLOGA');
define('DB_CHARSET', 'charset=UTF8');
define('DB_OPT', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,]);
define('DB_SERVICESID', 'SERVICE_NAME=teste.vmnetwork.vcnmegag.oraclevcn.com');
define('DB_CONN_STR', 'oci:dbname=(DESCRIPTION=(ADDRESS_LIST=(ADDRESS=(PROTOCOL=TCP)(HOST=' . DB_HOST . ')(PORT=' . DB_PORT . ')))(CONNECT_DATA=(' . DB_SERVICESID . ')));' . DB_CHARSET);
define('DB_DEBUG', '');
define('DB_PKG_SEGURANCA', 'megag_pkg_seguranca');
define('DB_PKG_CARREG', 'megag_pkg_carreg_hml');
define('DB_PKG_PORTARIA', 'megag_pkg_portaria');
define('DB_PKG_MATAPOIO', 'megag_pkg_matapoio');
define('DB_PKG_ISCA', 'megag_pkg_isca');
define('DB_PKG_LOTLEIETQ', 'megag_pkg_loteleituraetq');
define('DB_PKG_LEITURAGS1', 'megag_pkg_leiturags1');
define('DB_PKG_CARREGREV', 'megag_pkg_carregrev');
define('DB_PKG_REMUNERACAO', 'megag_pkg_remuneracao');
define('DB_PKG_TRANSBORDO', 'megag_pkg_carregtransb');
define('DB_PKG_IMOBILIZADO','megag_pkg_contabil_imobilizado');
define('DB_PKG_FRETEIRO','megag_pkg_freteiro');
define('DB_PKG_CARREGV2','megag_pkg_conferencia_v2');

try {

	$conn = new PDO(DB_CONN_STR, DB_USER, DB_PASSWORD, DB_OPT);
} catch (PDOException $e) {

	$ret = ['status' => 401, 'tiporet' => 'E', 'codret' => 'ERRODBGERAL', 'ico' => 'error', 'msg' => fnLogErro($e->getMessage()), 'qtd' => 1];
	echo json_encode($ret);
	exit();
}
