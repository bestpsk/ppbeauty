<?php

/**
 * 增强 biz_card_definition 表
 *
 * 添加跨部门/跨门店权限控制字段和各卡类型专有字段
 * - 跨部门权限: sale_department_ids, consume_department_ids, sale_store_ids, consume_store_ids
 * - 充值卡: project_discount, product_discount, min_recharge_limit
 * - 套餐卡: is_modifiable, is_limit_once, is_expire_invalid, is_gift_forbidden, expire_type, expire_months
 * - 时效卡: use_rule_type, max_use_count, use_interval, project_bind_type
 * - 通用: card_code, online_time, offline_time
 * - 删除旧的 dept_limit/store_limit 字段（被新的4个JSON字段替代）
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_definition')) {
            return;
        }

        // 删除旧的适用范围字段
        if ($schema->hasColumn('biz_card_definition', 'dept_limit')) {
            $schema->table('biz_card_definition', function (Blueprint $table) {
                $table->dropColumn('dept_limit');
            });
        }
        if ($schema->hasColumn('biz_card_definition', 'store_limit')) {
            $schema->table('biz_card_definition', function (Blueprint $table) {
                $table->dropColumn('store_limit');
            });
        }

        // 收集需要添加的列
        $columnsToAdd = [
            'card_code'              => fn(Blueprint $t) => $t->string('card_code', 50)->nullable()->after('card_name')->comment('卡编码(搜索用)'),
            'project_discount'       => fn(Blueprint $t) => $t->decimal('project_discount', 3, 2)->default(1.00)->after('discount_rate')->comment('项目折扣(充值卡,0-1)'),
            'product_discount'       => fn(Blueprint $t) => $t->decimal('product_discount', 3, 2)->default(1.00)->after('project_discount')->comment('产品折扣(充值卡,0-1)'),
            'min_recharge_limit'     => fn(Blueprint $t) => $t->decimal('min_recharge_limit', 10, 2)->default(0.00)->after('bonus_rule')->comment('最小充值限额(充值卡)'),
            'is_modifiable'          => fn(Blueprint $t) => $t->tinyInteger('is_modifiable')->default(0)->after('allow_transfer')->comment('是否可修改内容(套餐卡):0否 1是'),
            'is_limit_once'          => fn(Blueprint $t) => $t->tinyInteger('is_limit_once')->default(0)->after('is_modifiable')->comment('是否限购1次(套餐卡):0否 1是'),
            'is_expire_invalid'      => fn(Blueprint $t) => $t->tinyInteger('is_expire_invalid')->default(0)->after('is_limit_once')->comment('过期是否作废(套餐卡):0否 1是'),
            'is_gift_forbidden'      => fn(Blueprint $t) => $t->tinyInteger('is_gift_forbidden')->default(0)->after('is_expire_invalid')->comment('是否禁止赠送(套餐卡):0否 1是'),
            'expire_type'            => fn(Blueprint $t) => $t->tinyInteger('expire_type')->default(3)->after('valid_days')->comment('过期类型:1固定日期 2开卡后计算 3不限制'),
            'expire_months'          => fn(Blueprint $t) => $t->integer('expire_months')->default(12)->after('expire_type')->comment('过期月数'),
            'use_rule_type'          => fn(Blueprint $t) => $t->tinyInteger('use_rule_type')->default(1)->after('is_gift_forbidden')->comment('使用规则(时效卡):1不限次数 2限总次数 3限频率'),
            'max_use_count'          => fn(Blueprint $t) => $t->integer('max_use_count')->nullable()->after('use_rule_type')->comment('最大使用次数(时效卡,NULL=不限)'),
            'use_interval'           => fn(Blueprint $t) => $t->integer('use_interval')->nullable()->after('max_use_count')->comment('使用间隔小时数(时效卡,NULL=不限)'),
            'project_bind_type'      => fn(Blueprint $t) => $t->tinyInteger('project_bind_type')->default(1)->after('use_interval')->comment('项目绑定类型(时效卡):1单选 2多选 3全店通用'),
            'sale_department_ids'    => fn(Blueprint $t) => $t->json('sale_department_ids')->nullable()->after('refund_penalty_rate')->comment('限定销售部门ID列表'),
            'consume_department_ids' => fn(Blueprint $t) => $t->json('consume_department_ids')->nullable()->after('sale_department_ids')->comment('限定消费部门ID列表'),
            'sale_store_ids'         => fn(Blueprint $t) => $t->json('sale_store_ids')->nullable()->after('consume_department_ids')->comment('限定销售门店ID列表'),
            'consume_store_ids'      => fn(Blueprint $t) => $t->json('consume_store_ids')->nullable()->after('sale_store_ids')->comment('限定消费门店ID列表'),
            'online_time'            => fn(Blueprint $t) => $t->bigInteger('online_time')->nullable()->after('enabled')->comment('上线时间'),
            'offline_time'           => fn(Blueprint $t) => $t->bigInteger('offline_time')->nullable()->after('online_time')->comment('下线时间'),
        ];

        // 过滤掉已存在的列
        $pending = [];
        foreach ($columnsToAdd as $col => $callback) {
            if (!$schema->hasColumn('biz_card_definition', $col)) {
                $pending[$col] = $callback;
            }
        }

        if (!empty($pending)) {
            $schema->table('biz_card_definition', function (Blueprint $table) use ($pending) {
                foreach ($pending as $callback) {
                    $callback($table);
                }
            });
        }
    }

    public function down(Builder $schema): void
    {
        if (!$schema->hasTable('biz_card_definition')) {
            return;
        }

        $newColumns = [
            'card_code', 'project_discount', 'product_discount', 'min_recharge_limit',
            'is_modifiable', 'is_limit_once', 'is_expire_invalid', 'is_gift_forbidden',
            'expire_type', 'expire_months',
            'use_rule_type', 'max_use_count', 'use_interval', 'project_bind_type',
            'sale_department_ids', 'consume_department_ids', 'sale_store_ids', 'consume_store_ids',
            'online_time', 'offline_time',
        ];

        $toDrop = [];
        foreach ($newColumns as $col) {
            if ($schema->hasColumn('biz_card_definition', $col)) {
                $toDrop[] = $col;
            }
        }

        if (!empty($toDrop)) {
            $schema->table('biz_card_definition', function (Blueprint $table) use ($toDrop) {
                foreach ($toDrop as $col) {
                    $table->dropColumn($col);
                }
            });
        }

        // 恢复旧字段
        if (!$schema->hasColumn('biz_card_definition', 'dept_limit')) {
            $schema->table('biz_card_definition', function (Blueprint $table) {
                $table->json('dept_limit')->nullable()->after('refund_penalty_rate')->comment('适用部门ID列表');
                $table->json('store_limit')->nullable()->after('dept_limit')->comment('适用门店ID列表');
            });
        }
    }
};
