<?php
class Install_Config extends InstallerFactory
{
	function start(){
		if(!isset($_POST['submit'])){
			// Defaults can come from the environment (e.g. docker-compose.yml)
			$dbhost = getenv('EZRPG_DB_HOST') ? getenv('EZRPG_DB_HOST') : "localhost";
			$dbuser = getenv('EZRPG_DB_USER') ? getenv('EZRPG_DB_USER') : "root";
			$dbname = getenv('EZRPG_DB_NAME') ? getenv('EZRPG_DB_NAME') : "ezrpg";
			$dbprefix = "ezrpg_";
		}else{
			$dbhost = $_POST['dbhost'];
			$dbuser = $_POST['dbuser'];
			$dbname = $_POST['dbname'];
			$dbpass = $_POST['dbpass'];
			$dbprefix = $_POST['dbprefix'];
			//The prefix is put straight into SQL table names, so only allow safe characters
			$prefix_ok = (preg_match('/^[A-Za-z0-9_]*$/', $dbprefix) === 1);
			$error = 0;
			$error_msg = '';

			//test database connection (the driver only connects on the first query).
			try
			{
				if (!defined('DB_PREFIX')) define('DB_PREFIX', $dbprefix);
				if (!defined('DEBUG_MODE')) define('DEBUG_MODE', 0);
				if (!defined('SHOW_ERRORS')) define('SHOW_ERRORS', 0);
				require_once LIB_DIR . '/const.errors.php';
				$db = DbFactory::factory('pdo', $dbhost, $dbuser, $dbpass, $dbname, 'utf8mb4');
				$db->execute('SELECT 1');
			}
			catch (DbException $e)
			{
				$error = 1;
				$error_msg = ($e->getCode() == DATABASE_ERROR) ? 'Database "' . $dbname . '" does not exist.' : $e->getMessage();
			}
			if($error != 1 && $prefix_ok){
				require_once("../lib/func.rand.php");
				$secret_key = createKey(24);

				//Values are written inside single-quoted PHP strings in config.php, where
				//only \ and ' are special. Escaping them means a value can't end the
				//string early, so it can't break config.php or inject PHP code.
				$dbhost = addcslashes($dbhost, "\\'");
				$dbname = addcslashes($dbname, "\\'");
				$dbuser = addcslashes($dbuser, "\\'");
				$dbpass = addcslashes($dbpass, "\\'");
				$dbprefix = addcslashes($dbprefix, "\\'");
				$secret_key = addcslashes($secret_key, "\\'");

				$config = <<<CONF
<?php
//This file cannot be viewed, it must be included
defined('IN_EZRPG') or exit;

/*
  Title: Config
  The most important settings for the game are set here.
*/

/*
  Variables: Database Connection
  Connection settings for the database.
  
  \$config_server - Database server
  \$config_dbname - Database name
  \$config_username - Username to login to server with
  \$config_password - Password to login to server with
  \$config_driver - Contains the database driver to use to connect to the database.
  \$config_charset - Character set for the database connection.
*/
\$config_server = '{$dbhost}';
\$config_dbname = '{$dbname}';
\$config_username = '{$dbuser}';
\$config_password = '{$dbpass}';
\$config_driver = 'pdo';
\$config_charset = 'utf8mb4';

/*
  Constant:
  This secret key is used in the hashing of player passwords and other important data.
  Secret keys can be of any length, however longer keys are more effective.
  
  This should only ever be set ONCE! Any changes to it will cause your game to break!
  You should save a copy of the key on your computer, just in case the secret key is lost or accidentally changed,.
  
  SECRET_KEY - A long string of random characters.
*/
define('SECRET_KEY', '{$secret_key}');


/*
  Constants: Settings
  Various settings used in ezRPG.
  
  DB_PREFIX - Prefix to the table names
  VERSION - Version of ezRPG
  SHOW_ERRORS - Turn on to show PHP errors.
  DEBUG_MODE - Turn on to show database errors and debug information.
*/
define('DB_PREFIX', '{$dbprefix}');
define('VERSION', '1.0.8');
define('SHOW_ERRORS', 0);
define('DEBUG_MODE', 0);
?>
CONF;
				$fh = fopen('../config.php', 'w');
				fwrite($fh, $config);
				fclose($fh);
				$this->header();
				echo "<h2>Configuration file written</h2>\n";
				echo "<p>The configuration has ben verified, and the config.php file has been successfully written.</p><br />\n";
				echo "<a href=\"index.php?step=Populate\">Continue to next step</a>";
				$this->footer();
				die;
			}
		}
		$this->header();
		echo "<h2>Database Configuration</h2><br />\n";
		if (!empty($error_msg))
			echo '<p style="color:#c00"><strong>Could not connect:</strong> ', htmlspecialchars($error_msg), "</p>\n";
		echo '<form method="post">';
		echo '<label>Host</label>';
		echo '<input type="text" name="dbhost" value="' . htmlspecialchars($dbhost, ENT_QUOTES) . '" />';
		echo '<label>Database Name</label>';
		echo '<input type="text" name="dbname" value="' . htmlspecialchars($dbname, ENT_QUOTES) . '" />';
		echo '<label>User</label>';
		echo '<input type="text" name="dbuser" value="' . htmlspecialchars($dbuser, ENT_QUOTES) . '" />';
		echo '<label>Password</label>';
		echo '<input type="password" name="dbpass" value="" />';
		echo '<label>Table Prefix (Optional)</label>';
		if (isset($prefix_ok) && !$prefix_ok)
			echo '<p style="color:#c00">The table prefix can only contain letters, numbers and underscores.</p>';
		echo '<input type="text" name="dbprefix" value="', htmlspecialchars($dbprefix, ENT_QUOTES), '" />';
		echo '<p>You can enter a prefix for your table names if you like.<br />This can be useful if you will be sharing the database with other applications, or if you are running more than one ezRPG instance in a single database.</p>';
		echo '<input type="submit" name="submit" value="Submit"  class="button" />';
		echo '</form>';
	}
}
?>
