<?php
//This page cannot be viewed, it must be included
defined('IN_EZRPG') or exit;

//Headers
//header("Cache-Control: no-cache, must-revalidate"); // HTTP/1.1
//header("Expires: Mon, 26 Jul 1997 05:00:00 GMT"); // Date in the past

//Constants
define('CUR_DIR', realpath(dirname(__FILE__)));
define('MOD_DIR', CUR_DIR . '/modules');
define('ADMIN_DIR', CUR_DIR . '/admin');
define('LIB_DIR', CUR_DIR . '/lib');
define('HOOKS_DIR', CUR_DIR . '/hooks');

require_once CUR_DIR . '/config.php';

//Show errors?
(SHOW_ERRORS == 0)?error_reporting(0):error_reporting(E_ALL);

require_once(CUR_DIR . '/lib.php');

//Start Session, see lib/func.session.php
startSession();


//Database
try
{
    $db = DbFactory::factory($config_driver, $config_server, $config_username, $config_password, $config_dbname, isset($config_charset) ? $config_charset : null);
}
catch (DbException $e)
{
    $e->__toString();
}

//Database password no longer needed, unset variable
unset($config_password);


//HTML Purifier Config
$purifier_config = HTMLPurifier_Config::createDefault();
$purifier_config->set('HTML.Allowed', 'b,a[href],i,br,em,strong,ul,li');
$purifier_config->set('URI.Base', $_SERVER['DOCUMENT_ROOT']);
$purifier_config->set('URI.MakeAbsolute', true);
$purifier_config->set('URI.DisableExternal', true);
//Don't write definition cache files into vendor/. Only short messages are
//purified, so building the definition on each use is cheap.
$purifier_config->set('Cache.DefinitionImpl', null);
$purifier = new HTMLPurifier($purifier_config);


//Smarty
$tpl = new \Smarty\Smarty();
$tpl->setTemplateDir(CUR_DIR . '/smarty/templates/');
$tpl->setCompileDir(CUR_DIR . '/smarty/templates_c/');
$tpl->setConfigDir(CUR_DIR . '/smarty/configs/');
$tpl->setCacheDir(CUR_DIR . '/smarty/cache/');
//Templates read variables that are often unassigned (e.g. $GET_MSG). Smarty 3
//treated those as empty; keep that instead of a warning on every page.
$tpl->muteUndefinedOrNullWarnings();

//Token for forms that change data, see lib/func.csrf.php
$tpl->assign('CSRF_TOKEN', csrfToken());

//Initialize $player
$player = 0;

//Create a hooks object
$hooks = new Hooks($db, $tpl, $player);

//Include all hook files
$hook_files = scandir(HOOKS_DIR);

foreach($hook_files as $hook_file)
{
    $path_parts = pathinfo(HOOKS_DIR . '/' . $hook_file);
    //Files without an extension (., .., dotfiles) have no 'extension' key
    if (isset($path_parts['extension']) && $path_parts['extension'] == 'php' && $path_parts['basename'] != 'index.php')
        include_once (HOOKS_DIR . '/' . $hook_file);
}

//Run login hooks on player variable
$player = $hooks->run_hooks('player', 0);
?>
