{* Every {ts} carries domain='maildashboard': on CiviCRM 6.21.0-6.21.2 {crmScope} did not reach {ts} (fixed in 6.21.3, PR #38573). *}
{assign var=r value=$dashboard.reminders}
{assign var=ml value=$dashboard.mailings}
<div class="crm-content-block maildashboard">

  <style>
    .md-grid          { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 16px; }
    .md-card          { background: #fff; border: 1px solid #ccc; border-radius: 4px; padding: 10px 16px; box-sizing: border-box; }
    .md-card h3       { margin: 0 0 4px; font-size: 12px; text-transform: uppercase; color: #666; }
    .md-card .val     { font-size: 22px; font-weight: bold; }
    .md-ok            { color: #2e7d32; }
    .md-warn          { color: #b71c1c; }
    .md-table         { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    .md-table th, .md-table td { border: 1px solid #ddd; padding: 4px 8px; font-size: 13px; text-align: left; }
    .md-table th      { background: #f0f0f0; }
    .md-blocked       { background: #fdecea; }
    .md-inactive      { color: #999; font-style: italic; }
    .md-refresh       { font-size: 12px; color: #666; }
    .md-pausebar      { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
    .md-pause-btn     { padding: 6px 16px; font-size: 13px; }
    .md-pause-btn.on  { background: #b71c1c; color: #fff; border-color: #b71c1c; }
    .md-tabs          { display: flex; gap: 4px; border-bottom: 2px solid #ccc; margin-bottom: 16px; }
    .md-tabs a        { padding: 6px 16px; border: 1px solid #ccc; border-bottom: none; border-radius: 4px 4px 0 0; background: #f0f0f0; text-decoration: none; color: #333; }
    .md-tabs a.active { background: #fff; font-weight: bold; margin-bottom: -2px; border-bottom: 2px solid #fff; }
    .md-tab           { display: none; }
    .md-tab.active    { display: block; }
    .md-bar           { background: #eee; border-radius: 3px; height: 8px; width: 120px; display: inline-block; vertical-align: middle; }
    .md-bar span      { background: #2e7d32; display: block; height: 8px; border-radius: 3px; }
  </style>

  <div class="md-pausebar">
    <button type="button" id="md-pause-toggle" class="crm-button md-pause-btn{if $dashboard.mail_pause_on} on{/if}">
      {if $dashboard.mail_pause_on}&#9654; {ts domain='maildashboard'}Resume all mail{/ts}{else}&#9208; {ts domain='maildashboard'}Pause all mail{/ts}{/if}
    </button>
    {if $dashboard.mail_pause_on}
      <span class="md-warn"><strong>{ts domain='maildashboard'}MAIL PAUSED{/ts}</strong> —
        {ts domain='maildashboard'}reminders{/ts}: {if $dashboard.mail_pause.reminders_paused}{ts domain='maildashboard'}paused{/ts}{else}{ts domain='maildashboard'}active{/ts}{/if} ·
        {ts domain='maildashboard'}mailings{/ts}: {if $mailPauseMailingIds}{ts domain='maildashboard'}paused{/ts} ({$mailPauseMailingIds|escape}){else}{ts domain='maildashboard'}none{/ts}{/if}.
        {ts domain='maildashboard'}Mail sent directly, such as confirmations, is not affected.{/ts}
      </span>
    {/if}
  </div>

  {foreach from=$dashboard.warnings item=w}
    <div class="messages status error-alert">⚠ {$w|escape}</div>
  {/foreach}

  <div class="md-tabs">
    <a href="#reminders" data-tab="reminders">{ts domain='maildashboard'}Reminders{/ts} ({$r.total_pending|escape})</a>
    <a href="#mailings" data-tab="mailings">{ts domain='maildashboard'}Mailings{/ts} ({$ml.count_active|escape}{if $ml.count_paused} + {$ml.count_paused|escape} {ts domain='maildashboard'}paused{/ts}{/if})</a>
  </div>

  <div class="md-tab" id="md-tab-reminders">

    <div class="md-grid">
      <div class="md-card">
        <h3>{ts domain='maildashboard'}Pause state{/ts}</h3>
        <div class="val {if $r.paused}md-warn{else}md-ok{/if}">{if $r.paused}{ts domain='maildashboard'}paused{/ts}{else}{ts domain='maildashboard'}active{/ts}{/if}</div>
        <div>{if $dashboard.has_batchreminders}{ts domain='maildashboard'}via batchreminders{/ts}{else}{ts domain='maildashboard'}via the Send Scheduled Reminders job{/ts}{/if}</div>
      </div>

      <div class="md-card">
        <h3>{ts domain='maildashboard'}Last sent{/ts}</h3>
        {if $r.last_sent}
          <div class="val">{ts domain='maildashboard' 1=$r.minutes_ago}%1 min ago{/ts}</div>
          <div>{$r.last_sent|escape}</div>
        {else}
          <div class="val">{ts domain='maildashboard'}never{/ts}</div>
        {/if}
      </div>

      <div class="md-card">
        <h3>{ts domain='maildashboard'}Total in queue{/ts}</h3>
        <div class="val {if $r.total_pending > 0}md-warn{else}md-ok{/if}">{$r.total_pending|escape}</div>
        <div>{ts domain='maildashboard' 1=$r.rows|@count}across %1 reminder(s){/ts}</div>
      </div>

      {if $r.batch_size}
      <div class="md-card">
        <h3>{ts domain='maildashboard'}Batch size{/ts}</h3>
        <div class="val">{$r.batch_size|escape}</div>
        <div>{ts domain='maildashboard'}per cron run (batchreminders){/ts}</div>
      </div>
      {/if}

      <div class="md-card" title="{ts domain='maildashboard'}Based on the actual sending rate of the last 6 hours; pauses are left out.{/ts}">
        <h3>{ts domain='maildashboard'}ETA{/ts}</h3>
        {if $r.eta.status eq 'estimate'}
          <div class="val">{$r.eta.time|substr:11:5|escape}</div>
          <div>{ts domain='maildashboard' 1=$r.eta.label 2=$r.rate_per_minute}in %1 · %2 per minute{/ts}</div>
        {elseif $r.eta.status eq 'paused'}
          <div class="val md-warn">{ts domain='maildashboard'}paused{/ts}</div>
          <div>{ts domain='maildashboard'}no estimate while paused{/ts}</div>
        {elseif $r.eta.status eq 'empty'}
          <div class="val md-ok">{ts domain='maildashboard'}queue empty{/ts}</div>
          <div>&nbsp;</div>
        {else}
          <div class="val md-warn">{ts domain='maildashboard'}unknown{/ts}</div>
          <div>{ts domain='maildashboard'}no recent sending rate yet{/ts}</div>
        {/if}
      </div>

      <div class="md-card" title="{ts domain='maildashboard'}A reminder sends its own copy of the text, not the message template. Until that copy is updated, the old text goes out.{/ts}">
        <h3>{ts domain='maildashboard'}Template sync{/ts}</h3>
        <div class="val {if $r.template_drift}md-warn{else}md-ok{/if}">{if $r.template_drift}{ts domain='maildashboard' 1=$r.template_drift|@count}%1 differ{/ts}{else}{ts domain='maildashboard'}in sync{/ts}{/if}</div>
        <div>{if $r.template_drift}{ts domain='maildashboard'}reminder text differs from its template{/ts}{else}{ts domain='maildashboard'}all active reminders match their template{/ts}{/if}</div>
      </div>

      {foreach from=$dashboard.reminder_cards item=c}
      <div class="md-card"{if !empty($c.tooltip)} title="{$c.tooltip|escape}"{/if}>
        <h3>{$c.title|escape}</h3>
        <div class="val {if $c.status eq 'ok'}md-ok{elseif $c.status eq 'warn'}md-warn{/if}">{$c.value|escape}</div>
        <div>{if !empty($c.sub)}{$c.sub|escape}{else}&nbsp;{/if}</div>
      </div>
      {/foreach}
    </div>

    {if $r.template_drift}
      <div class="messages status">
        {ts domain='maildashboard'}Reminder text differs from its template (still sending the old text){/ts}:
        {foreach from=$r.template_drift item=d name=dr}<a href="{crmURL p='civicrm/admin/scheduleReminders/edit' q="action=update&id=`$d.id`&reset=1"}" target="_blank">{$d.id|escape}</a> {$d.title|escape}{if !$smarty.foreach.dr.last}, {/if}{/foreach}
      </div>
    {/if}

    <h2>{ts domain='maildashboard'}Queue per reminder{/ts}</h2>
    <table class="md-table">
      <thead>
        <tr>
          <th>{ts domain='maildashboard'}ID{/ts}</th>
          <th>{ts domain='maildashboard'}Reminder{/ts}</th>
          <th>{ts domain='maildashboard'}Template{/ts}</th>
          <th>{ts domain='maildashboard'}Offset{/ts}</th>
          {foreach from=$dashboard.reminder_columns item=label}<th>{$label|escape}</th>{/foreach}
          <th>{ts domain='maildashboard'}Waiting{/ts}</th>
          {if $dashboard.has_batchreminders}<th>{ts domain='maildashboard'}Next run{/ts}</th>{/if}
          <th>{ts domain='maildashboard'}Status{/ts}</th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$r.rows item=row}
        <tr class="{if $row.blocked}md-blocked{/if}">
          <td><a href="{crmURL p='civicrm/admin/scheduleReminders/edit' q="action=update&id=`$row.id`&reset=1"}" target="_blank">{$row.id|escape}</a></td>
          <td>{$row.title|escape}{if !$row.is_active} <span class="md-inactive">({ts domain='maildashboard'}inactive{/ts})</span>{/if}</td>
          <td>{if $row.template_id}<a href="{crmURL p='civicrm/admin/messageTemplates/add' q="action=update&id=`$row.template_id`&reset=1"}" target="_blank">{$row.template_id|escape}</a> {$row.template_title|escape}{else}—{/if}</td>
          <td>{$row.offset_label|escape}</td>
          {foreach from=$dashboard.reminder_columns key=col item=label}<td>{$row.extra.$col|escape|default:''}</td>{/foreach}
          <td><strong>{$row.pending|escape}</strong></td>
          {if $dashboard.has_batchreminders}<td>{if $row.blocked}—{else}{$row.next_run|escape}{/if}</td>{/if}
          <td>{if $row.blocked}<span class="md-warn">{ts domain='maildashboard'}blocked{/ts}</span>{else}<span class="md-ok">{ts domain='maildashboard'}waiting{/ts}</span>{/if}</td>
        </tr>
        {foreachelse}
        <tr><td colspan="12">{ts domain='maildashboard'}No reminders in the queue.{/ts}</td></tr>
        {/foreach}
      </tbody>
    </table>

    <h2>{ts domain='maildashboard'}Recently sent (last 3 hours){/ts}</h2>
    <table class="md-table">
      <thead>
        <tr>
          <th>{ts domain='maildashboard'}Reminder{/ts}</th>
          <th>{ts domain='maildashboard'}Sent{/ts}</th>
          <th>{ts domain='maildashboard'}Failed{/ts}</th>
          <th>{ts domain='maildashboard'}Last sent{/ts}</th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$r.recent item=x}
        <tr>
          <td>{$x.title|escape}</td>
          <td>{$x.sent|escape}</td>
          <td>{if $x.failed}<span class="md-warn" title="{ts domain='maildashboard'}Not sent, for example because there is no email address.{/ts}">{$x.failed|escape}</span>{else}0{/if}</td>
          <td>{$x.last_sent|escape|default:'—'}</td>
        </tr>
        {foreachelse}
        <tr><td colspan="4">{ts domain='maildashboard'}Nothing sent in the last 3 hours.{/ts}</td></tr>
        {/foreach}
      </tbody>
    </table>

  </div>

  <div class="md-tab" id="md-tab-mailings">

    <div class="md-grid">
      <div class="md-card">
        <h3>{ts domain='maildashboard'}Scheduled or running{/ts}</h3>
        <div class="val">{$ml.count_active|escape}</div>
        <div>{if $ml.count_paused}{ts domain='maildashboard' 1=$ml.count_paused}%1 paused{/ts}{else}{ts domain='maildashboard'}nothing paused{/ts}{/if}</div>
      </div>
      <div class="md-card">
        <h3>{ts domain='maildashboard'}Last delivery{/ts}</h3>
        <div class="val">{if $ml.last_delivery}{$ml.last_delivery|substr:11:5|escape}{else}—{/if}</div>
        <div>{if $ml.last_delivery}{$ml.last_delivery|escape}{else}{ts domain='maildashboard'}none in this list{/ts}{/if}</div>
      </div>
      <div class="md-card" title="{ts domain='maildashboard'}Set in Administer > CiviMail > Mailer Settings.{/ts}">
        <h3>{ts domain='maildashboard'}Batch size{/ts}</h3>
        <div class="val">{$ml.batch|escape|default:'—'}</div>
        <div>{ts domain='maildashboard' 1=$ml.throttle_ms}per cron run · %1 ms between mails{/ts}</div>
      </div>
      {foreach from=$dashboard.mailing_cards item=c}
      <div class="md-card"{if !empty($c.tooltip)} title="{$c.tooltip|escape}"{/if}>
        <h3>{$c.title|escape}</h3>
        <div class="val {if $c.status eq 'ok'}md-ok{elseif $c.status eq 'warn'}md-warn{/if}">{$c.value|escape}</div>
        <div>{if !empty($c.sub)}{$c.sub|escape}{else}&nbsp;{/if}</div>
      </div>
      {/foreach}
    </div>

    <h2>{ts domain='maildashboard'}Mailings{/ts}</h2>
    <table class="md-table">
      <thead>
        <tr>
          <th>{ts domain='maildashboard'}ID{/ts}</th>
          <th>{ts domain='maildashboard'}Mailing{/ts}</th>
          <th>{ts domain='maildashboard'}Status{/ts}</th>
          <th>{ts domain='maildashboard'}Scheduled{/ts}</th>
          <th>{ts domain='maildashboard'}Progress{/ts}</th>
          <th>{ts domain='maildashboard'}Delivered{/ts}</th>
          <th>{ts domain='maildashboard'}Bounces{/ts}</th>
          <th>{ts domain='maildashboard'}Remaining{/ts}</th>
          <th>{ts domain='maildashboard'}Rate{/ts}</th>
          <th>{ts domain='maildashboard'}ETA{/ts}</th>
          <th>{ts domain='maildashboard'}Action{/ts}</th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$ml.rows item=m}
        <tr class="{if $m.status eq 'Paused'}md-blocked{/if}">
          <td><a href="{crmURL p='civicrm/mailing/report' q="mid=`$m.id`&reset=1"}" target="_blank">{$m.id|escape}</a></td>
          <td>{$m.name|escape}<br><small>{$m.subject|truncate:80|escape}</small></td>
          <td>{if $m.status eq 'Paused'}<span class="md-warn">{ts domain='maildashboard'}paused{/ts}</span>{elseif $m.status eq 'Running'}{ts domain='maildashboard'}running{/ts}{elseif $m.status eq 'Scheduled'}{ts domain='maildashboard'}scheduled{/ts}{elseif $m.status eq 'Complete'}<span class="md-ok">{ts domain='maildashboard'}complete{/ts}</span> {$m.completed|substr:11:5|escape}{else}{$m.status|escape}{/if}</td>
          <td>{$m.scheduled|escape}</td>
          <td>{if $m.total}<span class="md-bar"><span style="width: {$m.percent|escape}%"></span></span> {$m.percent|escape}%{else}<small>{ts domain='maildashboard'}recipients not yet calculated{/ts}</small>{/if}</td>
          <td>{$m.delivered|escape}{if $m.total} / {$m.total|escape}{/if}</td>
          <td>{$m.bounces|escape}</td>
          <td><strong>{$m.remaining|escape}</strong></td>
          <td>{if $m.rate > 0}{$m.rate|escape}/min{else}—{/if}</td>
          <td>{$m.eta|escape|default:'—'}</td>
          <td>
            {if $m.can_pause}<a class="crm-popup" href="{crmURL p='civicrm/mailing/action' q="action=close&mid=`$m.id`&reset=1"}">{ts domain='maildashboard'}Pause{/ts}</a>{/if}
            {if $m.can_resume}<a class="crm-popup" href="{crmURL p='civicrm/mailing/action' q="action=reopen&mid=`$m.id`&reset=1"}">{ts domain='maildashboard'}Resume{/ts}</a>{/if}
          </td>
        </tr>
        {foreachelse}
        <tr><td colspan="11">{ts domain='maildashboard'}No scheduled, running or paused mailings, and none completed in the last 24 hours.{/ts}</td></tr>
        {/foreach}
      </tbody>
    </table>

  </div>

  <p class="md-refresh">
    {ts domain='maildashboard'}Measured at{/ts}: {$now|escape} — <a href="#" onclick="location.reload(); return false;">{ts domain='maildashboard'}refresh now{/ts}</a> ·
    {ts domain='maildashboard'}auto-refresh in{/ts} <span id="md-autorefresh">30</span>s
  </p>

  <script>
    (function() {
      // Tabs: the choice lives in the URL hash, so the auto-refresh stays on the same tab.
      function showTab(name) {
        if (name !== 'mailings') { name = 'reminders'; }
        document.querySelectorAll('.md-tabs a').forEach(function(a) { a.classList.toggle('active', a.dataset.tab === name); });
        document.querySelectorAll('.md-tab').forEach(function(t) { t.classList.toggle('active', t.id === 'md-tab-' + name); });
      }
      document.querySelectorAll('.md-tabs a').forEach(function(a) {
        a.addEventListener('click', function(e) { e.preventDefault(); history.replaceState(null, '', '#' + a.dataset.tab); showTab(a.dataset.tab); });
      });
      showTab(location.hash.replace('#', ''));

      // Pause button: API4 MailPause.pause/resume (CRM_Maildashboard_MailPause).
      var isPaused = {if $dashboard.mail_pause_on}true{else}false{/if};
      var btn = document.getElementById('md-pause-toggle');
      if (btn) {
        btn.addEventListener('click', function() {
          var pause = !isPaused;
          var question = pause
            ? '{ts domain='maildashboard' escape="js"}Pause all mail? Reminders stop immediately, mailings after the batch that is being sent now. Mail sent directly, such as confirmations, is not affected.{/ts}'
            : '{ts domain='maildashboard' escape="js"}Resume all mail? Reminders and the mailings this button paused will continue.{/ts}';
          if (!confirm(question)) { return; }
          btn.disabled = true;
          CRM.api4('MailPause', pause ? 'pause' : 'resume', {}).then(
            function() { location.reload(); },
            function(err) {
              alert('{ts domain='maildashboard' escape="js"}Changing the pause state failed{/ts}: ' + (err && err.error_message ? err.error_message : '?'));
              btn.disabled = false;
            }
          );
        });
      }

      var refresh = 30;
      var el = document.getElementById('md-autorefresh');
      setInterval(function() {
        refresh -= 1;
        if (el) { el.textContent = Math.max(0, refresh); }
        if (refresh <= 0) { location.reload(); }
      }, 1000);
    })();
  </script>

</div>
