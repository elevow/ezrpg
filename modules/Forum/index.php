<?php
defined('IN_EZRPG') or exit;




/*
  Only allow links and images to relative URLs or http(s)/mailto/ftp. Anything
  else (javascript:, data:, vbscript:, ...) could run script when clicked.
  Browsers ignore whitespace and control characters inside a URL scheme, so
  remove those before checking, and compare case-insensitively.
*/
function forum_bbcode_safe_url ($url) {
    $check = preg_replace('/[\x00-\x20]+/', '', html_entity_decode($url, ENT_QUOTES, 'UTF-8'));
    if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $check, $m)) {
        return in_array(strtolower($m[1]), array('http', 'https', 'mailto', 'ftp'));
    }
    return true; //No scheme: a relative URL
}

//  Funktion zum Einbinden von URLs
function do_bbcode_url ($action, $attributes, $content, $params, $node_object) {
    $content = (string) $content; // null while the parser validates the tag
    if (!isset ($attributes['default'])) {
        $url = $content;
        $text = htmlspecialchars ($content);
    } else {
        $url = $attributes['default'];
        $text = $content;
    }
    if ($action == 'validate') {
        return forum_bbcode_safe_url($url);
    }
    //[url]...[/url] is validated before its content is known, so check again here
    if (!forum_bbcode_safe_url($url)) {
        return $text;
    }
    return '<a href="'.htmlspecialchars ($url).'">'.$text.'</a>';
}



// Funktion zum Einbinden von Bildern
function do_bbcode_img ($action, $attributes, $content, $params, $node_object) {
    $content = (string) $content; // null while the parser validates the tag
    if ($action == 'validate') {
        return forum_bbcode_safe_url($content);
    }
    if (!forum_bbcode_safe_url($content)) {
        return htmlspecialchars($content);
    }
    return '<img src="'.htmlspecialchars($content).'" alt="">';
}






class Module_Forum extends Base_Module
{
    public function start()
    {
        requireLogin();
		
        
        if($this->player->ban_forum == 1)
			{
				$msg = 'Du wurdest aus den Forum verbant!';
				header('Location: index.php?msg=' . urlencode($msg));
				exit;
			} 
        
        
		if (isset($_GET['act']))
        {
            switch($_GET['act'])
            {
            case 'cat':
                $this->cat();
                break;
			case 'topic':
                $this->topic();
                break;
			case 'createTopic':
                $this->createTopic();
                break;
			case 'addTopic':
                $this->addTopic();
                break;
			case 'read':
                $this->read();
                break;
			case 'addReply':
                $this->addReply();
                break;
            case 'deltopic':
                $this->deltopic();
                break;    
            case 'topicon':
                $this->topicon();
                break;    
            case 'topicoff':
                $this->topicoff();
                break;    
                
                
            default:
                $this->home();
                break;
            }
        }
        else
        {
            $this->home();
        }
    }
	
	private function home()
    {
        $query = $this->db->execute('SELECT * FROM `<ezrpg>forum_cat` ORDER BY `title` ASC');
        
        $count = Array();
        $data = Array();
        $owner = Array();
        $topid = Array();
        $title = Array();
        $forumCats = Array();
        
        while ($b = $this->db->fetch($query))
        {
        $forumCats[] = $b;

        //anzahl der topic
        $counter1 = $this->db->fetchRow('SELECT COUNT(`id`) AS `count` FROM `<ezrpg>forum_top`WHERE `id_cat`=?', array($b->id));
        $counter = $counter1->count;
        $count[$b->id] = $counter;
        
        //Letzter eintrag 
        $daten1 = $this->db->fetchRow('SELECT * FROM `<ezrpg>forum_mes` WHERE `id_cat`=? ORDER BY `date` DESC', array($b->id));
        $daten2 = $this->db->fetchRow('SELECT * FROM `<ezrpg>forum_top` WHERE `id_cat`=? ORDER BY `date` DESC', array($b->id));
        
        //The newer of the last reply and the last new topic; nothing for an empty category
        if ($daten1 && (!$daten2 || $daten1->date >= $daten2->date))
        {
            $replyTop = $this->db->fetchRow('SELECT `id`, `title` FROM `<ezrpg>forum_top` WHERE `id`=?', array($daten1->id_top));
            $data[$b->id] = $daten1->date;
            $owner[$b->id] = $daten1->poster;
            $topid[$b->id] = $replyTop ? $replyTop->id : 0;
            $title[$b->id] = $replyTop ? $replyTop->title : '';
        }
        else if ($daten2)
        {
            $data[$b->id] = $daten2->date;
            $owner[$b->id] = $daten2->starter;
            $topid[$b->id] = $daten2->id;
            $title[$b->id] = $daten2->title;
        }
        
        
        }
        
        $this->tpl->assign('topid', $topid);
        $this->tpl->assign('owner', $owner);
        $this->tpl->assign('count', $count);
        $this->tpl->assign('data', $data);
        $this->tpl->assign('title', $title);
		$this->tpl->assign('forumCats', $forumCats);
		$this->tpl->display('forum/forum_cat.tpl');
    }
	
