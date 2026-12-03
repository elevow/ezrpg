<?php
//This file cannot be viewed, it must be included
defined('IN_EZRPG') or exit;

/*
  Class: Module_Login
  This module handles user authentication.
*/
class Module_Login extends Base_Module
{
    /*
      Function: start
      Checks player details to login the player.
	
      If successful, a new session is generated and the user is redirected to the game.
	
      On failure, session data is cleared and the user is redirected back to the login page.
    */
    public function start()
    {
        $error = 0; //Error count
        $errors = Array();

        //Read the form fields once; they are missing when the page is opened directly
        $username = (isset($_POST['username']) && is_string($_POST['username'])) ? $_POST['username'] : '';
        $password = (isset($_POST['password']) && is_string($_POST['password'])) ? $_POST['password'] : '';

        if ($username == '')
        {
            $errors[] = 'Please enter your username!';
            $error = 1;
        }
        
        if ($password == '')
        {
            $errors[] = 'Please enter your password!';
            $error = 1;
        }
        
        $query = $this->db->execute('SELECT `id`, `username`, `password`, `secret_key` FROM `<ezrpg>players` WHERE `username`=?', array($username));
        if ($this->db->numRows($query) == 0)
        {
            //Spend as long as a real password check, so response times don't reveal which usernames exist
            hashPassword($password);
            $errors[] = 'Please check your username/password!';
            $error = 1;
        }
        else
        {
            $player = $this->db->fetch($query);
            if (!checkPassword($password, $player->password, $player->secret_key))
            {
                $errors[] = 'Please check your username/password!';
                $error = 1;
            }
            else if (passwordNeedsUpgrade($player->password))
            {
                //Old SHA-1 hash (or an outdated algorithm): store a new hash now that we know the password
                savePassword($this->db, $player->id, $password);
            }
        }
        
        if ($error == 0)
        {
            global $hooks;
            
            //Run login hook
            $player = $hooks->run_hooks('login', $player);
            
            $query = $this->db->execute('UPDATE `<ezrpg>players` SET `last_login`=? WHERE `id`=?', array(time(), $player->id));
            $hash = sha1($player->id . $_SERVER['REMOTE_ADDR'] . SECRET_KEY);
            $_SESSION['userid'] = $player->id;
            $_SESSION['hash'] = $hash;

            $hooks->run_hooks('login_after', $player);
            
            header('Location: index.php');
            exit;
        }
        else
        {
            if (isset($_SESSION['hash']))
                unset($_SESSION['hash']);
            
            if (isset($_SESSION['userid']))
                unset($_SESSION['userid']);
            
            $msg = 'Sorry, you could not login:<br />';
            $msg .= '<ul>';
            foreach($errors as $errmsg)
            {
                $msg .= '<li>' . $errmsg . '</li>';
            }
            $msg .= '</ul>';
            
            header('Location: index.php?msg=' . urlencode($msg));
            exit;
        }
    }
}
?>
