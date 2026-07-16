import { ref } from 'vue';

import { defineStore } from 'pinia';

const STORAGE_KEY = 'current_store_id';

export const useStoreStore = defineStore('store', () => {
  const currentStoreId = ref<string>(localStorage.getItem(STORAGE_KEY) || '');
  const storeOptions = ref<Array<{ label: string; value: string }>>([]);

  function setCurrentStore(storeId: string) {
    currentStoreId.value = storeId;
    if (storeId) {
      localStorage.setItem(STORAGE_KEY, storeId);
    } else {
      localStorage.removeItem(STORAGE_KEY);
    }
  }

  function setStoreOptions(options: Array<{ label: string; value: string }>) {
    storeOptions.value = options;
  }

  function $reset() {
    currentStoreId.value = '';
    storeOptions.value = [];
    localStorage.removeItem(STORAGE_KEY);
  }

  return {
    currentStoreId,
    storeOptions,
    setCurrentStore,
    setStoreOptions,
    $reset,
  };
});