	private function cat()
    {
		if(isset($_GET['act']) && $_GET['act'] == "cat")
		{
			$query = $this->db->execute('SELECT * FROM `<ezrpg>forum_top` WHERE `id_cat`=? ORDER BY `id` DESC', array($_GET['id']));
			$forumTops = $this->db->fetchAll($query);
			
			$this->tpl->assign('forumTops', $forumTops);
			$this->tpl->display('forum/forum_top.tpl');
		}
    }
	
	private function createTopic()
    {
		if(isset($_GET['act']) && $_GET['act'] == "createTopic")
		{
			$query = $this->db->execute('SELECT * FROM `<ezrpg>forum_cat` ORDER BY `title` ASC');
			$forumCat = $this->db->fetchAll($query);
			
			$this->tpl->assign('forumCat', $forumCat);
			$this->tpl->display('forum/forum_createTopic.tpl');
		}
	}
	
	private function addTopic()
    {
		if(isset($_POST['addTopic']))
		{
			if(! isset($_POST['title']) OR EMPTY ($_POST['title']))
			{
				$msg = 'Fillout a title!';
				header('Location: index.php?mod=Forum&act=createTopic&msg=' . urlencode($msg));
				exit;
			} 
			else if(! isset($_POST['message']) OR EMPTY ($_POST['message']))
			{
				$msg = 'Fillout a message!';
				header('Location: index.php?mod=Forum&act=createTopic&msg=' . urlencode($msg));
				exit;
			}
			else if($_POST['catID'] == "")
			{
				$msg = 'Select a category!';
				header('Location: index.php?mod=Forum&act=createTopic&msg=' . urlencode($msg));
				exit;
			}
			else
			{
				
				$message = nl2br(htmlentities($_POST['message'],ENT_COMPAT,'UTF-8'));
				
//Smiley 				

//$message = str_replace(":-)","<img src=\"/images/smiley/smile.png\">",$message);				
$message = str_replace(":-)","<img src=images/smiley/smile.png>",$message);
//$message = str_replace(":-(","<img src=\"/images/smiley/sad.png\">",$message);
$message = str_replace(":-(","<img src=images/smiley/sad.png>",$message);
				
				
//Smiley  ende				


//BBCodes test

require_once 'stringparser_bbcode.class.php';

$bbcode = new StringParser_BBCode ();



$bbcode->addCode ('b', 'simple_replace', null, array ('start_tag' => '<b>', 'end_tag' => '</b>'),
                  'inline', array ('block', 'inline'), array ());// Fett

$bbcode->addCode ('i', 'simple_replace', null, array ('start_tag' => '<i>', 'end_tag' => '</i>'),
                  'inline', array ('block', 'inline'), array ());// Kursiv

$bbcode->addCode ('u', 'simple_replace', null, array ('start_tag' => '<u>', 'end_tag' => '</u>'),
                  'inline', array ('block', 'inline'), array ());// Unterstrichen

$bbcode->addCode ('list', 'simple_replace', null, array ('start_tag' => '<ul>', 'end_tag' => '</ul>'),
                  'list', array ('block', 'listitem'), array ());// Liste

$bbcode->addCode ('*', 'simple_replace', null, array ('start_tag' => '<li>', 'end_tag' => '</li>'),
                  'listitem', array ('list'), array ());// Punkt in der Liste

$bbcode->addCode ('url', 'usecontent?', 'do_bbcode_url', array ('usecontent_param' => 'default'),
                  'link', array ('listitem', 'block', 'inline'), array ('link'));

$bbcode->addCode ('link', 'callback_replace_single', 'do_bbcode_url', array (),
                  'link', array ('listitem', 'block', 'inline'), array ('link'));


$bbcode->addCode ('img', 'usecontent', 'do_bbcode_img', array (),
                  'image', array ('listitem', 'block', 'inline', 'link'), array ());
$bbcode->addCode ('bild', 'usecontent', 'do_bbcode_img', array (),
                  'image', array ('listitem', 'block', 'inline', 'link'), array ());

$bbcode->setOccurrenceType ('img', 'image');
$bbcode->setOccurrenceType ('bild', 'image');
$bbcode->setMaxOccurrences ('image', 2);
$bbcode->setCodeFlag ('*', 'closetag', BBCODE_CLOSETAG_OPTIONAL);
$bbcode->setCodeFlag ('*', 'paragraphs', true);
$bbcode->setCodeFlag ('list', 'paragraph_type', BBCODE_PARAGRAPH_BLOCK_ELEMENT);
$bbcode->setCodeFlag ('list', 'opentag.before.newline', BBCODE_NEWLINE_DROP);
$bbcode->setCodeFlag ('list', 'closetag.before.newline', BBCODE_NEWLINE_DROP);
$bbcode->setRootParagraphHandling (true);




$message = $bbcode->parse ($message);

//BBCodes ende test


				

				
				$insert = array();
				$insert['id_cat'] = $_POST['catID'];
				$insert['title'] = $_POST['title'];
				$insert['starter'] = $this->player->username;
				$insert['message'] = $message;
				$insert['date'] = time();
				$this->db->insert('<ezrpg>forum_top', $insert);
				
				$msg = 'You have succesvol created a new topic!';
				header('Location: index.php?mod=Forum&act=cat&id='.$_POST['catID'].'&msg=' . urlencode($msg));
				exit;
			}
		}
	}
	
