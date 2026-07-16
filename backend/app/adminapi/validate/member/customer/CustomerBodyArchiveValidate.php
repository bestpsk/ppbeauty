<?php
declare(strict_types=1);

namespace app\adminapi\validate\member\customer;

use core\foundation\base\BaseValidate;

class CustomerBodyArchiveValidate extends BaseValidate
{
    protected array $rules = [
        'customer_id'        => 'required',
        'height'             => 'nullable|numeric',
        'weight'             => 'nullable|numeric',
        'body_shape'         => 'nullable|string',
        'health_status'      => 'nullable|string',
        'allergy_history'    => 'nullable|string',
        'medical_history'    => 'nullable|string',
        'medication'         => 'nullable|string',
        'body_problems'      => 'nullable|string',
        'body_problems_desc' => 'nullable|string',
        'neck_condition'     => 'nullable|string',
        'shoulder_condition' => 'nullable|string',
        'back_condition'     => 'nullable|string',
        'waist_condition'    => 'nullable|string',
        'leg_condition'      => 'nullable|string',
        'therapy_history'    => 'nullable|string',
        'therapy_taboo'      => 'nullable|string',
        'care_suggestion'    => 'nullable|string',
        'evaluator_name'     => 'nullable|string',
        'evaluated_at'       => 'nullable|integer',
    ];

    protected array $messages = [
        'customer_id.required' => '顾客ID必须填写',
    ];

    protected array $scenes = [
        'store'  => ['customer_id', 'height', 'weight', 'body_shape', 'health_status', 'allergy_history', 'medical_history', 'medication', 'body_problems', 'body_problems_desc', 'neck_condition', 'shoulder_condition', 'back_condition', 'waist_condition', 'leg_condition', 'therapy_history', 'therapy_taboo', 'care_suggestion', 'evaluator_name', 'evaluated_at'],
        'update' => ['customer_id', 'height', 'weight', 'body_shape', 'health_status', 'allergy_history', 'medical_history', 'medication', 'body_problems', 'body_problems_desc', 'neck_condition', 'shoulder_condition', 'back_condition', 'waist_condition', 'leg_condition', 'therapy_history', 'therapy_taboo', 'care_suggestion', 'evaluator_name', 'evaluated_at'],
    ];
}
