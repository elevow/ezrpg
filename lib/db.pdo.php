<?php
//This file cannot be viewed, it must be included
defined('IN_EZRPG') or exit;

/*
  Class: Db_pdo
  Database abstraction class for MySQL/MariaDB using PDO.

  Queries with parameters are run as real prepared statements; the <ezrpg>
  table prefix placeholder is still supported. Fetched values are returned as
  strings (like the old mysql_* driver) so existing game logic behaves the same.

  See Also:
  - <DbFactory>
  - <DbException>
*/
class Db_pdo
{
    /*
      Integer: $query_count
      Keeps track of number of queries made in this database connection.
    */
    public $query_count = 0;

    /*
      String: $error
      Contains the last SQL error.
    */
    public $error;

    /*
      String: $query
      Contains the last query executed (with ? placeholders).
    */
    public $query;

    /*
      Boolean: $isConnected
      A boolean showing the status of the database connection.
    */
    public $isConnected = false;

    /*
      Variable: $db
      Contains the PDO connection object.
    */
    protected $db;

    /*
      Variable: $last_stmt
      The PDOStatement from the last query, used by <affected>.
    */
    protected $last_stmt = null;

    /*
      Variables: Connection Details
      $host - Host name of database server. May include a port ("db:3307") or a socket (":/path/to/mysql.sock").
      $dbname - Name of the database.
      $username - Username to connect with.
      $password - Password to connect with.
      $charset - Connection character set, or null to use the server default.
    */
    protected $host;
    protected $dbname;
    protected $username;
    protected $password;
    protected $charset;


    /*
      Constructor: __construct
      Saves the connection data for later use. Does not start a connection yet.

      Parameters:
      $host - Database server
      $username - Username to login with
      $password - Password to login with
      $dbname - Name of database
      $charset - Connection character set (e.g. 'utf8mb4'). Null keeps the server default,
                 which is what installs made with the old mysql driver relied on.
    */
    public function __construct($host='localhost', $username='root', $password='', $dbname='', $charset=null)
    {
        $this->host = $host;
        $this->dbname = $dbname;
        $this->username = $username;
        $this->password = $password;
        $this->charset = $charset;
    }

    /*
      Destructor: __destruct
      Closes the connection to the database server.
    */
    public function __destruct()
    {
        $this->last_stmt = null;
        $this->db = null;
    }

    /*
      Function: execute
      Checks if a connection is made, otherwise first calls <connect>.
      Executes a query and returns the result.

      Parameters:
      $query - A string with the SQL query to execute.
      $params - An optional array of parameters to bind to the ? placeholders, in order.
                Integers and floats are bound as numbers, strings as strings, null as NULL
                and booleans as 0/1.

      Returns:
      A PDOStatement result set, to be passed to <fetch>, <fetchAll>, <numRows> etc.
      On a failed query, it returns false.
      On an SQL error with SHOW_ERRORS on, it throws a <DbException> with the error.

      Example Usage:
      > $query = $db->execute('SELECT username FROM <ezrpg>players WHERE id=?', array($player->id));

      > $query = $db->execute('SELECT COUNT(id) AS count FROM <ezrpg>players');

      See Also:
      - <connect>
    */
    public function execute($query, $params=0)
    {
        if ($this->isConnected === false)
            $this->connect();

        //SQL queries should query for tables with <ezrpg>tablename so that <ezrpg> is replaced with the table prefix.
        $query = str_replace('<ezrpg>', DB_PREFIX, $query);
        $this->query = $query;
        $this->last_stmt = null;

        $has_params = (is_array($params) && count($params) > 0);

        if (DEBUG_MODE === 1)
        {
            echo htmlspecialchars($query);
            if ($has_params)
                echo ' <em>', htmlspecialchars(json_encode(array_values($params))), '</em>';
            echo '<br />';
        }

        try
        {
            if ($has_params)
            {
                $params = array_values($params);

                //Like the old driver, silently drop extra parameters.
                $placeholders = substr_count($query, '?');
                if (count($params) > $placeholders)
                    $params = array_slice($params, 0, $placeholders);

                $stmt = $this->db->prepare($query);
                foreach ($params as $i => $val)
                {
                    if (is_int($val))
                        $stmt->bindValue($i + 1, $val, PDO::PARAM_INT);
                    else if (is_bool($val))
                        $stmt->bindValue($i + 1, (int) $val, PDO::PARAM_INT);
                    else if (is_null($val))
                        $stmt->bindValue($i + 1, null, PDO::PARAM_NULL);
                    else if (is_string($val) || is_float($val))
                        $stmt->bindValue($i + 1, (string) $val, PDO::PARAM_STR);
                    else
                        throw new PDOException('Invalid parameter type at position ' . ($i + 1) . ': ' . gettype($val));
                }
                $stmt->execute();
            }
            else
            {
                $stmt = $this->db->query($query);
            }
        }
        catch (PDOException $e)
        {
            $this->error = $e->getMessage();

            //If showing errors, send exception, otherwise ignore
            if (SHOW_ERRORS === 1)
            {
                $error_msg = '<strong>Query:</strong> <em>' . htmlspecialchars($this->query) . '</em><br /><strong>' . htmlspecialchars($this->error) . '</strong>';
                throw new DbException($error_msg, SQL_ERROR, $e);
            }

            return false;
        }

        $this->last_stmt = $stmt;

        //Update query count
        ++$this->query_count;

        return $stmt;
    }

