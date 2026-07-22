<?php

/**
 * 修改 biz_customer_card.def_id 为 nullable
 *
 * 支持自由组卡功能:自由组卡不关联卡种定义时 def_id 为 null
 * 勾选"保存为卡种定义"后,回写 def_id 指向新创建的卡种定义
 *
 * 变更: def_id 从 NOT NULL 改为 nullable
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if ($schema->hasTable('biz_customer_card')) {
            $schema->table('biz_customer_card', function (Blueprint $table) {
                $table->bigInteger('def_id')->nullable()->comment('卡种定义ID(自由组卡时为null)')->change();
            });
        }
    }

    public function down(Builder $schema): void
    {
        if ($schema->hasTable('biz_customer_card')) {
            $schema->table('biz_customer_card', function (Blueprint $table) {
                $table->bigInteger('def_id')->comment('卡种定义ID')->change();
            });
        }
    }
};
