{extends file='_layout.tpl'}
{block name=lang}de{/block}
{block name=preheader}Ein Besucher hat das Bild {$data->report->folder|escape}/{$data->report->file|escape} gemeldet.{/block}
{block name=content}
    <h1 class="eg-text" style="margin:0 0 16px 0; font-size:22px; line-height:30px; color:#1f2933;">Ein Bild wurde gemeldet</h1>

    <p style="margin:0 0 16px 0;">
        Ein Besucher von {$data->sitename|escape} hat ein Bild gemeldet{if !empty($data->report->email)} und die Adresse
        <a href="mailto:{$data->report->email|escape}" style="color:{$data->shop->accentcolor|default:'#2f6fed'};">{$data->report->email|escape}</a> hinterlassen.
        Eine Antwort auf diese Mail geht dorthin{/if}.
    </p>

    {* alles in dieser Mail wurde in ein öffentliches Formular eingegeben *}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; margin:0 0 24px 0;">
        <tr>
            <td class="eg-text" style="padding:4px 0 4px 16px; border-left:4px solid {$data->shop->accentcolor|default:'#2f6fed'}; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:15px; line-height:24px; font-style:italic; color:#1f2933;">
                {$data->report->message|escape|nl2br}
            </td>
        </tr>
    </table>

    <table role="presentation" class="eg-text" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;">
        <tr>
            {if !empty($data->report->cid)}
                <td class="eg-thumb" width="160" valign="top" style="width:160px; padding:0 16px 0 0;">
                    <img src="cid:{$data->report->cid|escape}" width="160" alt="" style="display:block; width:160px; height:auto; border-radius:4px;">
                </td>
            {/if}
            <td valign="top" style="font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:14px; line-height:21px; color:#1f2933; word-break:break-word;">
                {if !empty($data->report->title)}<strong>{$data->report->title|escape}</strong><br>{/if}
                {if !empty($data->report->eventname)}{$data->report->eventname|escape}<br>{/if}
                <span class="eg-muted" style="color:#6b7280;">{$data->report->folder|escape}/{$data->report->file|escape}</span>
            </td>
        </tr>
    </table>

    {include file='_button.tpl' url=$data->report->link|default:'' label='Bild ansehen'}

    {if !empty($data->report->backendlink)}
        <p class="eg-muted" style="margin:0; font-size:14px; line-height:21px; color:#6b7280;">
            Alle Meldungen finden Sie im Backend: <a href="{$data->report->backendlink|escape}" style="color:{$data->shop->accentcolor|default:'#2f6fed'};">Event Gallery, Gemeldete Bilder</a>.
        </p>
    {/if}
{/block}
