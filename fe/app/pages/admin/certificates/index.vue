<script setup lang="ts">
import type { AdminCertificate, CertificateStatus, Paginated } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'auth' })

const api = useApi()
const { user } = useAuth()
const { remove } = useAdminResource('certificates')

const page = ref(1)
const status = ref<string | undefined>(undefined)
const search = ref('')

const { data, refresh } = await useAsyncData(
  'admin:certificates',
  () => api<Paginated<AdminCertificate>>('/admin/certificates', {
    query: { page: page.value, status: status.value, q: search.value || undefined },
  }),
  { watch: [page, status] },
)

const debouncedSearch = useDebounceFn(() => {
  page.value = 1
  refresh()
}, 400)

const STATUS_LABELS: Record<CertificateStatus, { label: string, classes: string }> = {
  draft: { label: 'Nháp', classes: 'bg-neutral-100 text-neutral-600' },
  verified: { label: 'Đã xác minh', classes: 'bg-emerald-100 text-emerald-700' },
  expired: { label: 'Hết hạn', classes: 'bg-amber-100 text-amber-700' },
  revoked: { label: 'Thu hồi', classes: 'bg-red-100 text-red-700' },
}

function formatDate(value: string | null): string {
  return value ? new Date(value).toLocaleDateString('vi-VN') : '—'
}

async function destroy(certificate: AdminCertificate) {
  if (window.confirm(`Xoá chứng chỉ "${certificate.certificate_number}"?`) && await remove(certificate.id)) {
    await refresh()
  }
}
</script>

<template>
  <div>
    <AdminPageHeader title="Chứng chỉ" :subtitle="`${data?.meta.total ?? 0} chứng chỉ`">
      <template #actions>
        <UButton to="/admin/certificates/new" icon="i-lucide-plus">Thêm chứng chỉ</UButton>
      </template>
    </AdminPageHeader>

    <div class="mb-4 flex flex-wrap items-center gap-3">
      <UInput
        v-model="search"
        icon="i-lucide-search"
        placeholder="Tìm theo số chứng chỉ, tên công ty…"
        class="w-72"
        @update:model-value="debouncedSearch"
      />
      <USelect
        v-model="status"
        class="w-44"
        placeholder="Mọi trạng thái"
        :items="[
          { value: undefined, label: 'Mọi trạng thái' },
          { value: 'verified', label: 'Đã xác minh' },
          { value: 'expired', label: 'Hết hạn' },
          { value: 'revoked', label: 'Thu hồi' },
          { value: 'draft', label: 'Nháp' },
        ]"
      />
    </div>

    <div class="overflow-hidden rounded-lg border border-neutral-200 bg-white">
      <table class="w-full text-sm">
        <thead class="border-b border-neutral-200 bg-neutral-50 text-left text-xs uppercase tracking-wide text-neutral-500">
          <tr>
            <th class="px-5 py-2.5 font-medium">Số chứng chỉ</th>
            <th class="px-5 py-2.5 font-medium">Công ty</th>
            <th class="px-5 py-2.5 font-medium">Tiêu chuẩn</th>
            <th class="w-28 px-5 py-2.5 font-medium">Ngày cấp</th>
            <th class="w-28 px-5 py-2.5 font-medium">Hết hạn</th>
            <th class="w-32 px-5 py-2.5 font-medium">Trạng thái</th>
            <th class="w-16 px-5 py-2.5" />
          </tr>
        </thead>
        <tbody class="divide-y divide-neutral-100">
          <tr v-for="item in data?.data" :key="item.id" class="hover:bg-neutral-50">
            <td class="px-5 py-3">
              <NuxtLink :to="`/admin/certificates/${item.id}`" class="font-medium text-neutral-800 hover:text-primary-600">
                {{ item.certificate_number }}
              </NuxtLink>
            </td>
            <td class="px-5 py-3 text-neutral-700">{{ item.company_name }}</td>
            <td class="px-5 py-3 text-neutral-700">{{ item.standard }}</td>
            <td class="px-5 py-3 text-neutral-500">{{ formatDate(item.issue_date) }}</td>
            <td class="px-5 py-3 text-neutral-500">{{ formatDate(item.expiry_date) }}</td>
            <td class="px-5 py-3">
              <span class="inline-flex rounded px-2 py-0.5 text-xs font-medium" :class="STATUS_LABELS[item.effective_status].classes">
                {{ STATUS_LABELS[item.effective_status].label }}
              </span>
            </td>
            <td class="px-5 py-3 text-right">
              <UButton
                v-if="user?.role === 'admin'"
                size="xs"
                variant="ghost"
                color="error"
                icon="i-lucide-trash-2"
                @click="destroy(item)"
              />
            </td>
          </tr>
          <tr v-if="!data?.data.length">
            <td colspan="7" class="px-5 py-10 text-center text-neutral-500">Không có chứng chỉ nào.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="(data?.meta.last_page ?? 1) > 1" class="mt-4 flex justify-center">
      <UPagination
        v-model:page="page"
        :total="data?.meta.total ?? 0"
        :items-per-page="data?.meta.per_page ?? 20"
      />
    </div>
  </div>
</template>