    /*
      Function: fetch
      Fetches the next row from the result set and returns it as an object.

      Parameters:
      $result - A result set from an SQL query.

      Returns:
      The row as an object, or false if there are no more rows (or the query failed).

      Example Usage:
      > $query = $db->execute('SELECT COUNT(id) AS count FROM <ezrpg>players');
      > $result = $db->fetch($query);
      > echo $result->count;

      See Also:
      - <execute>
      - <fetchRow>
    */
    public function fetch(&$result)
    {
        if (!($result instanceof PDOStatement))
            return false;

        return $result->fetch(PDO::FETCH_OBJ);
    }

    /*
      Function: fetchArray
      Fetches the next row from the result set and returns it as an array,
      indexed both by column name and by column number.

      Parameters:
      $result - A result set from an SQL query.

      Returns:
      An array with the row, or false if there are no more rows (or the query failed).

      Example Usage:
      > $query = $db->execute('SELECT COUNT(`id`) AS `count` FROM `<ezrpg>players`');
      > $result = $db->fetchArray($query);
      > echo $result['count'];

      See Also:
      - <execute>
      - <fetch>
    */
    public function fetchArray(&$result)
    {
        if (!($result instanceof PDOStatement))
            return false;

        return $result->fetch(PDO::FETCH_BOTH);
    }

    /*
      Function: fetchAll
      Fetches all the data from a result set and returns it as an array of results.

      Parameters:
      $result - A result set from an SQL query.
      $return_array - Boolean to return the result as arrays or objects.

      Returns:
      An array of arrays/objects from query results.
      On a failed query, returns an empty array.

      Example Usage:
      > $query = $db->execute('SELECT `id` FROM `<ezrpg>players`');
      > $results = $db->fetchAll($query);
      > foreach ($results as $row)
      >   echo $row->id;

      See Also:
      - <execute>
      - <fetch>
      - <fetchArray>
   */
    public function fetchAll(&$result, $return_array = false)
    {
        if (!($result instanceof PDOStatement))
            return array();

        return $result->fetchAll($return_array === true ? PDO::FETCH_BOTH : PDO::FETCH_OBJ);
    }

    /*
      Function: fetchRow
      Combines <execute> and <fetch> to a single function for fetching single rows of data.
      The result set is closed after the row is fetched.

      Parameters:
      $query - A string with the SQL query to execute.
      $params - An optional array of parameters to use with parameter binding.

      Returns:
      The first row as an object, or false if there were no rows (or the query failed).

      Example Usage:
      > $result = $db->fetchRow('SELECT COUNT(id) AS count FROM <ezrpg>players');
      > echo $result->count;

      See Also:
      - <execute>
      - <fetch>
    */
    public function fetchRow($query, $params=0)
    {
        $result = $this->execute($query, $params);
        $ret = $this->fetch($result);
        if ($result instanceof PDOStatement)
            $result->closeCursor();
        return $ret;
    }

