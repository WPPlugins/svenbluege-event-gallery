{*
    What the buyer told us apart from the addresses: name (only when there is no billing address),
    e-mail, phone, message, newsletter.

        {include file='_orderinfo.tpl' order=$data->order labels=$labels}

    labels (all optional, English if missing):
        name, email, phone, message   in front of the value
        newsletter                    the sentence shown when the buyer subscribed
*}
{$cell = "padding:4px 16px 4px 0; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:14px; line-height:21px; color:#1f2933;"}
<table role="presentation" class="eg-text" cellpadding="0" cellspacing="0" border="0" style="margin-top:16px;">
    {if !isset($order->billingaddress) && (!empty($order->firstname) || !empty($order->lastname))}
        <tr>
            <td class="eg-muted" valign="top" style="{$cell} color:#6b7280;">{$labels.name|default:'Name'}</td>
            <td valign="top" style="{$cell}">{$order->firstname|escape} {$order->lastname|escape}</td>
        </tr>
    {/if}
    {if !empty($order->email)}
        <tr>
            <td class="eg-muted" valign="top" style="{$cell} color:#6b7280;">{$labels.email|default:'E-mail'}</td>
            <td valign="top" style="{$cell}">{$order->email|escape}</td>
        </tr>
    {/if}
    {if !empty($order->phone)}
        <tr>
            <td class="eg-muted" valign="top" style="{$cell} color:#6b7280;">{$labels.phone|default:'Phone'}</td>
            <td valign="top" style="{$cell}">{$order->phone|escape}</td>
        </tr>
    {/if}
    {if !empty($order->message)}
        <tr>
            <td class="eg-muted" valign="top" style="{$cell} color:#6b7280;">{$labels.message|default:'Message'}</td>
            <td valign="top" style="{$cell}">{$order->message|escape|nl2br}</td>
        </tr>
    {/if}
    {if !empty($order->newsletter_optin) && $order->newsletter_optin == 1}
        <tr>
            <td colspan="2" valign="top" style="{$cell}">{$labels.newsletter|default:'You subscribed to our newsletter.'}</td>
        </tr>
    {/if}
</table>
