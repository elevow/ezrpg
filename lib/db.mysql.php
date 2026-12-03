<?php
//This file cannot be viewed, it must be included
defined('IN_EZRPG') or exit;

/*
  Class: Db_mysql
  Backwards-compatibility alias for <Db_pdo>.

  The original driver used PHP's mysql_* extension, which was removed in PHP 7.
  Existing config.php files still set $config_driver = 'mysql', so this class
  keeps them working on the PDO driver without any changes.

  See Also:
  - <Db_pdo>
  - <DbFactory>
*/
require_once (dirname(__FILE__) . '/db.pdo.php');

class Db_mysql extends Db_pdo
{
}
?>
