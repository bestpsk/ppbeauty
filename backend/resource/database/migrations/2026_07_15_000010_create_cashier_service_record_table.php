<?php

/**
 * 创建收银服务记录表
 *
 * 支撑前台收银「服务进度」筛选功能：
 * - 记录每位顾客的服务进度（已预约/已签到/服务中/已完成/已取消/退单/挂单）
 * - 服务收银列表 Tab 按进度筛选展示
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        if (!$schema->hasTable('biz_cashier_service_record')) {
            $schema->create('biz_cashier_service_record', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('服务记录ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('store_id')->nullable()->comment('门店ID');
                $table->unsignedBigInteger('department_id')->nullable()->comment('营业部门ID');
                $table->string('customer_id', 64)->nullable()->comment('顾客ID');
                $table->string('customer_name', 64)->nullable()->comment('顾客姓名');
                $table->string('customer_phone', 20)->nullable()->comment('顾客电话');
                $table->bigInteger('appointment_time')->nullable()->comment('预约时间(Unix)');
                $table->bigInteger('checkin_time')->nullable()->comment('签到时间(Unix)');
                $table->bigInteger('service_start_time')->nullable()->comment('服务开始时间(Unix)');
                $table->bigInteger('service_end_time')->nullable()->comment('服务结束时间(Unix)');
                $table->string('room_id', 64)->nullable()->comment('房间ID');
                $table->string('room_name', 64)->nullable()->comment('房间名称');
                $table->json('beautician_ids')->nullable()->comment('服务人ID列表 JSON');
                $table->json('beautician_names')->nullable()->comment('服务人姓名列表 JSON');
                $table->string('service_progress', 20)->default('已预约')->comment('服务进度:已预约/已签到/服务中/已完成/已取消/退单/挂单');
                $table->unsignedBigInteger('order_id')->nullable()->comment('关联订单ID(提交订单后回填)');
                $table->unsignedBigInteger('pending_id')->nullable()->comment('关联挂单ID');
                $table->string('remark', 500)->nullable()->comment('备注');
                $table->unsignedBigInteger('creator_id')->nullable()->comment('创建人ID');
                $table->string('creator_name', 50)->nullable()->comment('创建人姓名');
                $table->bigInteger('created_by')->nullable()->comment('创建人');
                $table->bigInteger('updated_by')->nullable()->comment('更新人');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');

                $table->index(['tenant_id', 'store_id'], 'idx_tenant_store');
                $table->index('customer_id', 'idx_customer');
                $table->index('service_progress', 'idx_progress');
                $table->index('department_id', 'idx_department');
            });
        }
    }

    public function down(Builder $schema): void
    {
        $schema->dropIfExists('biz_cashier_service_record');
    }
};
