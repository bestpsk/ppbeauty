<script setup lang="ts">
import { reactive, ref, watch } from 'vue';

import {
  ElButton,
  ElCheckbox,
  ElCheckboxGroup,
  ElCol,
  ElDatePicker,
  ElDialog,
  ElForm,
  ElFormItem,
  ElInput,
  ElInputNumber,
  ElOption,
  ElRow,
  ElSelect,
} from 'element-plus';

import { CustomerBodyArchiveService } from '#/api/member/customer-archive/body-archive';
import type { CustomerBodyArchiveRow } from '#/api/member/customer-archive/body-archive';

const props = defineProps<{
  /** 顾客ID */
  customerId: string;
  /** 是否显示 */
  modelValue: boolean;
  /** 初始数据（编辑时传入） */
  data?: CustomerBodyArchiveRow | null;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', v: boolean): void;
  (e: 'success'): void;
}>();

const visible = ref(props.modelValue);
watch(
  () => props.modelValue,
  (v) => {
    visible.value = v;
    if (v) initForm();
  },
);
watch(visible, (v) => emit('update:modelValue', v));

const loading = ref(false);

// 身体问题可选项（逗号分隔存储）
const bodyProblemOptions = [
  { label: '肩颈酸痛', value: 'neck_pain' },
  { label: '腰背疼痛', value: 'back_pain' },
  { label: '关节问题', value: 'joint' },
  { label: '失眠', value: 'insomnia' },
  { label: '疲劳', value: 'fatigue' },
  { label: '内分泌失调', value: 'endocrine' },
  { label: '消化问题', value: 'digestion' },
];

// 表单数据
const formData = reactive<CustomerBodyArchiveRow>({
  customer_id: '',
  height: undefined,
  weight: undefined,
  body_shape: '',
  health_status: '',
  allergy_history: '',
  medical_history: '',
  medication: '',
  body_problems: '',
  body_problems_desc: '',
  neck_condition: '',
  shoulder_condition: '',
  back_condition: '',
  waist_condition: '',
  leg_condition: '',
  therapy_history: '',
  therapy_taboo: '',
  care_suggestion: '',
  evaluator_name: '',
  evaluated_at: undefined,
});

// 多选值（拆分逗号字符串为数组）
const bodyProblemsArr = ref<string[]>([]);

const initForm = () => {
  const data = props.data;
  if (data) {
    Object.assign(formData, data);
    // 删除虚拟字段，避免提交到后端
    delete (formData as any).created_date;
    delete (formData as any).updated_date;
    delete (formData as any).operator_id;
    bodyProblemsArr.value = data.body_problems
      ? data.body_problems.split(',').filter(Boolean)
      : [];
  } else {
    // 清空表单
    Object.assign(formData, {
      customer_id: props.customerId,
      height: undefined,
      weight: undefined,
      body_shape: '',
      health_status: '',
      allergy_history: '',
      medical_history: '',
      medication: '',
      body_problems: '',
      body_problems_desc: '',
      neck_condition: '',
      shoulder_condition: '',
      back_condition: '',
      waist_condition: '',
      leg_condition: '',
      therapy_history: '',
      therapy_taboo: '',
      care_suggestion: '',
      evaluator_name: '',
      evaluated_at: undefined,
    });
    bodyProblemsArr.value = [];
  }
};

