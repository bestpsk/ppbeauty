<?php

/**
 * 给 biz_customer_card 表添加 card_config JSON 字段
 *
 * 自由组卡（def_id=null）时，卡规则无处存放。
 * 新增 card_config JSON 字段存储完整规则配置（折扣率/赠送规则/使用规则等），
 * def_id 不为 null 时（固定开卡），规则从 CardDefinition 读取，card_config 为 null。
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if ($schema->hasTable('biz_customer_card')) {
            $schema->table('biz_customer_card', function (Blueprint $table) {
                $table->json('card_config')->nullable()->comment('卡规则配置(自由组卡时存储完整规则)')->after('source_type');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_customer_card')) {
            $schema->table('biz_customer_card', function (Blueprint $table) {
                if ($schema->hasColumn('biz_customer_card', 'card_config')) {
                    $table->dropColumn('card_config');
                }
            });
        }
    }
};
