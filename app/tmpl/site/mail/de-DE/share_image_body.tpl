{extends file='_layout.tpl'}
{block name=lang}de{/block}
{block name=preheader}{if !empty($data->sender->name)}{$data->sender->name|escape}{else}Jemand{/if} hat ein Bild von {$data->sitename|escape} mit Ihnen geteilt.{/block}
{block name=content}
    <h1 class="eg-text" style="margin:0 0 16px 0; font-size:22px; line-height:30px; color:#1f2933;">Ein Bild für Sie</h1>

    <p style="margin:0 0 16px 0;">
        Hallo,
    </p>

    <p style="margin:0 0 16px 0;">
        {if !empty($data->sender->name)}{$data->sender->name|escape}{else}jemand{/if} hat ein Bild
        von {$data->sitename|escape} mit Ihnen geteilt.
    </p>

    {if !empty($data->message)}
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; margin:0 0 24px 0;">
            <tr>
                <td class="eg-text" style="padding:4px 0 4px 16px; border-left:4px solid {$data->shop->accentcolor|default:'#2f6fed'}; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:15px; line-height:24px; font-style:italic; color:#1f2933;">
                    {$data->message|escape|nl2br}
                </td>
            </tr>
        </table>
    {/if}

    {* das Bild reist in der Mail mit, cid: zeigt darauf *}
    <img src="cid:{$data->image->cid}" alt="{$data->image->title|escape}" width="536" style="display:block; width:100%; max-width:536px; height:auto; border-radius:6px;">

    <p class="eg-muted" style="margin:12px 0 0 0; font-size:14px; line-height:21px; color:#6b7280;">
        {if !empty($data->image->title)}<strong class="eg-text" style="color:#1f2933;">{$data->image->title|escape}</strong><br>{/if}
        {if !empty($data->image->caption)}{$data->image->caption|escape}<br>{/if}
        {if !empty($data->image->eventname)}{$data->image->eventname|escape}<br>{/if}
    </p>

    {if !empty($data->image->link)}
        {include file='_button.tpl' url=$data->image->link label='Bild online ansehen'}
    {/if}

    <p class="eg-muted" style="margin:0; font-size:14px; line-height:21px; color:#6b7280;">
        Das Bild hängt dieser Mail als {$data->image->filename|escape} an.
    </p>
{/block}
