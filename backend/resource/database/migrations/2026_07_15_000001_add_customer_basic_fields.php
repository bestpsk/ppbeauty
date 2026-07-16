<?php

/**
 * biz_customer 表字段扩展
 *
 * 为顾客基础表新增以下字段：
 * - birthday_type: 生日类别（阳历/阴历）
 * - points: 积分
 * - member_card_no: 会员卡号
 * - care_preference: 护理喜好
 * - service_requirement: 服务要求
 * - six_period_management: 六期管理
 * - service_taboo: 服务禁忌
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        // 生日类别:1阳历 2阴历
        if (!$schema->hasColumn('biz_customer', 'birthday_type')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->tinyInteger('birthday_type')->default(1)->comment('生日类别:1阳历 2阴历');
            });
        }

        // 积分
        if (!$schema->hasColumn('biz_customer', 'points')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->integer('points')->default(0)->comment('积分');
            });
        }

        // 会员卡号
        if (!$schema->hasColumn('biz_customer', 'member_card_no')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->string('member_card_no', 64)->nullable()->comment('会员卡号');
            });
        }

        // 护理喜好
        if (!$schema->hasColumn('biz_customer', 'care_preference')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->string('care_preference', 500)->nullable()->comment('护理喜好');
            });
        }

        // 服务要求
        if (!$schema->hasColumn('biz_customer', 'service_requirement')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->string('service_requirement', 500)->nullable()->comment('服务要求');
            });
        }

        // 六期管理
        if (!$schema->hasColumn('biz_customer', 'six_period_management')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->string('six_period_management', 50)->nullable()->comment('六期管理');
            });
        }

        // 服务禁忌
        if (!$schema->hasColumn('biz_customer', 'service_taboo')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->string('service_taboo', 500)->nullable()->comment('服务禁忌');
            });
        }
    }

    public function down(Builder $schema): void
    {
        $schema->table('biz_customer', function (Blueprint $table) {
            $columns = [
                'birthday_type',
                'points',
                'member_card_no',
                'care_preference',
                'service_requirement',
                'six_period_management',
                'service_taboo',
            ];

            foreach ($columns as $column) {
                if ($schema->hasColumn('biz_customer', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
