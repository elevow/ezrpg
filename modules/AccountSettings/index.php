<?php
//This file cannot be viewed, it must be included
defined('IN_EZRPG') or exit;

/*
  Class: Module_AccountSettings
  Lets the user change their password.
*/
class Module_AccountSettings extends Base_Module
{
    /*
      Function: start
      Begins the account settings page/
    */
    public function start()
    {
        //Require login
        requireLogin();
        
        if (isset($_POST['change_password']))
        {
            $this->changePassword();
        }
        elseif ( isset($_POST['change_language']) )
        {
            $this->changeLanguage();
        }
        else
        {
            $query = $this->db->execute('SELECT * FROM `<ezrpg>settings` WHERE `optionscode` =?', array( "language" ));
            $language = $this->db->fetchAll($query);
            $this->tpl->assign('language', $language);
            $this->tpl->display('account_settings.tpl');
        }
    }

    private function changePassword()
    {
        $msg = '';
        if (empty($_POST['current_password']) || empty($_POST['new_password']) || empty($_POST['new_password2']))
        {
            $msg = $_SESSION['You_forgot_to_fill_in_something'];
        }
        else
        {
            if (!checkPassword($_POST['current_password'], $this->player->password, $this->player->secret_key))
            {
                $msg = $_SESSION['The_password_you_entered_does_not_match_this_account_s_password'];
            }
            else if (!isPassword($_POST['new_password']))
            {
                $msg = $_SESSION['Your_password_must_be_longer_than_3_characters'];
            }
            else if ($_POST['new_password'] != $_POST['new_password2'])
            {
                $msg = $_SESSION['You_didn_t_confirm_your_new_password_correctly'];
            }
            else
            {
                $new_hash = savePassword($this->db, $this->player->id, $_POST['new_password2']);
                if ($new_hash !== false)
                {
                    //Keep this session logged in; every other session of this player is now logged out
                    $this->player->password = $new_hash;
                    loginSession($this->player);
                    $msg = $_SESSION['You_have_changed_your_password'];
                }
                else
                    $msg = 'Your password could not be changed. Please contact the game administrator.';
            }
        }
        
        header('Location: index.php?mod=AccountSettings&msg=' . urlencode($msg));
    }
    
    private function changeLanguage()
    {
    //Only accept languages that have a file in lang/System
    if (!isset($_POST['selection']) || !in_array($_POST['selection'], array('english', 'deutsch', 'russian'), true))
    {
        header('Location: index.php?mod=AccountSettings');
        exit;
    }
    $this->db->execute('UPDATE `<ezrpg>players` SET `lang`=? WHERE `id`=?', array( $_POST['selection'], $this->player->id ));
    $msg = $_SESSION['You_have_changed_your_language'];
    header('Location: index.php?mod=AccountSettings&msg=' . urlencode($msg));
    }

}

?>