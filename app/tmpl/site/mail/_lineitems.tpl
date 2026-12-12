{*
    The images of an order: thumbnail, file, format and quantity, price.

        {include file='_lineitems.tpl' order=$data->order labels=$labels}

    labels (all optional, English if missing):
        items      headline
        quantity   "Quantity"
        included   shown instead of a price when the image is part of a package
        each       behind the price of one copy, "each"
        note       in front of what the buyer wrote about the image
*}
<h2 class="eg-text" style="margin:32px 0 8px 0; font-size:17px; line-height:24px; color:#1f2933;">{$labels.items|default:'Your items'}</h2>
<table role="presentation" class="eg-text" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;">
    {foreach $order->imagelineitems as $lineitem}
        <tr>
            <td class="eg-thumb eg-line" width="96" valign="top" style="width:96px; padding:12px 12px 12px 0; border-top:1px solid #e5e7eb;">
                {* the thumbnail inside the mail (cid:), empty for a line item without one; data from before 6.5 only has thumburl *}
                {if !empty($lineitem->thumburl_large) || !empty($lineitem->thumburl)}
                    <img src="{$lineitem->thumburl_large|default:$lineitem->thumburl|escape}" width="96" alt="" style="display:block; width:96px; height:auto; border-radius:4px;">
                {/if}
            </td>
            <td class="eg-line" valign="top" style="padding:12px 12px 12px 0; border-top:1px solid #e5e7eb; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:14px; line-height:21px; color:#1f2933; word-break:break-word;">
                <strong>{$lineitem->imagetype->name|default:''|escape}</strong><br>
                <span class="eg-muted" style="color:#6b7280;">
                    {$lineitem->foldername|escape}/{$lineitem->filename|escape}{if !empty($lineitem->original_filename) && $lineitem->filename != $lineitem->original_filename} ({$lineitem->original_filename|escape}){/if}<br>
                    {$labels.quantity|default:'Quantity'}: {$lineitem->quantity}
                </span>
                {if !empty($lineitem->buyernote)}
                    <br><span class="eg-muted" style="color:#6b7280;">{$labels.note|default:'Your note'}:</span> {$lineitem->buyernote|escape|nl2br}
                {/if}
            </td>
            <td class="eg-line" valign="top" align="right" style="padding:12px 0; border-top:1px solid #e5e7eb; font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif; font-size:14px; line-height:21px; color:#1f2933; white-space:nowrap;">
                {if $lineitem->priceincluded == 1}
                    <span class="eg-muted" style="color:#6b7280; white-space:normal;">{$labels.included|default:'included'}</span>
                {else}
                    {$lineitem->price|escape}
                    {if $lineitem->quantity > 1 && !empty($lineitem->singleprice)}<br><span class="eg-muted" style="color:#6b7280; font-size:12px;">{$lineitem->singleprice|escape} {$labels.each|default:'each'}</span>{/if}
                {/if}
            </td>
        </tr>
    {/foreach}
</table>
