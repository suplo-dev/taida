<script setup lang="ts">
const { data: site } = await useSiteData()

// Không có favicon tuỳ chỉnh thì không thêm gì: trình duyệt tự lấy /favicon.ico.
useHead({
  link: computed(() => site.value?.settings.favicon?.url ? [{ rel: 'icon', href: site.value.settings.favicon.url }] : []),
})
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <SiteUtilityNav />
    <SiteHeader />
    <main class="flex-1">
      <slot />
    </main>
    <SiteFooter />
  </div>
</template>
