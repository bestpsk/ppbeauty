<script setup lang="ts">
import { computed, ref, watch } from 'vue';

import {
  ElAvatar,
  ElButton,
  ElDialog,
  ElEmpty,
  ElInput,
  ElRadioButton,
  ElRadioGroup,
} from 'element-plus';

import { Check } from 'lucide-vue-next';

import { requestClient } from '#/api/request';

/**
 * 公共员工选择器组件（卡片式设计）
 *
 * 用法：
 * <EmployeeSelectorDialog
 *   v-model:visible="visible"
 *   title="选择服务人"
 *   :employees="allEmployees"
 *   :departments="allDepartments"
 *   :selected-ids="selectedIds"
 *   @confirm="onConfirm"
 * />
 */
const props = withDefaults(
  defineProps<{
    visible: boolean;
    title?: string;
    employees?: any[];
    departments?: any[];
    selectedIds?: string[];
    multiple?: boolean;
  }>(),
  {
    title: '选择员工',
    employees: () => [],
    departments: () => [],
    selectedIds: () => [],
    multiple: true,
  },
);

const emit = defineEmits<{
  (e: 'update:visible', val: boolean): void;
  (e: 'confirm', ids: string[]): void;
}>();

// 内部状态
const tempIds = ref<string[]>([]);
const keyword = ref('');
const deptFilter = ref<string>('all');
const innerEmployees = ref<any[]>([]);
const innerDepartments = ref<any[]>([]);

// 实际使用的员工/部门列表（props 优先，否则用内部加载的）
const effectiveEmployees = computed(() => {
  if (props.employees && props.employees.length > 0) return props.employees;
  return innerEmployees.value;
});

const effectiveDepartments = computed(() => {
  if (props.departments && props.departments.length > 0) return props.departments;
  return innerDepartments.value;
});

// 按职位分组的员工列表（带过滤）
const groupedEmployees = computed(() => {
  const groups: Record<string, any[]> = {};
  let list = effectiveEmployees.value;

  // 部门过滤
  if (deptFilter.value !== 'all' && deptFilter.value.startsWith('dept_')) {
    const deptId = deptFilter.value.replace('dept_', '');
    list = list.filter(
      (emp: any) =>
        String(emp.dept_id) === String(deptId) ||
        String(emp.departmentId) === String(deptId) ||
        (Array.isArray(emp.depts) && emp.depts.some((d: any) => String(d.id) === String(deptId))),
    );
  }

  // 关键字搜索
  if (keyword.value) {
    const kw = keyword.value.toLowerCase();
    list = list.filter((emp: any) => {
      const name = emp.real_name || emp.name || '';
      return name.toLowerCase().includes(kw);
    });
  }

  // 按职位分组
  list.forEach((emp: any) => {
    const positionName =
      emp.positionName ||
      emp.post_name ||
      emp.main_post_name ||
      emp.posts?.[0]?.name ||
      '未分配职位';
    if (!groups[positionName]) groups[positionName] = [];
    groups[positionName].push(emp);
  });

  return groups;
});

// 切换选中
const toggle = (id: any) => {
  const idStr = String(id);
  if (!props.multiple) {
    // 单选模式：直接选中并确认
    tempIds.value = [idStr];
    handleConfirm();
    return;
  }
  const idx = tempIds.value.indexOf(idStr);
  if (idx > -1) {
    tempIds.value.splice(idx, 1);
  } else {
    tempIds.value.push(idStr);
  }
};

const handleConfirm = () => {
  emit('confirm', [...tempIds.value]);
  emit('update:visible', false);
};

// 自行加载数据（当 props 未传入时使用）
const loadData = async () => {
  if (props.employees && props.employees.length > 0) return;
  try {
    const [empRes, deptRes] = await Promise.all([
      requestClient.get('/hr/employee', { params: { page: 1, limit: 999 } }),
      requestClient.get('/hr/dept'),
    ]);
    const extractList = (res: any): any[] => {
      if (!res) return [];
      if (Array.isArray(res)) return res;
      if (Array.isArray(res.items)) return res.items;
      if (Array.isArray(res.list)) return res.list;
      if (res.data) {
        if (Array.isArray(res.data.items)) return res.data.items;
        if (Array.isArray(res.data.list)) return res.data.list;
        if (Array.isArray(res.data)) return res.data;
      }
      return [];
    };
    innerEmployees.value = extractList(empRes);
    innerDepartments.value = extractList(deptRes);
  } catch (e) {
    console.error('[EmployeeSelectorDialog] 加载员工数据失败', e);
  }
};

