{*
    What the order costs: subtotal, discounts, surcharge, shipping, payment, total, VAT.

        {include file='_summary.tpl' order=$data->order labels=$labels}

    labels (all optional, English if missing):
        subtotal   "Subtotal"
        total      "Total"
        vat        sentence about the VAT, %s stands for the amount: "includes %s VAT"
*}
{$cell = "padding:6px 0; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:14px; line-height:21px; color:#1f2933;"}
<table role="presentation" class="eg-text" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;">
    <tr>
        <td class="eg-line" style="{$cell} padding-top:12px; border-top:1px solid #e5e7eb;">{$labels.subtotal|default:'Subtotal'}</td>
        <td class="eg-line" align="right" style="{$cell} padding-top:12px; border-top:1px solid #e5e7eb; white-space:nowrap;">{$order->subtotal|escape}</td>
    </tr>
    {if isset($order->promotions)}
        {foreach $order->promotions as $promotion}
            <tr>
                <td style="{$cell}">{$promotion->name|escape}</td>
                <td align="right" style="{$cell} white-space:nowrap;">{$promotion->price|escape}</td>
            </tr>
        {/foreach}
    {/if}
    {* the security policy of the mails does not allow $order->$name, so the rows are collected by hand *}
    {$methods = []}
    {if isset($order->surcharge)}{$methods[] = $order->surcharge}{/if}
    {if isset($order->shipping)}{$methods[] = $order->shipping}{/if}
    {if isset($order->payment)}{$methods[] = $order->payment}{/if}
    {foreach $methods as $method}
        <tr>
            <td style="{$cell}">{$method->name|escape}</td>
            <td align="right" style="{$cell} white-space:nowrap;">{$method->price|escape}</td>
        </tr>
    {/foreach}
    <tr>
        <td class="eg-line" style="{$cell} padding-top:12px; border-top:2px solid #1f2933; font-size:16px; font-weight:bold;">{$labels.total|default:'Total'}</td>
        <td class="eg-line" align="right" style="{$cell} padding-top:12px; border-top:2px solid #1f2933; font-size:16px; font-weight:bold; white-space:nowrap;">{$order->total|escape}</td>
    </tr>
    {if isset($order->tax)}
        <tr>
            <td class="eg-muted" colspan="2" align="right" style="{$cell} padding-top:0; font-size:12px; color:#6b7280;">{$vat = $order->tax|escape}{$labels.vat|default:'includes %s VAT'|replace:'%s':$vat}</td>
        </tr>
    {/if}
</table>
