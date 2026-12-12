{extends file='_layout.tpl'}
{block name=lang}en{/block}
{block name=preheader}A visitor reported the image {$data->report->folder|escape}/{$data->report->file|escape}.{/block}
{block name=content}
    <h1 class="eg-text" style="margin:0 0 16px 0; font-size:22px; line-height:30px; color:#1f2933;">An image was reported</h1>

    <p style="margin:0 0 16px 0;">
        A visitor of {$data->sitename|escape} reported an image{if !empty($data->report->email)} and left the address
        <a href="mailto:{$data->report->email|escape}" style="color:{$data->shop->accentcolor|default:'#2f6fed'};">{$data->report->email|escape}</a>.
        A reply to this mail goes there{/if}.
    </p>

    {* everything in this mail was typed into a public form *}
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

    {include file='_button.tpl' url=$data->report->link|default:'' label='View the image'}

    {if !empty($data->report->backendlink)}
        <p class="eg-muted" style="margin:0; font-size:14px; line-height:21px; color:#6b7280;">
            All reports are in the back end: <a href="{$data->report->backendlink|escape}" style="color:{$data->shop->accentcolor|default:'#2f6fed'};">Event Gallery, Image Reports</a>.
        </p>
    {/if}
{/block}