// 监听弹窗显示
watch(
  () => props.visible,
  (val) => {
    if (val) {
      // 初始化临时选中
      tempIds.value = (props.selectedIds || []).map((id) => String(id));
      keyword.value = '';
      deptFilter.value = 'all';
      loadData();
    }
  },
);
</script>

<template>
  <ElDialog
    :model-value="visible"
    :title="title"
    width="800px"
    top="5vh"
    destroy-on-close
    class="employee-dialog"
    @update:model-value="emit('update:visible', $event)"
  >
    <!-- 顶部：部门过滤 + 搜索 -->
    <div class="toolbar">
      <ElRadioGroup v-model="deptFilter" size="default" class="dept-tabs">
        <ElRadioButton value="all">全部</ElRadioButton>
        <ElRadioButton
          v-for="d in effectiveDepartments"
          :key="d.id"
          :value="'dept_' + d.id"
        >
          {{ d.name }}
        </ElRadioButton>
      </ElRadioGroup>
      <ElInput
        v-model="keyword"
        placeholder="搜索员工姓名"
        clearable
        size="default"
        class="search-input"
      />
    </div>

    <!-- 员工列表：按职位分组 -->
    <div class="employee-list">
      <div
        v-for="(emps, posName) in groupedEmployees"
        :key="posName"
        class="position-group"
      >
        <div class="position-title">{{ posName }}</div>
        <div class="position-employees">
          <div
            v-for="emp in emps"
            :key="emp.id"
            class="employee-card"
            :class="{ 'is-selected': tempIds.includes(String(emp.id)) }"
            @click="toggle(emp.id)"
          >
            <div class="employee-avatar">
              <ElAvatar :size="32" :src="emp.avatar">
                {{ (emp.real_name || emp.name || '')?.charAt(0) }}
              </ElAvatar>
            </div>
            <div class="employee-info">
              <div class="employee-name">{{ emp.real_name || emp.name }}</div>
              <div class="employee-dept">
                {{ emp.dept?.name || emp.dept_name || '' }}
              </div>
            </div>
            <div
              v-if="tempIds.includes(String(emp.id))"
              class="employee-check"
            >
              <Check style="width: 14px; height: 14px" />
            </div>
          </div>
        </div>
      </div>
      <ElEmpty
        v-if="Object.keys(groupedEmployees).length === 0"
        description="暂无匹配的员工"
        :image-size="60"
      />
    </div>

    <template #footer>
      <ElButton @click="emit('update:visible', false)">取消</ElButton>
      <ElButton type="primary" @click="handleConfirm">
        确定{{ multiple ? `（${tempIds.length}）` : '' }}
      </ElButton>
    </template>
  </ElDialog>
</template>

<style scoped>
.employee-dialog :deep(.el-dialog__body) {
  max-height: calc(90vh - 200px);
  overflow: hidden;
  padding: 20px;
}

.toolbar {
  display: flex;
  gap: 12px;
  align-items: center;
  margin-bottom: 16px;
  flex-wrap: wrap;
}

.dept-tabs {
  flex-wrap: wrap;
}

.dept-tabs :deep(.el-radio-button__inner) {
  padding: 8px 14px;
}

.search-input {
  flex: 1;
  min-width: 220px;
}

.employee-list {
  max-height: calc(90vh - 280px);
  overflow-y: auto;
  padding-right: 8px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.position-group {
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 8px;
  overflow: hidden;
}

.position-title {
  padding: 10px 12px;
  background: var(--el-fill-color-light);
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-primary);
  border-bottom: 1px solid var(--el-border-color-lighter);
  position: sticky;
  top: 0;
  z-index: 1;
}

.position-employees {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
  gap: 8px;
  padding: 10px;
}

.employee-card {
  display: flex;
  align-items: center;
  padding: 6px 10px;
  border: 1px solid var(--el-border-color-lighter);
  border-radius: 6px;
  background: var(--el-bg-color);
  cursor: pointer;
  transition: all 0.2s;
  min-height: 44px;
}

.employee-card:hover {
  border-color: var(--el-color-primary);
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

.employee-card.is-selected {
  border-color: var(--el-color-primary);
  background: var(--el-color-primary-light-9);
}

.employee-avatar {
  margin-right: 8px;
  flex-shrink: 0;
}

.employee-info {
  flex: 1;
  min-width: 0;
}

.employee-name {
  font-size: 14px;
  color: var(--el-text-color-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.employee-dept {
  font-size: 12px;
  color: var(--el-text-color-secondary);
  margin-top: 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.employee-check {
  color: var(--el-color-primary);
  font-size: 16px;
  margin-left: 4px;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: var(--el-color-primary);
  color: #fff;
}
</style>
