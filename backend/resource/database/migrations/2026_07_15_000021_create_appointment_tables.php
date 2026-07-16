<?php

/**
 * 创建预约管理相关表
 *
 * 包含 4 张表：
 * - biz_cashier_appointment：预约主表
 * - biz_cashier_appointment_employee_config：员工预约配置
 * - biz_cashier_appointment_room_config：房间预约配置
 * - biz_cashier_appointment_log：预约操作日志
 */

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return new class {

    public function up(Builder $schema): void
    {
        // 预约主表
        if (!$schema->hasTable('biz_cashier_appointment')) {
            $schema->create('biz_cashier_appointment', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('预约ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->unsignedBigInteger('store_id')->nullable()->comment('门店ID');
                $table->string('appointment_no', 32)->nullable()->comment('预约编号');
                $table->string('customer_id', 64)->nullable()->comment('顾客ID');
                $table->string('customer_name', 64)->nullable()->comment('顾客姓名');
                $table->string('customer_phone', 20)->nullable()->comment('顾客电话');
                $table->string('employee_ids', 500)->nullable()->comment('员工ID列表(逗号分隔)');
                $table->string('employee_names', 500)->nullable()->comment('员工姓名列表(逗号分隔)');
                $table->string('room_id', 64)->nullable()->comment('房间ID');
                $table->string('room_name', 64)->nullable()->comment('房间名称');
                $table->string('department_id', 64)->nullable()->comment('部门ID');
                $table->date('appointment_date')->nullable()->comment('预约日期');
                $table->string('start_time', 10)->nullable()->comment('开始时间 如09:30');
                $table->string('end_time', 10)->nullable()->comment('结束时间');
                $table->string('status', 20)->default('pending')->comment('状态:pending/checked_in/in_service/completed/cancelled');
                $table->bigInteger('checkin_time')->nullable()->comment('签到时间(Unix时间戳)');
                $table->bigInteger('service_start_time')->nullable()->comment('服务开始时间(Unix时间戳)');
                $table->bigInteger('service_end_time')->nullable()->comment('服务结束时间(Unix时间戳)');
                $table->string('project_ids', 500)->nullable()->comment('项目ID列表(JSON)');
                $table->string('remark', 500)->nullable()->comment('备注');
                $table->string('creator_id', 64)->nullable()->comment('创建人ID');
                $table->string('creator_name', 50)->nullable()->comment('创建人姓名');
                $table->bigInteger('created_by')->nullable()->comment('创建人');
                $table->bigInteger('updated_by')->nullable()->comment('更新人');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');
                $table->bigInteger('deleted_at')->nullable()->comment('删除时间');

                $table->index(['tenant_id', 'store_id'], 'idx_tenant_store');
                $table->index('appointment_date', 'idx_appointment_date');
                $table->index('customer_id', 'idx_customer');
                $table->index('status', 'idx_status');
            });
        }

        // 员工预约配置表
        if (!$schema->hasTable('biz_cashier_appointment_employee_config')) {
            $schema->create('biz_cashier_appointment_employee_config', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('配置ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->string('employee_id', 64)->nullable()->comment('员工ID');
                $table->integer('max_appointments_per_day')->default(20)->comment('每日最大预约数');
                $table->string('work_start_time', 5)->default('09:00')->comment('上班开始时间');
                $table->string('work_end_time', 5)->default('21:00')->comment('下班结束时间');
                $table->string('rest_start_time', 5)->nullable()->comment('休息开始时间');
                $table->string('rest_end_time', 5)->nullable()->comment('休息结束时间');
                $table->string('work_days', 20)->default('1,2,3,4,5,6,7')->comment('工作日(逗号分隔)');
                $table->text('holiday_dates')->nullable()->comment('休假日期(逗号分隔)');
                $table->tinyInteger('is_appointmentable')->default(1)->comment('是否可预约:0=不可,1=可');
                $table->string('remark', 500)->nullable()->comment('备注');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');

                $table->index('employee_id', 'idx_employee');
                $table->index(['tenant_id', 'employee_id'], 'idx_tenant_employee');
            });
        }

        // 房间预约配置表
        if (!$schema->hasTable('biz_cashier_appointment_room_config')) {
            $schema->create('biz_cashier_appointment_room_config', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('配置ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->string('room_id', 64)->nullable()->comment('房间ID');
                $table->integer('max_occupancy')->default(1)->comment('最大容纳人数');
                $table->string('available_start_time', 5)->default('09:00')->comment('可用开始时间');
                $table->string('available_end_time', 5)->default('21:00')->comment('可用结束时间');
                $table->tinyInteger('is_available')->default(1)->comment('是否可用:0=不可,1=可');
                $table->string('remark', 500)->nullable()->comment('备注');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');
                $table->bigInteger('updated_at')->nullable()->comment('更新时间');

                $table->index('room_id', 'idx_room');
                $table->index(['tenant_id', 'room_id'], 'idx_tenant_room');
            });
        }

        // 预约操作日志表
        if (!$schema->hasTable('biz_cashier_appointment_log')) {
            $schema->create('biz_cashier_appointment_log', function (Blueprint $table) {
                $table->bigInteger('id')->primary()->comment('日志ID(雪花ID)');
                $table->unsignedBigInteger('tenant_id')->nullable()->comment('租户ID');
                $table->string('appointment_id', 64)->nullable()->comment('预约ID');
                $table->string('appointment_no', 32)->nullable()->comment('预约编号');
                $table->string('operation_type', 20)->nullable()->comment('操作类型:create/update/delete/status_change');
                $table->text('before_data')->nullable()->comment('变更前数据(JSON)');
                $table->text('after_data')->nullable()->comment('变更后数据(JSON)');
                $table->string('change_fields', 500)->nullable()->comment('变更字段');
                $table->string('operator_id', 64)->nullable()->comment('操作人ID');
                $table->string('operator_name', 50)->nullable()->comment('操作人姓名');
                $table->bigInteger('created_at')->nullable()->comment('创建时间');

                $table->index('appointment_id', 'idx_appointment');
                $table->index(['tenant_id', 'created_at'], 'idx_tenant_created');
            });
        }
    }

    public function down(Builder $schema): void
    {
        $schema->dropIfExists('biz_cashier_appointment_log');
        $schema->dropIfExists('biz_cashier_appointment_room_config');
        $schema->dropIfExists('biz_cashier_appointment_employee_config');
        $schema->dropIfExists('biz_cashier_appointment');
    }
};
