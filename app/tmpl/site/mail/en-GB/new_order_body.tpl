{extends file='_layout.tpl'}
{block name=lang}en{/block}
{block name=preheader}We received your order {$data->order->documentnumber|escape}. Here is what you ordered.{/block}
{block name=content}
    {* All words of this mail are in this file. The building blocks get theirs from here. *}
    {$labels = [
        'items' => 'Your items',
        'quantity' => 'Quantity',
        'included' => 'included with package',
        'each' => 'each',
        'note' => 'Your note',
        'subtotal' => 'Subtotal',
        'total' => 'Total',
        'vat' => 'includes %s VAT',
        'billingaddress' => 'Billing address',
        'shippingaddress' => 'Shipping address',
        'vatid' => 'VAT ID',
        'name' => 'Name',
        'email' => 'E-mail',
        'phone' => 'Phone',
        'message' => 'Message',
        'newsletter' => 'You subscribed to our newsletter to receive updates, promotions and exclusive offers.'
    ]}

    <h1 class="eg-text" style="margin:0 0 16px 0; font-size:22px; line-height:30px; color:#1f2933;">Thank you for your order!</h1>

    <p style="margin:0 0 16px 0;">
        Hello {if isset($data->order->billingaddress)}{$data->order->billingaddress->firstname|escape} {$data->order->billingaddress->lastname|escape}{else}{$data->order->firstname|escape} {$data->order->lastname|escape}{/if},
    </p>

    <p style="margin:0 0 16px 0;">
        we received your order on {$data->order->date|date_format:"j F Y"} and process it with the order number
        <strong>{$data->order->documentnumber|escape}</strong>. Below you find everything you ordered.
        We will let you know in a separate mail when your order is on its way.
    </p>

    {if !empty($data->order->trackorderurl)}
        {* the tracking page of the site with the order number filled in; the buyer types the e-mail address *}
        <p style="margin:0 0 16px 0;">
            <a class="eg-link" href="{$data->order->trackorderurl|escape}" style="color:{$data->shop->accentcolor|default:'#2f6fed'}; font-weight:bold;">View your order</a>
            - at any time on our site: the order number is filled in, you only enter your e-mail address.
        </p>
    {/if}

    {include file='_methodcontent.tpl' content=$data->order->payment->content|default:''}
    {include file='_methodcontent.tpl' content=$data->order->shipping->content|default:''}
    {include file='_methodcontent.tpl' content=$data->order->surcharge->content|default:''}

    {include file='_lineitems.tpl' order=$data->order labels=$labels}
    {include file='_summary.tpl' order=$data->order labels=$labels}
    {include file='_addresses.tpl' order=$data->order labels=$labels}
    {include file='_orderinfo.tpl' order=$data->order labels=$labels}

    {if !empty($data->disclaimer)}
        {* the disclaimer is HTML from the options of the component *}
        <div class="eg-muted eg-line" style="margin-top:32px; padding-top:16px; border-top:1px solid #e5e7eb; font-size:12px; line-height:18px; color:#6b7280;">
            {$data->disclaimer}
        </div>
    {/if}
{/block}