	private function read()
    {
		if(isset($_GET['act']) && $_GET['act'] == "read")
		{
			$query = $this->db->execute('SELECT * FROM `<ezrpg>forum_top` WHERE `id`=? ORDER BY `id` DESC', array($_GET['id']));
			$firstMessage = $this->db->fetchAll($query);
			
		    
			$this->tpl->assign('firstMessage', $firstMessage);
			
			if (isset($_GET['page']))
				$page = (intval($_GET['page']) > 0) ? intval($_GET['page']) : 0;
			else
				$page = 0;
			
				$query = $this->db->execute('SELECT * FROM `<ezrpg>forum_mes` WHERE `id_top`=? ORDER BY `id` ASC LIMIT ?,50' , array($_GET['id'], $page * 50));
				$messages = $this->db->fetchAll($query);
				
				$prevpage = (($page - 1) >= 0) ? ($page - 1) : 0;
        
			$this->tpl->assign('nextpage', ++$page);
			$this->tpl->assign('prevpage', $prevpage);
			$this->tpl->assign('messages', $messages);
			
			$this->tpl->display('forum/forum_messages.tpl');
		}
	}
	
	private function addReply()
    {
		if(isset($_POST['addReply']))
		{
			$top = $this->db->fetchRow('SELECT `id`, `id_cat`, `topic` FROM `<ezrpg>forum_top` WHERE `id`=?', array(isset($_GET['id']) ? (int) $_GET['id'] : 0));
			if (!$top)
			{
				header('Location: index.php?mod=Forum&msg=' . urlencode('That topic does not exist.'));
				exit;
			}
			//Locked topics hide the reply form; refuse replies sent anyway
			if ($top->topic != 'ON')
			{
				header('Location: index.php?mod=Forum&act=read&id=' . (int) $top->id . '&msg=' . urlencode('This topic is closed for replies.'));
				exit;
			}

			if(! isset($_POST['reply']) OR EMPTY ($_POST['reply']))
			{
				$msg = 'You need to fillout a reply!';
				header('Location: index.php?mod=Forum&act=read&id=' . (INT) $_GET['id'] . '&msg=' . urlencode($msg));
				exit;
			}
			else
			{
				
				$message = nl2br(htmlentities($_POST['reply'],ENT_COMPAT,'UTF-8'));
				
				
// Smiley 				
				
//$message = str_replace(":-)","<img src=\"/images/smiley/smile.png\">",$message);				
$message = str_replace(":-)","<img src=images/smiley/smile.png>",$message);
//$message = str_replace(":-(","<img src=\"/images/smiley/sad.png\">",$message);
$message = str_replace(":-(","<img src=images/smiley/sad.png>",$message);
				
							
//Smiley  ende	


//BBCodes test

require_once 'stringparser_bbcode.class.php';

$bbcode = new StringParser_BBCode ();



$bbcode->addCode ('b', 'simple_replace', null, array ('start_tag' => '<b>', 'end_tag' => '</b>'),
                  'inline', array ('block', 'inline'), array ());// Fett

$bbcode->addCode ('i', 'simple_replace', null, array ('start_tag' => '<i>', 'end_tag' => '</i>'),
                  'inline', array ('block', 'inline'), array ());// Kursiv

$bbcode->addCode ('u', 'simple_replace', null, array ('start_tag' => '<u>', 'end_tag' => '</u>'),
                  'inline', array ('block', 'inline'), array ());// Unterstrichen

$bbcode->addCode ('list', 'simple_replace', null, array ('start_tag' => '<ul>', 'end_tag' => '</ul>'),
                  'list', array ('block', 'listitem'), array ());// Liste

$bbcode->addCode ('*', 'simple_replace', null, array ('start_tag' => '<li>', 'end_tag' => '</li>'),
                  'listitem', array ('list'), array ());// Punkt in der Liste

$bbcode->addCode ('url', 'usecontent?', 'do_bbcode_url', array ('usecontent_param' => 'default'),
                  'link', array ('listitem', 'block', 'inline'), array ('link'));

$bbcode->addCode ('link', 'callback_replace_single', 'do_bbcode_url', array (),
                  'link', array ('listitem', 'block', 'inline'), array ('link'));


$bbcode->addCode ('img', 'usecontent', 'do_bbcode_img', array (),
                  'image', array ('listitem', 'block', 'inline', 'link'), array ());
$bbcode->addCode ('bild', 'usecontent', 'do_bbcode_img', array (),
                  'image', array ('listitem', 'block', 'inline', 'link'), array ());

$bbcode->setOccurrenceType ('img', 'image');
$bbcode->setOccurrenceType ('bild', 'image');
$bbcode->setMaxOccurrences ('image', 2);
$bbcode->setCodeFlag ('*', 'closetag', BBCODE_CLOSETAG_OPTIONAL);
$bbcode->setCodeFlag ('*', 'paragraphs', true);
$bbcode->setCodeFlag ('list', 'paragraph_type', BBCODE_PARAGRAPH_BLOCK_ELEMENT);
$bbcode->setCodeFlag ('list', 'opentag.before.newline', BBCODE_NEWLINE_DROP);
$bbcode->setCodeFlag ('list', 'closetag.before.newline', BBCODE_NEWLINE_DROP);
$bbcode->setRootParagraphHandling (true);




$message = $bbcode->parse ($message);

//BBCodes ende test


				
        


				$insert = array();
				$insert['id_cat'] = $top->id_cat;
				$insert['id_top'] = $top->id;
				$insert['poster'] = $this->player->username;
				$insert['message'] = $message;
				$insert['date'] = time();
				$this->db->insert('<ezrpg>forum_mes', $insert);
				
				$msg = 'The reply is succesfull added!';
				header('Location: index.php?mod=Forum&act=read&id=' . (INT) $_GET['id'] . '&msg=' . urlencode($msg));
				exit;
			}
		}
	}
	
