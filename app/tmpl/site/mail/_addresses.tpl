{*
    Billing and shipping address, side by side and below each other on a small screen.

        {include file='_addresses.tpl' order=$data->order labels=$labels}

    labels (all optional, English if missing):
        billingaddress    headline
        shippingaddress   headline
        vatid             in front of the tax id of the billing address
*}
{$cell = "padding:0 16px 16px 0; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:14px; line-height:21px; color:#1f2933;"}
{if isset($order->billingaddress) || isset($order->shippingaddress)}
    <table role="presentation" class="eg-text" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%; margin-top:32px;">
        <tr>
            {* the security policy of the mails does not allow $order->$name, so the columns are collected by hand *}
            {$columns = []}
            {if isset($order->billingaddress)}{$columns[] = ['headline' => $labels.billingaddress|default:'Billing address', 'address' => $order->billingaddress]}{/if}
            {if isset($order->shippingaddress)}{$columns[] = ['headline' => $labels.shippingaddress|default:'Shipping address', 'address' => $order->shippingaddress]}{/if}
            {foreach $columns as $column}
                    {$address = $column.address}
                    <td class="eg-col" width="50%" valign="top" style="{$cell}">
                        <strong>{$column.headline}</strong><br>
                        {if !empty($address->companyname)}{$address->companyname|escape}<br>{/if}
                        {$address->firstname|escape} {$address->lastname|escape}<br>
                        {$address->address1|escape}<br>
                        {if !empty($address->address2)}{$address->address2|escape}<br>{/if}
                        {if !empty($address->address3)}{$address->address3|escape}<br>{/if}
                        {$address->zip|escape} {$address->city|escape}<br>
                        {if !empty($address->state)}{$address->state|escape}<br>{/if}
                        {if !empty($address->country)}{$address->country|escape}<br>{/if}
                        {if !empty($address->taxid)}<span class="eg-muted" style="color:#6b7280;">{$labels.vatid|default:'VAT ID'}:</span> {$address->taxid|escape}<br>{/if}
                    </td>
            {/foreach}
        </tr>
    </table>
{/if}
