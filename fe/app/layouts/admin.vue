<script setup lang="ts">
const { user, logout } = useAuth()

interface NavItem {
  to: string
  label: string
  icon: string
  /** Chỉ sáng khi đúng đường dẫn này — `/admin` là tiền tố của mọi trang con. */
  exact?: boolean
}

const userMenu = [[
  { label: 'Đăng xuất', icon: 'i-lucide-log-out', onSelect: () => logout() },
]]

const navGroups: Array<{ title?: string, items: NavItem[] }> = [
  {
    items: [{ to: '/admin', label: 'Tổng quan', icon: 'i-lucide-layout-dashboard', exact: true }],
  },
  {
    title: 'Nội dung',
    items: [
      { to: '/admin/posts', label: 'Tin tức', icon: 'i-lucide-newspaper' },
      { to: '/admin/categories', label: 'Danh mục', icon: 'i-lucide-tags' },
      { to: '/admin/pages', label: 'Trang tĩnh', icon: 'i-lucide-file-text' },
    ],
  },
  {
    title: 'Dịch vụ',
    items: [
      { to: '/admin/services', label: 'Dịch vụ', icon: 'i-lucide-wrench' },
      { to: '/admin/industries', label: 'Ngành nghề', icon: 'i-lucide-factory' },
      { to: '/admin/certificates', label: 'Chứng chỉ', icon: 'i-lucide-badge-check' },
    ],
  },
  {
    title: 'Giao diện',
    items: [
      { to: '/admin/menus', label: 'Menu', icon: 'i-lucide-menu' },
      { to: '/admin/media', label: 'Thư viện ảnh', icon: 'i-lucide-image' },
    ],
  },
  {
    title: 'Hệ thống',
    items: [{ to: '/admin/settings', label: 'Cấu hình', icon: 'i-lucide-settings' }],
  },
]
</script>

<template>
  <div class="flex h-screen overflow-hidden bg-neutral-50">
    <aside class="flex w-60 shrink-0 flex-col bg-primary-600 text-white">
      <div class="shrink-0 px-5 py-4 text-lg font-semibold tracking-tight">TAIDA CMS</div>
      <nav class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto px-2 pb-4">
        <div v-for="(group, index) in navGroups" :key="index" class="flex flex-col gap-0.5">
          <p v-if="group.title" class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-primary-200/70">
            {{ group.title }}
          </p>

          <NuxtLink
            v-for="item in group.items"
            :key="item.to"
            :to="item.to"
            class="flex items-center gap-2.5 rounded px-3 py-2 text-sm text-primary-100 hover:bg-primary-800 hover:text-white"
            :active-class="item.exact ? '' : 'bg-primary-800 text-white'"
            exact-active-class="bg-primary-800 text-white"
          >
            <UIcon :name="item.icon" class="size-4" />
            {{ item.label }}
          </NuxtLink>
        </div>
      </nav>

      <div class="shrink-0 border-t border-primary-500 p-2">
        <UDropdownMenu :items="userMenu" :content="{ side: 'top', align: 'start' }" :ui="{ content: 'w-(--reka-dropdown-menu-trigger-width)' }">
          <button
            type="button"
            class="flex w-full items-center gap-2.5 rounded px-3 py-2 text-left hover:bg-primary-800"
          >
            <UIcon name="i-lucide-circle-user-round" class="size-5 shrink-0" />
            <span class="min-w-0 flex-1">
              <span class="block truncate text-sm font-medium">{{ user?.name }}</span>
              <span class="block truncate text-xs text-primary-200/80">{{ user?.role === 'admin' ? 'Quản trị viên' : 'Biên tập viên' }}</span>
            </span>
            <UIcon name="i-lucide-chevrons-up-down" class="size-4 shrink-0 text-primary-200/80" />
          </button>
        </UDropdownMenu>
      </div>
    </aside>

    <main class="min-w-0 flex-1 overflow-y-auto p-6">
      <slot />
    </main>
  </div>
</template>