	/*
	  Loads the topic named by $_GET['id'] for a moderation action (delete, mode
	  switch). Only the player who started the topic, or staff (rank 5 and up, as
	  for the admin panel), may change it. Anyone else is redirected with an error.
	*/
	private function topicForChange()
	{
		$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
		$top = $this->db->fetchRow('SELECT `id`, `id_cat`, `starter` FROM `<ezrpg>forum_top` WHERE `id`=?', array($id));

		if (!$top)
		{
			header('Location: index.php?mod=Forum&msg=' . urlencode('That topic does not exist.'));
			exit;
		}

		if ($top->starter !== $this->player->username && (int) $this->player->rank < 5)
		{
			header('Location: index.php?mod=Forum&act=cat&id=' . (int) $top->id_cat . '&msg=' . urlencode('You can only change topics you started.'));
			exit;
		}

		return $top;
	}

	private function deltopic()
	{
		//Must be a POST with the CSRF token, not a plain link
		requireCsrf('index.php?mod=Forum');
		$top = $this->topicForChange();

		$this->db->execute('DELETE FROM `<ezrpg>forum_mes` WHERE `id_top`=?', array($top->id));
		$this->db->execute('DELETE FROM `<ezrpg>forum_top` WHERE `id`=?', array($top->id));

		$msg = 'You have deleted the topic and its messages.';
		header('Location: index.php?mod=Forum&act=cat&id=' . (int) $top->id_cat . '&msg=' . urlencode($msg));
		exit;
	}

	private function topicon()
	{
		$this->setTopicMode('ON');
	}

	private function topicoff()
	{
		$this->setTopicMode('OFF');
	}

	//ON: players can reply. OFF: read only.
	private function setTopicMode($mode)
	{
		//Must be a POST with the CSRF token, not a plain link
		requireCsrf('index.php?mod=Forum');
		$top = $this->topicForChange();

		$this->db->execute('UPDATE `<ezrpg>forum_top` SET `topic`=? WHERE `id`=?', array($mode, $top->id));

		header('Location: index.php?mod=Forum&act=cat&id=' . (int) $top->id_cat);
		exit;
	}

}

?>