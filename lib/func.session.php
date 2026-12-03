<?php
//This file cannot be viewed, it must be included
defined('IN_EZRPG') or exit;

/*
  Title: Session Functions
  Starting, logging in to and ending the PHP session.

  A logged-in session holds the player's ID and a hash tied to their current
  password hash (see <sessionHash>). Changing the password therefore logs out
  every other session of that player, while IP changes (mobile networks, VPNs)
  no longer do.
*/

/*
  Function: isHttps
  Checks if the current request came in over HTTPS.

  Returns:
  Boolean - true or false
*/
function isHttps()
{
    if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
        return true;

    return isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443;
}

/*
  Function: startSession
  Starts the session with safe cookie settings: not readable by JavaScript,
  not sent with cross-site POSTs, HTTPS-only when the game is served over
  HTTPS, and only session IDs the server created itself are accepted.
*/
function startSession()
{
    if (session_status() === PHP_SESSION_ACTIVE)
        return;

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'secure' => isHttps(),
        'httponly' => true,
        'samesite' => 'Lax',
    ));

    session_start();
}

/*
  Function: sessionHash
  The value stored in the session to prove a login. It changes whenever the
  player's password hash changes.

  Parameters:
  $player - A player object with id and password.

  Returns:
  A 64 character hex string.
*/
function sessionHash($player)
{
    return hash_hmac('sha256', $player->id . '|' . $player->password, SECRET_KEY);
}

/*
  Function: loginSession
  Logs a player in to the current session. The session gets a new ID, so an ID
  planted before login (session fixation) is useless.

  Parameters:
  $player - A player object with id and password (the current password hash).
*/
function loginSession($player)
{
    session_regenerate_id(true);
    $_SESSION['userid'] = $player->id;
    $_SESSION['hash'] = sessionHash($player);

    //New CSRF token for the logged-in session
    unset($_SESSION['csrf_token']);
}

/*
  Function: endSession
  Logs out: clears the session data, destroys the session and removes its cookie.
*/
function endSession()
{
    $_SESSION = array();

    if (session_status() === PHP_SESSION_ACTIVE)
    {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', array(
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => isset($params['samesite']) ? $params['samesite'] : 'Lax',
        ));
        session_destroy();
    }
}
?>
