<script setup lang="ts">
import { ref, watch } from 'vue';

import {
  ElButton,
  ElCard,
  ElDescriptions,
  ElDescriptionsItem,
  ElEmpty,
  ElTabPane,
  ElTabs,
  ElTag,
} from 'element-plus';

import { CustomerBodyArchiveService } from '#/api/member/customer-archive/body-archive';
import type { CustomerBodyArchiveRow } from '#/api/member/customer-archive/body-archive';
import { CustomerFaceArchiveService } from '#/api/member/customer-archive/face-archive';
import type { CustomerFaceArchiveRow } from '#/api/member/customer-archive/face-archive';

import BodyArchiveForm from './dialogs/body-archive-form.vue';
import FaceArchiveForm from './dialogs/face-archive-form.vue';

const props = defineProps<{
  customerId: string;
  customer: any;
}>();

const activeTab = ref<'body' | 'face'>('body');

// 体档案
const bodyArchive = ref<CustomerBodyArchiveRow | null>(null);
const bodyLoading = ref(false);
const bodyFormVisible = ref(false);

// 面部档案
const faceArchive = ref<CustomerFaceArchiveRow | null>(null);
const faceLoading = ref(false);
const faceFormVisible = ref(false);

// 身体问题映射
const bodyProblemMap: Record<string, string> = {
  neck_pain: '肩颈酸痛',
  back_pain: '腰背疼痛',
  joint: '关节问题',
  insomnia: '失眠',
  fatigue: '疲劳',
  endocrine: '内分泌失调',
  digestion: '消化问题',
};

const formatBodyProblems = (val?: string) => {
  if (!val) return [];
  return val.split(',').filter(Boolean);
};

// 面部问题映射
const faceProblemMap: Record<string, string> = {
  acne: '痘痘',
  spots: '斑点',
  wrinkles: '皱纹',
  blackheads: '黑头',
  pores: '毛孔粗大',
  dullness: '暗沉',
  slackness: '松弛',
  sensitive: '敏感',
  redness: '红血丝',
};

// 眼部问题映射
const eyeProblemMap: Record<string, string> = {
  dark_circle: '黑眼圈',
  eye_bag: '眼袋',
  fine_lines: '细纹',
  crow_feet: '鱼尾纹',
  milia: '脂肪粒',
  ptosis: '眼皮下垂',
};

// 体型映射
const bodyShapeMap: Record<string, string> = {
  thin: '偏瘦',
  standard: '标准',
  overweight: '偏胖',
  obese: '肥胖',
};

// 健康状态映射
const healthStatusMap: Record<string, string> = {
  good: '良好',
  normal: '一般',
  poor: '较差',
};

// 皮肤类型映射
const skinTypeMap: Record<string, string> = {
  dry: '干性',
  oily: '油性',
  combination: '混合性',
  normal: '中性',
  sensitive: '敏感性',
};

// 程度映射
const levelMap: Record<string, string> = {
  low: '低',
  medium: '中',
  high: '高',
};

// 弹性映射
const elasticityMap: Record<string, string> = {
  poor: '差',
  normal: '一般',
  good: '好',
  excellent: '优',
};

// 唇部状况映射
const lipConditionMap: Record<string, string> = {
  normal: '正常',
  dry: '干燥',
  peeling: '脱皮',
  dull: '暗沉',
};

const loadBodyArchive = async () => {
  if (!props.customerId) return;
  bodyLoading.value = true;
  try {
    const res: any = await CustomerBodyArchiveService.getByCustomer(props.customerId);
    bodyArchive.value = res?.data ?? res ?? null;
  } catch (e) {
    console.error('加载体档案失败', e);
    bodyArchive.value = null;
  } finally {
    bodyLoading.value = false;
  }
};

