{extends file='_layout.tpl'}
{block name=lang}en{/block}
{block name=preheader}Your order {$data->order->documentnumber|escape} has been shipped.{/block}
{block name=content}
    <h1 class="eg-text" style="margin:0 0 16px 0; font-size:22px; line-height:30px; color:#1f2933;">Your order has been shipped</h1>

    <p style="margin:0 0 16px 0;">
        Hello {if isset($data->order->billingaddress)}{$data->order->billingaddress->firstname|escape} {$data->order->billingaddress->lastname|escape}{else}{$data->order->firstname|escape} {$data->order->lastname|escape}{/if},
    </p>

    <p style="margin:0 0 16px 0;">
        your order with the number <strong>{$data->order->documentnumber|escape}</strong> has been shipped.
    </p>

    {include file='_methodcontent.tpl' content=$data->order->shipping->content|default:''}
{/block}
