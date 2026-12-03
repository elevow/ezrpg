<?php
defined('IN_EZRPG') or exit;

//Add a player object hook - check the user session, priority 0
$hooks->add_hook('player', 'check_session', 0);

//Player hook to check the session and get player data
function hook_check_session($db, $tpl, $player, $args = 0)
{
    if (isset($_SESSION['userid']) && isset($_SESSION['hash']) && is_string($_SESSION['hash']))
    {
        //Select player details, then check the session still matches their password (see lib/func.session.php)
        $row = $db->fetchRow('SELECT * FROM `<ezrpg>players` WHERE `id`=?', array((int) $_SESSION['userid']));
        
        if ($row && hash_equals(sessionHash($row), $_SESSION['hash']))
        {
            $player = $row;
            $tpl->assign('player', $player);
            
            //Set logged-in flag
            define('LOGGED_IN', true);
            $tpl->assign('LOGGED_IN', 'TRUE');
        }
        else
        {
            if (isset($_SESSION['hash']))
                unset($_SESSION['hash']);
            if (isset($_SESSION['userid']))
                unset($_SESSION['userid']);
            
            define('LOGGED_IN', false);
        }
    }
    else
    {
        define('LOGGED_IN', false);
    }
    
    return $player;
}
?>
