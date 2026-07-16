<script setup lang="ts">
import { ref } from 'vue';

import { useCrud } from '#/adapter/crud';
import { Page } from '#/components/page';

import { useCrudSchema } from './schemas';

import DeptAssignDrawer from './dept-assign.vue';

const deptAssignRef = ref();

const [BasicCrud, crudApi] = useCrud(
  useCrudSchema({
    onAssign: (row: any) => {
      deptAssignRef.value?.show(row);
    },
  }),
);

function handleAssignSuccess() {
  crudApi.reload();
}
</script>

<template>
  <Page auto-content-height>
    <BasicCrud />
    <DeptAssignDrawer ref="deptAssignRef" @success="handleAssignSuccess" />
  </Page>
</template>
