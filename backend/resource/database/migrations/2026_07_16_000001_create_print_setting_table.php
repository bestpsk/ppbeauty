<?php

/**
 * 创建小票打印设置表
 *
 * 按消费场景（cash/open_card/recharge/card_consume/repay）配置小票打印字段：
 * - 每条记录对应一个字段在某消费场景下的启用状态
 * - text_value 用于存储欢迎语等文本类内容
 * - 同一租户+门店下，同一消费场景+字段key 唯一
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_print_setting')) {
            $schema->create('biz_print_setting', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('主键(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('store_id')->nullable()->comment('门店ID');
                $table->string('consume_type', 30)->comment('消费场景:cash/open_card/recharge/card_consume/repay');
                $table->string('setting_key', 50)->comment('字段key:如 order_no/customer_name');
                $table->tinyInteger('setting_value')->default(1)->comment('是否启用:0否 1是');
                $table->text('text_value')->nullable()->comment('文本类内容(如欢迎语)');
                $table->bigInteger('created_by')->nullable()->comment('创建人');
                $table->bigInteger('updated_by')->nullable()->comment('更新人');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');

                $table->unique(['tenant_id', 'store_id', 'consume_type', 'setting_key'], 'uk_tenant_store_consume_key');
                $table->index(['tenant_id', 'store_id', 'consume_type'], 'idx_tenant_store_consume');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_print_setting')) {
            $schema->dropIfExists('biz_print_setting');
        }
    }
};
