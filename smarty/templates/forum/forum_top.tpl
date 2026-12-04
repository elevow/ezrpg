{include file="header.tpl" TITLE="Forum"}

<h1> Forum :: Topics</h1>

{if $forumTops == TRUE}
[<a href="index.php?mod=Forum&act=createTopic">New Topic</a>]<br />
<table width="100%">
  <tr>
    <th style="text-align: left;">Topic</th>
    <th style="text-align: left;">Starter</th>
	<th style="text-align: left;">Date</th>
	<th style="text-align: left;">Action</th>
  </tr>

{foreach from=$forumTops item=forumTops1}
<tr>
    <td>{$forumTops1->title|escape}</td>
    <td>{$forumTops1->starter|escape}</td>
	<td>{$forumTops1->date|date_format:'%B %e, %Y %l:%M %p'}</td>
    <td>
    <a href="index.php?mod=Forum&act=read&id={$forumTops1->id}" title="Read" \>Read</a> 
    
    {if $player->username == $forumTops1->starter || $player->rank >= 5}
    </br>
    <form method="post" action="index.php?mod=Forum&amp;act=deltopic&amp;id={$forumTops1->id}" class="link-form"><input type="hidden" name="csrf_token" value="{$CSRF_TOKEN|escape}" /><input type="submit" value="Del" title="Del" /></form>
    </br>
    {if $forumTops1->topic == 'ON'}
    <form method="post" action="index.php?mod=Forum&amp;act=topicoff&amp;id={$forumTops1->id}" class="link-form"><input type="hidden" name="csrf_token" value="{$CSRF_TOKEN|escape}" /><input type="submit" value="Topic Schreibmodus" /></form>
    {else}
    <form method="post" action="index.php?mod=Forum&amp;act=topicon&amp;id={$forumTops1->id}" class="link-form"><input type="hidden" name="csrf_token" value="{$CSRF_TOKEN|escape}" /><input type="submit" value="Topic Lesemodus" /></form>
    {/if}
    
    {/if}
    </td>
  </tr>
{/foreach}
</table>

{else}
	There are no topics.<br />
	<a href="index.php?mod=Forum">Go back</a> or <a href="index.php?mod=Forum&act=createTopic">add a new topic</a>
{/if}

{include file="footer.tpl"}