const handleSave = async () => {
  if (!formData.customer_id) {
    return;
  }
  loading.value = true;
  try {
    // 数组转逗号分隔字符串
    formData.body_problems = bodyProblemsArr.value.join(',');
    // 清理虚拟字段，避免提交到后端
    const submitData = { ...formData };
    delete (submitData as any).created_date;
    delete (submitData as any).updated_date;
    delete (submitData as any).operator_id;
    await CustomerBodyArchiveService.save(submitData);
    emit('success');
    visible.value = false;
  } catch (e) {
    console.error('保存体档案失败', e);
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <ElDialog
    v-model="visible"
    title="编辑体档案"
    width="900px"
    :close-on-click-modal="false"
    destroy-on-close
  >
    <ElForm :model="formData" label-width="120px" label-position="right">
        <!-- 基本体征 -->
          <ElRow :gutter="16">
            <ElCol :span="8">
              <ElFormItem label="身高(cm)">
                <ElInputNumber
                  v-model="formData.height"
                  :min="0"
                  :max="300"
                  :precision="2"
                  :controls="false"
                  class="!w-full"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="8">
              <ElFormItem label="体重(kg)">
                <ElInputNumber
                  v-model="formData.weight"
                  :min="0"
                  :max="500"
                  :precision="2"
                  :controls="false"
                  class="!w-full"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="8">
              <ElFormItem label="体型">
                <ElSelect v-model="formData.body_shape" placeholder="请选择" clearable>
                  <ElOption label="偏瘦" value="thin" />
                  <ElOption label="标准" value="standard" />
                  <ElOption label="偏胖" value="overweight" />
                  <ElOption label="肥胖" value="obese" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
          </ElRow>
        <!-- 健康状况 -->
          <ElRow :gutter="16">
            <ElCol :span="8">
              <ElFormItem label="健康状态">
                <ElSelect v-model="formData.health_status" placeholder="请选择" clearable>
                  <ElOption label="良好" value="good" />
                  <ElOption label="一般" value="normal" />
                  <ElOption label="较差" value="poor" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
            <ElCol :span="16">
              <ElFormItem label="过敏史">
                <ElInput v-model="formData.allergy_history" placeholder="请输入过敏史" />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="病史">
                <ElInput
                  v-model="formData.medical_history"
                  type="textarea"
                  :rows="2"
                  placeholder="请输入病史"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="用药情况">
                <ElInput
                  v-model="formData.medication"
                  type="textarea"
                  :rows="2"
                  placeholder="请输入用药情况"
                />
              </ElFormItem>
            </ElCol>
          </ElRow>
        <!-- 身体问题 -->
          <ElFormItem label="身体问题">
            <ElCheckboxGroup v-model="bodyProblemsArr">
              <ElCheckbox
                v-for="opt in bodyProblemOptions"
                :key="opt.value"
                :value="opt.value"
              >
                {{ opt.label }}
              </ElCheckbox>
            </ElCheckboxGroup>
          </ElFormItem>
          <ElFormItem label="问题描述">
            <ElInput
              v-model="formData.body_problems_desc"
              type="textarea"
              :rows="3"
              placeholder="请描述身体问题"
            />
          </ElFormItem>
        <!-- 局部状况评估 -->
          <ElRow :gutter="16">
            <ElCol :span="12">
              <ElFormItem label="颈部状况">
                <ElInput
                  v-model="formData.neck_condition"
                  type="textarea"
                  :rows="2"
                  placeholder="请输入颈部状况"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="肩部状况">
                <ElInput
                  v-model="formData.shoulder_condition"
                  type="textarea"
                  :rows="2"
                  placeholder="请输入肩部状况"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="背部状况">
                <ElInput
                  v-model="formData.back_condition"
                  type="textarea"
                  :rows="2"
                  placeholder="请输入背部状况"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="腰部状况">
                <ElInput
                  v-model="formData.waist_condition"
                  type="textarea"
                  :rows="2"
                  placeholder="请输入腰部状况"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="腿部状况">
                <ElInput
                  v-model="formData.leg_condition"
                  type="textarea"
                  :rows="2"
                  placeholder="请输入腿部状况"
                />
              </ElFormItem>
            </ElCol>
          </ElRow>
        <!-- 理疗信息 -->
          <ElFormItem label="理疗史">
            <ElInput
              v-model="formData.therapy_history"
              type="textarea"
              :rows="2"
              placeholder="请输入理疗史"
            />
          </ElFormItem>
          <ElFormItem label="理疗禁忌">
            <ElInput
              v-model="formData.therapy_taboo"
              type="textarea"
              :rows="2"
              placeholder="请输入理疗禁忌"
            />
          </ElFormItem>
          <ElFormItem label="护理建议">
            <ElInput
              v-model="formData.care_suggestion"
              type="textarea"
              :rows="3"
              placeholder="请输入护理建议"
            />
          </ElFormItem>
        <!-- 评估信息 -->
          <ElRow :gutter="16">
            <ElCol :span="12">
              <ElFormItem label="评估人">
                <ElInput v-model="formData.evaluator_name" placeholder="请输入评估人姓名" />
              </ElFormItem>
            </ElCol>
            <ElCol :span="12">
              <ElFormItem label="评估时间">
                <ElDatePicker
                  v-model="formData.evaluated_at"
                  type="datetime"
                  placeholder="请选择评估时间"
                  value-format="X"
                  class="!w-full"
                />
              </ElFormItem>
            </ElCol>
          </ElRow>
    </ElForm>

    <template #footer>
      <ElButton @click="visible = false">取消</ElButton>
      <ElButton type="primary" :loading="loading" @click="handleSave">保存</ElButton>
    </template>
  </ElDialog>
</template>

<style scoped>
:deep(.el-input-number) {
  width: 100%;
}
</style>
