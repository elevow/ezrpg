<?php
//This file cannot be viewed, it must be included
defined('IN_EZRPG') or exit;

/*
  Title: Password Functions
  Hashing and checking player passwords.

  New passwords are stored with password_hash(). Accounts created before that
  still have the old salted SHA-1 hash (40 hex characters). Those are checked
  the old way and replaced with a password_hash() hash the next time the player
  logs in, see <passwordNeedsUpgrade> and <savePassword>.
*/

/*
  Function: hashPassword
  Hashes a password for storage.

  Parameters:
  $password - The plain text password.

  Returns:
  The hash, to be stored in the players.password column.
*/
function hashPassword($password)
{
    return password_hash($password, PASSWORD_DEFAULT);
}

/*
  Function: isLegacyPasswordHash
  Checks if a stored hash is the old salted SHA-1 format.

  Parameters:
  $hash - The stored hash.

  Returns:
  Boolean - true or false
*/
function isLegacyPasswordHash($hash)
{
    return is_string($hash) && strlen($hash) == 40 && ctype_xdigit($hash);
}

/*
  Function: checkPassword
  Checks a password against a stored hash.

  Parameters:
  $password - The plain text password.
  $hash - The stored hash (players.password).
  $secret_key - The player's secret_key, only used by old SHA-1 hashes.

  Returns:
  Boolean - true if the password is correct.
*/
function checkPassword($password, $hash, $secret_key = '')
{
    if (!is_string($password) || !is_string($hash) || $hash === '')
        return false;

    //Old format, kept only so existing accounts can log in and be upgraded
    if (isLegacyPasswordHash($hash))
        return hash_equals(strtolower($hash), sha1($secret_key . $password . SECRET_KEY));

    return password_verify($password, $hash);
}

/*
  Function: passwordNeedsUpgrade
  Checks if a stored hash should be replaced with a new one: either it is an old
  SHA-1 hash, or PHP's default algorithm or cost has changed since it was made.

  Parameters:
  $hash - The stored hash.

  Returns:
  Boolean - true or false
*/
function passwordNeedsUpgrade($hash)
{
    return isLegacyPasswordHash($hash) || password_needs_rehash($hash, PASSWORD_DEFAULT);
}

/*
  Function: preparePasswordColumn
  Makes sure players.password can hold a password_hash() hash. Games installed
  before this change have a VARCHAR(40) column, which would cut new hashes short
  (MySQL in non-strict mode truncates without an error), locking players out.
  The column is widened to VARCHAR(255) the first time it is needed.

  Parameters:
  $db - The database object.

  Returns:
  Boolean - true if the column is wide enough to store new hashes.
*/
function preparePasswordColumn(&$db)
{
    static $ready = null;
    if ($ready !== null)
        return $ready;

    $ready = false;
    try
    {
        $column = $db->fetchRow("SHOW COLUMNS FROM `<ezrpg>players` LIKE 'password'");
        if (!$column)
            return false;

        if (preg_match('/char\((\d+)\)/i', $column->Type, $m) && (int) $m[1] >= 255)
            return $ready = true;

        if ($db->execute('ALTER TABLE `<ezrpg>players` MODIFY `password` VARCHAR(255) DEFAULT NULL') !== false)
            return $ready = true;
    }
    catch (DbException $e)
    {
        //Logged below
    }

    error_log('ezRPG: could not widen players.password to VARCHAR(255), so new password hashes cannot be saved. '
        . 'Run this as a database user with ALTER rights: ALTER TABLE `' . DB_PREFIX . 'players` MODIFY `password` VARCHAR(255) DEFAULT NULL;');
    return false;
}

/*
  Function: savePassword
  Hashes a password and stores it for a player.

  Parameters:
  $db - The database object.
  $player_id - The player's ID number.
  $password - The plain text password.

  Returns:
  The new hash if it was stored, otherwise false.
*/
function savePassword(&$db, $player_id, $password)
{
    if (!preparePasswordColumn($db))
        return false;

    $hash = hashPassword($password);
    if ($db->execute('UPDATE `<ezrpg>players` SET `password`=? WHERE `id`=?', array($hash, (int) $player_id)) === false)
        return false;

    return $hash;
}
?>
