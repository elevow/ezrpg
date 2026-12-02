<?php
 defined('IN_EZRPG') or exit; 
  

 class Module_TopPlayers extends Base_Module { 
     public function start() { 
  
         //Require login 
         requireLogin(); 
   
         switch (isset($_GET['order']) ? $_GET['order'] : 'level') { 
             case 'money': 
                 $order = 'money'; 
             	break;
             case 'level': 
 		// falls through 
  
 	    default: 
                 $order = 'level'; 
         } 
           
         $query = $this->db->execute('SELECT `username`, `level`, `money` FROM `<ezrpg>players` ORDER BY ' . $order . ' DESC LIMIT 10'); 
         $members = $this->db->fetchAll($query); 
   
         $this->tpl->assign('members', $members); 
         $this->tpl->display('topplayers.tpl'); 
     } 
 } 
