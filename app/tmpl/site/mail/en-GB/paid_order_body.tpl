{extends file='_layout.tpl'}
{block name=lang}en{/block}
{block name=preheader}We received the payment for your order {$data->order->documentnumber|escape}.{/block}
{block name=content}
    <h1 class="eg-text" style="margin:0 0 16px 0; font-size:22px; line-height:30px; color:#1f2933;">We received your payment</h1>

    <p style="margin:0 0 16px 0;">
        Hello {if isset($data->order->billingaddress)}{$data->order->billingaddress->firstname|escape} {$data->order->billingaddress->lastname|escape}{else}{$data->order->firstname|escape} {$data->order->lastname|escape}{/if},
    </p>

    <p style="margin:0 0 16px 0;">
        your order with the number <strong>{$data->order->documentnumber|escape}</strong> has been marked as paid. Thank you!
        {if !empty($data->order->digitalonly)}Your files are ready for download now.{else}We will prepare it for shipping as soon as possible.{/if}
    </p>

    {include file='_methodcontent.tpl' content=$data->order->payment->content|default:''}
    {include file='_methodcontent.tpl' content=$data->order->shipping->content|default:''}
    {include file='_methodcontent.tpl' content=$data->order->surcharge->content|default:''}
{/block}
