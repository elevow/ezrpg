<?php
defined('IN_EZRPG') or exit;
$hooks->add_hook('header', 'lang', 1);
$hooks->add_hook('admin_header', 'lang', 1);

function hook_lang($db, $tpl, $player, $args = 0)
{

//settings
$dir =CUR_DIR."/lang";

//Languages that have a file in lang/System, with their flag icons. The chosen
//language is used in a file path, so only these values are ever accepted.
$languages = array(
    'english' => 'images/flags/en.png',
    'deutsch' => 'images/flags/de.png',
    'russian' => 'images/flags/ru.png',
);

//lang: the logged-in player's setting, otherwise the browser's language
$lang = '';
if (is_object($player))
{
    $query = $db->fetchRow('SELECT `lang` FROM `<ezrpg>players` WHERE `id`=? ', array( intval($player->id) ));
    if ($query && $query->lang)
        $lang = $query->lang;
}

if ($lang == '')
{
    $page = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2) : '';
    switch ($page){
        case "de":
            $lang="deutsch";
            break;
        case "ru":
            $lang="russian";
            break;
        default:
            $lang="english";
            break;
    }
}

if (!isset($languages[$lang]))
    $lang = 'english';

$tpl->assign('FLAGS', $languages[$lang]);

//module
$module =$args;

//data output
$SYSTEM=$dir."/System/".$lang.".php";
include($SYSTEM);

//debug output
if ( DEBUG_MODE == 1 )
{
echo "lang"." ---> "."$lang"."</br>";
echo "System"." ---> ".$SYSTEM."</br>";
}
    return $args;
}

?>
