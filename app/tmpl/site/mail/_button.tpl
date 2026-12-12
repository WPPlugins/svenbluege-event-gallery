{*
    A button which also is one in Outlook: a table cell with a background, the link inside.

        {include file='_button.tpl' url=$data->image->link label='View the image'}

    The colour is the accent colour of the shop.
*}
{if !empty($url)}
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:24px 0;">
        <tr>
            <td align="center" bgcolor="{$data->shop->accentcolor|default:'#2f6fed'}" style="border-radius:6px; background-color:{$data->shop->accentcolor|default:'#2f6fed'};">
                <a href="{$url|escape}" style="display:inline-block; padding:12px 24px; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:15px; line-height:20px; font-weight:bold; color:#ffffff; text-decoration:none; border-radius:6px;">{$label|escape}</a>
            </td>
        </tr>
    </table>
{/if}
