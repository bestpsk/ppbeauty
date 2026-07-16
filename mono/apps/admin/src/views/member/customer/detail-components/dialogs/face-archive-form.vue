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

import { CustomerFaceArchiveService } from '#/api/member/customer-archive/face-archive';
import type { CustomerFaceArchiveRow } from '#/api/member/customer-archive/face-archive';

const props = defineProps<{
  /** 顾客ID */
  customerId: string;
  /** 是否显示 */
  modelValue: boolean;
  /** 初始数据（编辑时传入） */
  data?: CustomerFaceArchiveRow | null;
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

// 面部问题可选项（逗号分隔存储）
const faceProblemOptions = [
  { label: '痘痘', value: 'acne' },
  { label: '斑点', value: 'spots' },
  { label: '皱纹', value: 'wrinkles' },
  { label: '黑头', value: 'blackheads' },
  { label: '毛孔粗大', value: 'pores' },
  { label: '暗沉', value: 'dullness' },
  { label: '松弛', value: 'slackness' },
  { label: '敏感', value: 'sensitive' },
  { label: '红血丝', value: 'redness' },
];

// 眼部问题可选项（逗号分隔存储）
const eyeProblemOptions = [
  { label: '黑眼圈', value: 'dark_circle' },
  { label: '眼袋', value: 'eye_bag' },
  { label: '细纹', value: 'fine_lines' },
  { label: '鱼尾纹', value: 'crow_feet' },
  { label: '脂肪粒', value: 'milia' },
  { label: '眼皮下垂', value: 'ptosis' },
];

// 表单数据
const formData = reactive<CustomerFaceArchiveRow>({
  customer_id: '',
  skin_type: '',
  moisture_level: '',
  oil_level: '',
  elasticity: '',
  sensitivity: '',
  face_problems: '',
  face_problems_desc: '',
  eye_problems: '',
  eye_problems_desc: '',
  lip_condition: '',
  care_suggestion: '',
  taboo: '',
  photos: [],
  evaluator_name: '',
  evaluated_at: undefined,
});

// 多选值（拆分逗号字符串为数组）
const faceProblemsArr = ref<string[]>([]);
const eyeProblemsArr = ref<string[]>([]);

const initForm = () => {
  const data = props.data;
  if (data) {
    Object.assign(formData, data);
    // 删除虚拟字段，避免提交到后端
    delete (formData as any).created_date;
    delete (formData as any).updated_date;
    delete (formData as any).operator_id;
    faceProblemsArr.value = data.face_problems
      ? data.face_problems.split(',').filter(Boolean)
      : [];
    eyeProblemsArr.value = data.eye_problems
      ? data.eye_problems.split(',').filter(Boolean)
      : [];
  } else {
    // 清空表单
    Object.assign(formData, {
      customer_id: props.customerId,
      skin_type: '',
      moisture_level: '',
      oil_level: '',
      elasticity: '',
      sensitivity: '',
      face_problems: '',
      face_problems_desc: '',
      eye_problems: '',
      eye_problems_desc: '',
      lip_condition: '',
      care_suggestion: '',
      taboo: '',
      photos: [],
      evaluator_name: '',
      evaluated_at: undefined,
    });
    faceProblemsArr.value = [];
    eyeProblemsArr.value = [];
  }
};

const handleSave = async () => {
  if (!formData.customer_id) {
    return;
  }
  loading.value = true;
  try {
    // 数组转逗号分隔字符串
    formData.face_problems = faceProblemsArr.value.join(',');
    formData.eye_problems = eyeProblemsArr.value.join(',');
    // 清理虚拟字段，避免提交到后端
    const submitData = { ...formData };
    delete (submitData as any).created_date;
    delete (submitData as any).updated_date;
    delete (submitData as any).operator_id;
    await CustomerFaceArchiveService.save(submitData);
    emit('success');
    visible.value = false;
  } catch (e) {
    console.error('保存面部档案失败', e);
  } finally {
    loading.value = false;
  }
};
</script>

<template>
  <ElDialog
    v-model="visible"
    title="编辑面部档案"
    width="900px"
    :close-on-click-modal="false"
    destroy-on-close
  >
    <ElForm :model="formData" label-width="120px" label-position="right">
        <!-- 皮肤类型评估 -->
          <ElRow :gutter="16">
            <ElCol :span="8">
              <ElFormItem label="皮肤类型">
                <ElSelect v-model="formData.skin_type" placeholder="请选择" clearable>
                  <ElOption label="干性" value="dry" />
                  <ElOption label="油性" value="oily" />
                  <ElOption label="混合性" value="combination" />
                  <ElOption label="中性" value="normal" />
                  <ElOption label="敏感性" value="sensitive" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
            <ElCol :span="8">
              <ElFormItem label="水分程度">
                <ElSelect v-model="formData.moisture_level" placeholder="请选择" clearable>
                  <ElOption label="低" value="low" />
                  <ElOption label="中" value="medium" />
                  <ElOption label="高" value="high" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
            <ElCol :span="8">
              <ElFormItem label="油脂程度">
                <ElSelect v-model="formData.oil_level" placeholder="请选择" clearable>
                  <ElOption label="低" value="low" />
                  <ElOption label="中" value="medium" />
                  <ElOption label="高" value="high" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
            <ElCol :span="8">
              <ElFormItem label="弹性">
                <ElSelect v-model="formData.elasticity" placeholder="请选择" clearable>
                  <ElOption label="差" value="poor" />
                  <ElOption label="一般" value="normal" />
                  <ElOption label="好" value="good" />
                  <ElOption label="优" value="excellent" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
            <ElCol :span="8">
              <ElFormItem label="敏感程度">
                <ElSelect v-model="formData.sensitivity" placeholder="请选择" clearable>
                  <ElOption label="低" value="low" />
                  <ElOption label="中" value="medium" />
                  <ElOption label="高" value="high" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
          </ElRow>
        <!-- 面部问题 -->
          <ElFormItem label="面部问题">
            <ElCheckboxGroup v-model="faceProblemsArr">
              <ElCheckbox
                v-for="opt in faceProblemOptions"
                :key="opt.value"
                :value="opt.value"
              >
                {{ opt.label }}
              </ElCheckbox>
            </ElCheckboxGroup>
          </ElFormItem>
          <ElFormItem label="问题描述">
            <ElInput
              v-model="formData.face_problems_desc"
              type="textarea"
              :rows="3"
              placeholder="请描述面部问题"
            />
          </ElFormItem>
        <!-- 眼部状况 -->
          <ElFormItem label="眼部问题">
            <ElCheckboxGroup v-model="eyeProblemsArr">
              <ElCheckbox
                v-for="opt in eyeProblemOptions"
                :key="opt.value"
                :value="opt.value"
              >
                {{ opt.label }}
              </ElCheckbox>
            </ElCheckboxGroup>
          </ElFormItem>
          <ElFormItem label="问题描述">
            <ElInput
              v-model="formData.eye_problems_desc"
              type="textarea"
              :rows="3"
              placeholder="请描述眼部问题"
            />
          </ElFormItem>
        <!-- 护理建议 -->
          <ElRow :gutter="16">
            <ElCol :span="8">
              <ElFormItem label="唇部状况">
                <ElSelect v-model="formData.lip_condition" placeholder="请选择" clearable>
                  <ElOption label="正常" value="normal" />
                  <ElOption label="干燥" value="dry" />
                  <ElOption label="脱皮" value="peeling" />
                  <ElOption label="暗沉" value="dull" />
                </ElSelect>
              </ElFormItem>
            </ElCol>
            <ElCol :span="24">
              <ElFormItem label="护理建议">
                <ElInput
                  v-model="formData.care_suggestion"
                  type="textarea"
                  :rows="3"
                  placeholder="请输入护理建议"
                />
              </ElFormItem>
            </ElCol>
            <ElCol :span="24">
              <ElFormItem label="禁忌事项">
                <ElInput
                  v-model="formData.taboo"
                  type="textarea"
                  :rows="2"
                  placeholder="请输入禁忌事项"
                />
              </ElFormItem>
            </ElCol>
          </ElRow>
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
