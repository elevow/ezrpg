<?php
//This file cannot be viewed, it must be included
defined('IN_EZRPG') or exit;

/*
  Title: CSRF Functions
  Per-session tokens that protect state-changing forms from cross-site request forgery.

  Every form that changes data should be sent by POST and include the token:
  > <input type="hidden" name="csrf_token" value="{$CSRF_TOKEN}" />

  and the handler should check it before doing anything:
  > if (!checkCsrf()) { ...reject... }
*/

/*
  Function: csrfToken
  Returns the CSRF token for the current session, creating it on first use.

  Returns:
  A 64 character hex string.
*/
function csrfToken()
{
    if (empty($_SESSION['csrf_token']))
    {
        if (function_exists('random_bytes'))
            $bytes = random_bytes(32);
        else
            $bytes = openssl_random_pseudo_bytes(32);

        $_SESSION['csrf_token'] = bin2hex($bytes);
    }

    return $_SESSION['csrf_token'];
}

/*
  Function: checkCsrf
  Checks that a request is a POST carrying this session's CSRF token.

  Parameters:
  $token - The submitted token. Defaults to $_POST['csrf_token'].

  Returns:
  True if the request is a POST and the token matches, otherwise false.
*/
function checkCsrf($token = null)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST')
        return false;

    if ($token === null)
        $token = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';

    if (!is_string($token) || empty($_SESSION['csrf_token']))
        return false;

    return hash_equals($_SESSION['csrf_token'], $token);
}
?>
