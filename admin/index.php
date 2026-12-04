<?php
define('IN_EZRPG', true);
define('IN_ADMIN', true);

require_once '../init.php';

//Require admin rank
if (!is_object($player) || $player->rank < 5)
{
    header('Location: ../index.php');
    exit;
}

$default_mod = 'Index';

$module_name = ( (isset($_GET['mod']) && ctype_alnum($_GET['mod'])) ? $_GET['mod'] : $default_mod );

//Every form must send this session's CSRF token, see lib/func.csrf.php
if ($_SERVER['REQUEST_METHOD'] === 'POST')
    requireCsrf('index.php?mod=' . $module_name);

//Admin header hook
$module_name = $hooks->run_hooks('admin_header', $module_name);

//Begin module
$module = ModuleFactory::adminFactory($db, $tpl, $player, $module_name);
$module->start();

//Admin footer hook
$hooks->run_hooks('admin_footer', $module_name);
?>
