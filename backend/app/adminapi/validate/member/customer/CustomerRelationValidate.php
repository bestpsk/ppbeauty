<?php
declare(strict_types=1);

namespace app\adminapi\validate\member\customer;

use core\foundation\base\BaseValidate;

class CustomerRelationValidate extends BaseValidate
{
    protected array $rules = [
        'main_customer_id' => 'required',
        'sub_customer_id'  => 'required',
        'relation_type'   => 'required|in:parent,spouse,child,sibling,friend',
        'share_card'      => 'nullable|in:0,1',
        'share_bill'      => 'nullable|in:0,1',
    ];

    protected array $messages = [
        'main_customer_id.required' => '主顾客ID必须填写',
        'sub_customer_id.required'  => '家属顾客ID必须填写',
        'relation_type.required'    => '关系类型必须填写',
        'relation_type.in'          => '关系类型只能是:parent父母 spouse配偶 child子女 sibling兄弟姐妹 friend朋友',
        'share_card.in'             => '共享卡只能是0或1',
        'share_bill.in'             => '共享账单只能是0或1',
    ];

    protected array $scenes = [
        'store'  => ['main_customer_id', 'sub_customer_id', 'relation_type', 'share_card', 'share_bill'],
        'update' => ['main_customer_id', 'sub_customer_id', 'relation_type', 'share_card', 'share_bill'],
    ];
}