    /*
      Function: numRows
      Returns the number of rows in a result set.

      Parameters:
      $result - A result set from an SQL query.

      Returns:
      The number of rows in the result set, or 0 if the query failed.
    */
    public function numRows(&$result)
    {
        if (!($result instanceof PDOStatement))
            return 0;

        return $result->rowCount();
    }

    /*
      Function: insert
      Takes an array to generate an INSERT query, then executes it.

      Parameters:
      $table - Name of the table to insert into.
      $data - An array with keys being column names.

      Returns:
      ID generated by the AUTO_INCREMENT column (0 if none, or if the insert failed).

      Example Usage:
      > $insert = Array();
      > $insert['username'] = 'Andy';
      > $insert['email'] = 'andy@ezrpgproject.com';
      > $insert['registered'] = time();
      > $new_player = $db->insert('<ezrpg>players', $insert);

      See Also:
      - <execute>
    */
    public function insert($table, $data)
    {
        if ($this->isConnected === false)
            $this->connect();

        $table = str_replace('<ezrpg>', DB_PREFIX, $table);

        $cols = array();
        $placeholders = array();
        foreach ($data as $col => $val)
        {
            $cols[] = $this->quoteIdentifier($col);
            $placeholders[] = '?';
        }

        $query = 'INSERT INTO ' . $this->quoteIdentifier($table)
               . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $placeholders) . ')';

        if ($this->execute($query, array_values($data)) === false)
            return 0;

        return (int) $this->db->lastInsertId();
    }

    /*
      Function: affected
      Returns the number of affected rows from the last query executed.

      Returns:
      An integer representing the number of affected rows, or -1 if the query failed.
    */
    public function affected()
    {
        if ($this->last_stmt === null)
            return -1;

        return $this->last_stmt->rowCount();
    }

    /*
      Function: connect
      Connects to the database server and selects the database.

      Returns:
      True if there were no errors.

      Throws a <DbException> if there was a connection problem.
    */
    protected function connect()
    {
        if ($this->isConnected === true)
            return true;

        if (!extension_loaded('pdo_mysql'))
            throw new DbException('pdo_mysql (PHP extension not loaded)', DRIVER_ERROR);

        $dsn = 'mysql:' . $this->hostDsn($this->host) . ';dbname=' . $this->dbname;
        if (!empty($this->charset))
            $dsn .= ';charset=' . $this->charset;

        $options = array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            //Real server-side prepared statements
            PDO::ATTR_EMULATE_PREPARES => false,
            //Return every value as a string, like mysql_fetch_object() did
            PDO::ATTR_STRINGIFY_FETCHES => true,
            //So numRows() works on SELECT results
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
        );

        try
        {
            $this->db = new PDO($dsn, $this->username, $this->password, $options);
        }
        catch (PDOException $e)
        {
            //Unknown database (1049) is reported separately from server/login problems
            if (strpos($e->getMessage(), '1049') !== false)
                throw new DbException($this->dbname, DATABASE_ERROR, $e);

            throw new DbException($e->getMessage(), SERVER_ERROR, $e);
        }

        $this->isConnected = true;
        return true;
    }

    /*
      Function: hostDsn
      Converts a mysql_connect() style host ("host", "host:port" or ":/path/to/socket")
      into the host part of a PDO DSN.
    */
    protected function hostDsn($host)
    {
        if (strlen($host) > 0 && $host[0] === ':')
            return 'unix_socket=' . substr($host, 1);

        //host:port, but not a bare IPv6 address
        if (substr_count($host, ':') === 1)
        {
            list($name, $port) = explode(':', $host);
            if (ctype_digit($port))
                return 'host=' . $name . ';port=' . $port;
            return 'unix_socket=' . $port;
        }

        return 'host=' . $host;
    }

    /*
      Function: quoteIdentifier
      Quotes a table or column name with backticks.
    */
    protected function quoteIdentifier($name)
    {
        return '`' . str_replace('`', '``', trim($name, '`')) . '`';
    }
}
?>
