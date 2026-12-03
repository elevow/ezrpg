{include file="header.tpl" TITLE="Inbox"}

<h1>Inbox</h1>

<p><a href="index.php?mod=MailBox&amp;act=compose">[Compose]</a> | <a href="index.php?mod=MailBox&amp;act=outbox">
[Outbox]</a> | <a href="index.php?mod=City">
[Exit]</a></p>

<table width="90%">
  <tr>
    <th style="text-align: left;">From</th>
    <th style="text-align: left;">Subject</th>
    <th style="text-align: left;">Date Received</th>
    <th style="text-align: left;">Action</th>
  </tr>
{foreach from=$inboxs  item=box}
  <tr{if $box->isread == 0} style="font-weight: bold;"{/if}>
    <td>{$box->from|escape}</td>
     <td><a href="index.php?mod=MailBox&amp;act=read&amp;id={$box->id|escape:'url'}">{$box->subject|escape}</a>{if $box->isread == 0} (new){/if}</td>
     <td>{$box->date|escape}</td>
    <td>
      <form method="post" action="index.php?mod=MailBox&amp;act=delete" style="margin: 0;">
        <input type="hidden" name="id" value="{$box->id|escape}" />
        <input type="hidden" name="csrf_token" value="{$CSRF_TOKEN|escape}" />
        <input type="image" height="16" width="16" src="static/images/delete.jpg" alt="Delete" title="Delete" />
      </form>
    </td>
  </tr>
{/foreach}
</table>

{if $inboxs}
<form method="post" action="index.php?mod=MailBox&amp;act=deleteall" onsubmit="return confirm('Delete every message in your inbox?');">
  <input type="hidden" name="csrf_token" value="{$CSRF_TOKEN|escape}" />
  <input type="submit" value="Delete All" class="button" />
</form>
{/if}

{include file="footer.tpl"}
