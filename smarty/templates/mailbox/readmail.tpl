{include file="header.tpl" TITLE="Reading Mail"}

<h1>{$mailbox2->subject|escape}</h1>

<p><a href="index.php?mod=MailBox">[Inbox]</a> | <a href="index.php?mod=MailBox&amp;act=outbox">[Outbox]</a></p>

<p>
<strong>From:</strong> {$mailbox2->from|escape}<br />
<strong>To:</strong> {$mailbox2->to|escape}<br />
<strong>Received:</strong> {$mailbox2->date|escape}
</p>

<div>{$mailbox2->message|escape|nl2br}</div>

<p><a href="index.php?mod=MailBox&amp;act=compose&amp;to={$mailbox2->from|escape:'url'}">Reply</a></p>
{if $mailbox2->to == $player->username}
<form method="post" action="index.php?mod=MailBox&amp;act=delete">
  <input type="hidden" name="id" value="{$mailbox2->id|escape}" />
  <input type="hidden" name="csrf_token" value="{$CSRF_TOKEN|escape}" />
  <input type="submit" value="Delete" class="button" />
</form>
{/if}

{include file="footer.tpl"}
