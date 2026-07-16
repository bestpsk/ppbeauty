<?php
declare(strict_types=1);

namespace app\adminapi\validate\catalog\product;

use core\foundation\base\BaseValidate;

class ProductValidate extends BaseValidate
{
    protected array $rules = [
        'code'                   => 'required|alphaDash|max:64',
        'name'                   => 'required|max:128',
        'category_id'            => 'required|integer',
        'spec'                   => 'nullable|string|max:128',
        'unit'                   => 'nullable|in:1,2,3,4,5,6',
        'barcode'                => 'nullable|string|max:64',
        'cost_price'             => 'nullable|numeric',
        'sale_price'             => 'required|numeric',
        'stock'                  => 'nullable|integer',
        'stock_warning_threshold'=> 'nullable|integer',
        'is_retailable'          => 'nullable|in:0,1',
        'commission_rate'        => 'nullable|numeric',
        'supplier_id'            => 'nullable|string',
        'sort'                   => 'nullable|integer',
        'enabled'                => 'required|in:0,1',
        'remark'                 => 'nullable|string|max:500',
    ];

    protected array $messages = [
        'code.required'           => '产品编码必须填写',
        'code.alphaDash'          => '产品编码只能由英文字母、数字、破折号、下划线组成',
        'code.max'                => '产品编码最多不能超过64个字符',
        'name.required'           => '产品名称必须填写',
        'name.max'                => '产品名称最多不能超过128个字符',
        'category_id.required'    => '产品分类必须填写',
        'category_id.integer'     => '产品分类必须是整数',
        'spec.max'                => '规格最多不能超过128个字符',
        'unit.in'                 => '产品单位值无效',
        'barcode.max'             => '条码最多不能超过64个字符',
        'sale_price.required'     => '销售价必须填写',
        'sale_price.numeric'      => '销售价必须是数字',
        'is_retailable.in'        => '是否可零售只能是:0否 1是',
        'enabled.required'        => '启用状态必须填写',
        'enabled.in'              => '启用状态只能是:0禁用 1启用',
        'remark.max'              => '备注最多不能超过500个字符',
    ];

    protected array $scenes = [
        'store'  => [
            'code',
            'name',
            'category_id',
            'spec',
            'unit',
            'barcode',
            'cost_price',
            'sale_price',
            'stock',
            'stock_warning_threshold',
            'is_retailable',
            'commission_rate',
            'supplier_id',
            'sort',
            'enabled',
            'remark',
        ],
        'update' => [
            'code',
            'name',
            'category_id',
            'spec',
            'unit',
            'barcode',
            'cost_price',
            'sale_price',
            'stock',
            'stock_warning_threshold',
            'is_retailable',
            'commission_rate',
            'supplier_id',
            'sort',
            'enabled',
            'remark',
        ],
    ];
}
