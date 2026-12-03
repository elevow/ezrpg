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
require_once (LIB_DIR . '/func.csrf.php');
require_once (LIB_DIR . '/func.password.php');
require_once (LIB_DIR . '/func.session.php');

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
//Composer packages (Smarty, HTML Purifier). Run "composer install" in the game folder to create vendor/.
if (!is_file(dirname(__FILE__) . '/vendor/autoload.php'))
{
    header('HTTP/1.1 500 Internal Server Error');
    exit('ezRPG is missing its third-party libraries. Run <code>composer install</code> in the game folder.');
}
require_once (dirname(__FILE__) . '/vendor/autoload.php');
?>
