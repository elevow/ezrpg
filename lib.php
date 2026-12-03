<?php
//This file cannot be viewed, it must be included
defined('IN_EZRPG') or exit;

//Requires

//Functions
require_once (LIB_DIR . '/func.log.php');
require_once (LIB_DIR . '/func.rand.php');
require_once (LIB_DIR . '/func.text.php');
require_once (LIB_DIR . '/func.player.php');
require_once (LIB_DIR . '/func.validate.php');

//Classes
require_once (LIB_DIR . '/class.dbfactory.php');
require_once (LIB_DIR . '/class.imagebar.php');
require_once (LIB_DIR . '/class.modulefactory.php');
require_once (LIB_DIR . '/class.base_module.php');
require_once (LIB_DIR . '/class.hooks.php');

//Exceptions
require_once (LIB_DIR . '/exception.db.php');

//Constants
require_once (LIB_DIR . '/const.errors.php');


//External Libraries
//HTML Purifier. The bundled version refuses to register its autoloader after
//Composer's, so it has to be loaded first (until it moves to Composer, #3).
require_once (EXT_DIR . '/htmlpurifier/HTMLPurifier.auto.php');
require_once (EXT_DIR . '/htmlpurifier/HTMLPurifier/Filter/ExtractStyleBlocks.php');

//Composer packages (Smarty). Run "composer install" in the game folder to create vendor/.
if (!is_file(dirname(__FILE__) . '/vendor/autoload.php'))
{
    header('HTTP/1.1 500 Internal Server Error');
    exit('ezRPG is missing its third-party libraries. Run <code>composer install</code> in the game folder.');
}
require_once (dirname(__FILE__) . '/vendor/autoload.php');
?>
