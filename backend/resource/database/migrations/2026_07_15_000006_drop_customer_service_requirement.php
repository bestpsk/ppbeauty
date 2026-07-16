<?php

/**
 * 删除 biz_customer.service_requirement 字段
 *
 * 服务需求字段已从表单和模型中移除，此处删除数据库字段。
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if ($schema->hasColumn('biz_customer', 'service_requirement')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->dropColumn('service_requirement');
            });
        }
    }

    public function down(Builder $schema): void
    {
        if (!$schema->hasColumn('biz_customer', 'service_requirement')) {
            $schema->table('biz_customer', function (Blueprint $table) {
                $table->string('service_requirement', 500)->nullable()->comment('服务要求');
            });
        }
    }
};
