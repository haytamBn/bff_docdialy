<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Model;


/**
 * Class CmiPay
 * @package App\Models\Central
 * @OA\Schema(
 *     schema="CmiPyRequest",
 *     type="object",
 *     title="CmiPay Request",
 *     required={"name","city_id","domain","email"},
 *     properties={
 *         @OA\Property(property="gatewayurl", type="string"),
 *         @OA\Property(property="secretKey", type="string"),
 *         @OA\Property(property="clientid", type="string"),
 *         @OA\Property(property="tel", type="string"),
 *         @OA\Property(property="email", type="string"),
 *         @OA\Property(property="BillToName", type="string" ,description="Customer name for shipping"),
 *         @OA\Property(property="BillToCompany", type="string" ,description="Customer company name for shipping"),
 *         @OA\Property(property="BillToStreet1", type="string" ,description="Customer address for shipping"),
 *         @OA\Property(property="BillToStateProv", type="string" ,description="Customer state for shipping"),
 *         @OA\Property(property="BillToPostalCode", type="string" ,description="Customer ZIP Code for shipping"),
 *         @OA\Property(property="BillToCity", type="string" ,description="Customer city Code for shipping"),
 *         @OA\Property(property="oid", type="string" ,description="Merchant internal unique order ID"),
 *         @OA\Property(property="tid", type="string" ,description="Merchant internal unique order ID"),
 *         @OA\Property(property="currency", type="string" ,description="Currency for the current order"),
 *         @OA\Property(property="amount", type="string" ,description="The transaction amount"),
 *         @OA\Property(property="okUrl", type="string" ,description="The URL where to redirect the customer after the transaction processing"),
 *         @OA\Property(property="callbackUrl", type="string" ,description=" A URL that will be notified of the status of the transaction"),
 *         @OA\Property(property="failUrl", type="string" ,description=" The URL where to redirect the customer after the payment failed"),
 *         @OA\Property(property="shopurl", type="string" ,description="The URL where to redirect the customer after click on cancel button"),
 *         @OA\Property(property="encoding", type="string" ,description="encoding"),
 *         @OA\Property(property="storetype", type="string"),
 *         @OA\Property(property="TranType", type="string"),
 *         @OA\Property(property="refreshtime", type="string"),
 *         @OA\Property(property="hashAlgorithm", type="string"),
 *         @OA\Property(property="lang", type="string"),
 *         @OA\Property(property="rnd", type="string")
 *     }
 * )
 */
class CmiPay extends Model
{
    protected $fillable =[
        'BillToStreet1',
        'BillToStateProv',
        'BillToPostalCode',
        'BillToCity',
        'currency',
        'oid',
        'tid',
        'amount',
        'okUrl',
        'callbackUrl',
        'failUrl',
        'shopurl',
        'encoding',
        'storetype',
        'TranType',
        'refreshtime',
        'hashAlgorithm',
        'lang',
        'rnd',
        'secretKey',
        'gatewayUrl',
        'clientId',
        'tel',
        'email',
        'BillToName',
        'BillToCompany',

    ];
}
