<script lang="ts" setup>
import { nextTick, ref } from 'vue';

import { useVbenDrawer } from '@vben/common-ui';

import { ElButton, ElEmpty, ElMessage, ElTree } from 'element-plus';

import { DeptService } from '#/api/hr/dept';
import { StoreService } from '#/api/system/store';
import { $t } from '#/locales';

const loading = ref(false);
const submitting = ref(false);
const treeRef = ref();
const deptTree = ref<any[]>([]);
const currentStore = ref<{ id: string; name: string } | null>(null);

const defaultProps = {
  children: 'children',
  label: 'name',
};

const [Drawer, drawerApi] = useVbenDrawer({
  placement: 'right',
  closable: true,
  destroyOnClose: true,
  class: 'w-[480px]',
  footer: false,
});

/**
 * 打开抽屉并加载部门数据
 */
async function show(row: { id: string; name: string }) {
  currentStore.value = { id: row.id, name: row.name };
  drawerApi.setState({
    title: $t('system.store.assign.drawer_title', { name: row.name }),
  });
  drawerApi.open();
  await loadData(row.id);
}

/**
 * 加载部门树和已分配的部门
 */
async function loadData(storeId: string) {
  loading.value = true;
  try {
    const [tree, assignedDepts] = await Promise.all([
      DeptService.getTree({ EQ_dept_type: 1 }),
      StoreService.getDepts(storeId),
    ]);
    deptTree.value = tree ?? [];

    // 从关联记录中提取 dept_id
    const assignedIds = (assignedDepts ?? [])
      .map((item: any) => item.dept_id ?? item.id)
      .filter(Boolean)
      .map(String);

    // 先关闭 loading 让 ElTree 渲染，再等待 DOM 更新后设置选中状态
    loading.value = false;
    await nextTick();
    treeRef.value?.setCheckedKeys(assignedIds);
  } catch (e) {
    console.error('Failed to load dept data:', e);
    ElMessage.error('加载部门数据失败');
    loading.value = false;
  }
}

/**
 * 提交分配
 */
async function handleSubmit() {
  if (!currentStore.value) return;
  submitting.value = true;
  try {
    const checkedKeys = treeRef.value?.getCheckedKeys() ?? [];
    await StoreService.assignDepts(
      currentStore.value.id,
      checkedKeys as string[],
    );
    ElMessage.success($t('system.store.assign.success'));
    drawerApi.close();
    emit('success');
  } catch (e) {
    console.error('Failed to assign depts:', e);
    ElMessage.error('分配失败');
  } finally {
    submitting.value = false;
  }
}

const emit = defineEmits<{ success: [] }>();

defineExpose({ show });
</script>

<template>
  <Drawer>
    <div class="flex h-full flex-col">
      <div class="flex-1 overflow-auto">
        <div v-if="loading" class="flex h-32 items-center justify-center text-muted-foreground">
          加载中...
        </div>
        <ElEmpty
          v-else-if="deptTree.length === 0"
          :description="$t('system.store.assign.empty')"
        />
        <ElTree
          v-else
          ref="treeRef"
          :data="deptTree"
          :props="defaultProps"
          node-key="id"
          :default-expand-all="true"
          show-checkbox
          check-strictly
          :check-on-click-node="true"
        />
      </div>
      <div class="flex justify-end gap-2 border-t border-border pt-3">
        <ElButton :disabled="submitting" @click="drawerApi.close()">
          {{ $t('system.store.assign.cancel') }}
        </ElButton>
        <ElButton
          type="primary"
          :loading="submitting"
          @click="handleSubmit"
        >
          {{ $t('system.store.assign.submit') }}
        </ElButton>
      </div>
    </div>
  </Drawer>
</template>