const loadFaceArchive = async () => {
  if (!props.customerId) return;
  faceLoading.value = true;
  try {
    const res: any = await CustomerFaceArchiveService.getByCustomer(props.customerId);
    faceArchive.value = res?.data ?? res ?? null;
  } catch (e) {
    console.error('加载面部档案失败', e);
    faceArchive.value = null;
  } finally {
    faceLoading.value = false;
  }
};

const handleEditBody = () => {
  bodyFormVisible.value = true;
};

const handleEditFace = () => {
  faceFormVisible.value = true;
};

const onBodySaved = async () => {
  await loadBodyArchive();
};

const onFaceSaved = async () => {
  await loadFaceArchive();
};

watch(() => props.customerId, loadBodyArchive, { immediate: true });
watch(() => props.customerId, loadFaceArchive, { immediate: true });
</script>

<template>
  <div>
    <ElTabs v-model="activeTab">
      <!-- 身体档案 -->
      <ElTabPane label="身体档案" name="body">
        <div v-loading="bodyLoading">
          <ElCard v-if="bodyArchive" shadow="never">
            <template #header>
              <div class="flex items-center justify-between">
                <span>身体档案</span>
                <ElButton type="primary" size="small" @click="handleEditBody">编辑</ElButton>
              </div>
            </template>

            <!-- 基本体征 -->
            <div class="mb-4">
              <div class="sub-section-title">基本体征</div>
              <ElDescriptions :column="3" border :label-width="120">
                <ElDescriptionsItem label="身高">
                  {{ bodyArchive.height ? `${bodyArchive.height} cm` : '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="体重">
                  {{ bodyArchive.weight ? `${bodyArchive.weight} kg` : '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="体型">
                  <ElTag v-if="bodyArchive.body_shape" type="info">
                    {{ bodyShapeMap[bodyArchive.body_shape] || bodyArchive.body_shape }}
                  </ElTag>
                  <span v-else>-</span>
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>

            <!-- 健康状况 -->
            <div class="mb-4">
              <div class="sub-section-title">健康状况</div>
              <ElDescriptions :column="2" border :label-width="120">
                <ElDescriptionsItem label="健康状态">
                  <ElTag v-if="bodyArchive.health_status" :type="bodyArchive.health_status === 'good' ? 'success' : bodyArchive.health_status === 'poor' ? 'danger' : 'warning'">
                    {{ healthStatusMap[bodyArchive.health_status] || bodyArchive.health_status }}
                  </ElTag>
                  <span v-else>-</span>
                </ElDescriptionsItem>
                <ElDescriptionsItem label="过敏史">
                  {{ bodyArchive.allergy_history || '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="病史" :span="2">
                  {{ bodyArchive.medical_history || '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="用药情况" :span="2">
                  {{ bodyArchive.medication || '-' }}
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>

            <!-- 身体问题 -->
            <div class="mb-4">
              <div class="sub-section-title">身体问题</div>
              <div class="mb-2 flex flex-wrap gap-2">
                <ElTag
                  v-for="problem in formatBodyProblems(bodyArchive.body_problems)"
                  :key="problem"
                  type="warning"
                >
                  {{ bodyProblemMap[problem] || problem }}
                </ElTag>
                <span v-if="!formatBodyProblems(bodyArchive.body_problems).length">-</span>
              </div>
              <ElDescriptions v-if="bodyArchive.body_problems_desc" :column="1" border :label-width="120">
                <ElDescriptionsItem label="问题描述">
                  {{ bodyArchive.body_problems_desc }}
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>

            <!-- 局部状况评估 -->
            <div class="mb-4">
              <div class="sub-section-title">局部状况评估</div>
              <ElDescriptions :column="1" border :label-width="120">
                <ElDescriptionsItem label="颈部状况">
                  {{ bodyArchive.neck_condition || '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="肩部状况">
                  {{ bodyArchive.shoulder_condition || '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="背部状况">
                  {{ bodyArchive.back_condition || '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="腰部状况">
                  {{ bodyArchive.waist_condition || '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="腿部状况">
                  {{ bodyArchive.leg_condition || '-' }}
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>

            <!-- 理疗信息 -->
            <div class="mb-4">
              <div class="sub-section-title">理疗信息</div>
              <ElDescriptions :column="1" border :label-width="120">
                <ElDescriptionsItem label="理疗史">
                  {{ bodyArchive.therapy_history || '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="理疗禁忌">
                  {{ bodyArchive.therapy_taboo || '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="护理建议">
                  {{ bodyArchive.care_suggestion || '-' }}
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>

            <!-- 评估信息 -->
            <div>
              <div class="sub-section-title">评估信息</div>
              <ElDescriptions :column="2" border :label-width="120">
                <ElDescriptionsItem label="评估人">
                  {{ bodyArchive.evaluator_name || '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="评估时间">
                  {{ bodyArchive.evaluated_at ? new Date(bodyArchive.evaluated_at * 1000).toLocaleString('zh-CN', { hour12: false }) : '-' }}
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>
          </ElCard>

          <ElEmpty v-else description="暂无身体档案">
            <ElButton type="primary" @click="handleEditBody">创建身体档案</ElButton>
          </ElEmpty>
        </div>
      </ElTabPane>

      <!-- 面部档案 -->
      <ElTabPane label="面部档案" name="face">
        <div v-loading="faceLoading">
          <ElCard v-if="faceArchive" shadow="never">
            <template #header>
              <div class="flex items-center justify-between">
                <span>面部档案</span>
                <ElButton type="primary" size="small" @click="handleEditFace">编辑</ElButton>
              </div>
            </template>

            <!-- 皮肤类型评估 -->
            <div class="mb-4">
              <div class="sub-section-title">皮肤类型评估</div>
              <ElDescriptions :column="3" border :label-width="120">
                <ElDescriptionsItem label="皮肤类型">
                  <ElTag v-if="faceArchive.skin_type" :type="faceArchive.skin_type === 'sensitive' ? 'danger' : faceArchive.skin_type === 'oily' ? 'warning' : 'success'">
                    {{ skinTypeMap[faceArchive.skin_type] || faceArchive.skin_type }}
                  </ElTag>
                  <span v-else>-</span>
                </ElDescriptionsItem>
                <ElDescriptionsItem label="水分程度">
                  <ElTag v-if="faceArchive.moisture_level" :type="faceArchive.moisture_level === 'low' ? 'danger' : 'info'">
                    {{ levelMap[faceArchive.moisture_level] || faceArchive.moisture_level }}
                  </ElTag>
                  <span v-else>-</span>
                </ElDescriptionsItem>
                <ElDescriptionsItem label="油脂程度">
                  <ElTag v-if="faceArchive.oil_level" :type="faceArchive.oil_level === 'high' ? 'warning' : 'info'">
                    {{ levelMap[faceArchive.oil_level] || faceArchive.oil_level }}
                  </ElTag>
                  <span v-else>-</span>
                </ElDescriptionsItem>
                <ElDescriptionsItem label="弹性">
                  <ElTag v-if="faceArchive.elasticity" :type="faceArchive.elasticity === 'poor' ? 'danger' : faceArchive.elasticity === 'excellent' ? 'success' : 'info'">
                    {{ elasticityMap[faceArchive.elasticity] || faceArchive.elasticity }}
                  </ElTag>
                  <span v-else>-</span>
                </ElDescriptionsItem>
                <ElDescriptionsItem label="敏感程度">
                  <ElTag v-if="faceArchive.sensitivity" :type="faceArchive.sensitivity === 'high' ? 'danger' : 'warning'">
                    {{ levelMap[faceArchive.sensitivity] || faceArchive.sensitivity }}
                  </ElTag>
                  <span v-else>-</span>
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>

            <!-- 面部问题 -->
            <div class="mb-4">
              <div class="sub-section-title">面部问题</div>
              <div class="mb-2 flex flex-wrap gap-2">
                <ElTag
                  v-for="problem in formatBodyProblems(faceArchive.face_problems)"
                  :key="problem"
                  type="warning"
                >
                  {{ faceProblemMap[problem] || problem }}
                </ElTag>
                <span v-if="!formatBodyProblems(faceArchive.face_problems).length">-</span>
              </div>
              <ElDescriptions v-if="faceArchive.face_problems_desc" :column="1" border :label-width="120">
                <ElDescriptionsItem label="问题描述">
                  {{ faceArchive.face_problems_desc }}
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>

            <!-- 眼部状况 -->
            <div class="mb-4">
              <div class="sub-section-title">眼部状况</div>
              <div class="mb-2 flex flex-wrap gap-2">
                <ElTag
                  v-for="problem in formatBodyProblems(faceArchive.eye_problems)"
                  :key="problem"
                  type="info"
                >
                  {{ eyeProblemMap[problem] || problem }}
                </ElTag>
                <span v-if="!formatBodyProblems(faceArchive.eye_problems).length">-</span>
              </div>
              <ElDescriptions v-if="faceArchive.eye_problems_desc" :column="1" border :label-width="120">
                <ElDescriptionsItem label="问题描述">
                  {{ faceArchive.eye_problems_desc }}
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>

            <!-- 护理建议 -->
            <div class="mb-4">
              <div class="sub-section-title">护理建议</div>
              <ElDescriptions :column="1" border :label-width="120">
                <ElDescriptionsItem label="唇部状况">
                  <ElTag v-if="faceArchive.lip_condition" type="info">
                    {{ lipConditionMap[faceArchive.lip_condition] || faceArchive.lip_condition }}
                  </ElTag>
                  <span v-else>-</span>
                </ElDescriptionsItem>
                <ElDescriptionsItem label="护理建议">
                  {{ faceArchive.care_suggestion || '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="禁忌事项">
                  {{ faceArchive.taboo || '-' }}
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>

            <!-- 评估信息 -->
            <div>
              <div class="sub-section-title">评估信息</div>
              <ElDescriptions :column="2" border :label-width="120">
                <ElDescriptionsItem label="评估人">
                  {{ faceArchive.evaluator_name || '-' }}
                </ElDescriptionsItem>
                <ElDescriptionsItem label="评估时间">
                  {{ faceArchive.evaluated_at ? new Date(faceArchive.evaluated_at * 1000).toLocaleString('zh-CN', { hour12: false }) : '-' }}
                </ElDescriptionsItem>
              </ElDescriptions>
            </div>
          </ElCard>

          <ElEmpty v-else description="暂无面部档案">
            <ElButton type="primary" @click="handleEditFace">创建面部档案</ElButton>
          </ElEmpty>
        </div>
      </ElTabPane>
    </ElTabs>

    <!-- 体档案编辑对话框 -->
    <BodyArchiveForm
      v-model="bodyFormVisible"
      :customer-id="props.customerId"
      :data="bodyArchive"
      @success="onBodySaved"
    />

    <!-- 面部档案编辑对话框 -->
    <FaceArchiveForm
      v-model="faceFormVisible"
      :customer-id="props.customerId"
      :data="faceArchive"
      @success="onFaceSaved"
    />
  </div>
</template>

<style scoped>
.sub-section-title {
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-secondary);
  margin-bottom: 10px;
  padding-left: 10px;
  position: relative;
}

.sub-section-title::before {
  content: '';
  position: absolute;
  left: 0;
  top: 50%;
  transform: translateY(-50%);
  width: 3px;
  height: 12px;
  background: var(--el-color-info);
  border-radius: 2px;
}

:deep(.el-card__header) {
  font-weight: 600;
}

/* 统一档案页各分组的表头宽度，剩余空间留给内容 */
:deep(.el-descriptions__table) {
  table-layout: fixed;
  width: 100%;
}

:deep(.el-descriptions__label) {
  width: 120px;
  min-width: 120px;
  max-width: 120px;
}

:deep(.el-descriptions__content) {
  word-break: break-all;
}
</style>
