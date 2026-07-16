<script setup lang="ts">
import { useRoute, useRouter } from 'vue-router';

import { useCrud } from '#/adapter/crud';
import { Page } from '#/components/page';

import { useCrudSchema } from './schemas';

const router = useRouter();
const route = useRoute();

const [BasicCrud] = useCrud(
  useCrudSchema({
    onViewDetail: (row: any) => {
      router.push(`/member/customer/detail/${row.id}`);
    },
  }),
);
</script>

<template>
  <Page auto-content-height>
    <BasicCrud />
  </Page>
</template>
