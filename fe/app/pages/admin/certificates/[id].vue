<script setup lang="ts">
import type { AdminCertificate, CertificateStatus, Envelope } from '~/types/api'

definePageMeta({ layout: 'admin', middleware: 'auth' })

const route = useRoute()
const api = useApi()
const toast = useToast()
const { saving, error, find, save } = useAdminResource<AdminCertificate>('certificates')

const id = computed(() => (route.params.id === 'new' ? null : Number(route.params.id)))

const form = reactive({
  certificate_number: '',
  company_name: '',
  standard: '',
  issuing_organization: '',
  issue_date: '',
  expiry_date: null as string | null,
  status: 'draft' as CertificateStatus,
  file_path: null as string | null,
  file_name: null as string | null,
  verification_source: '' as string | null,
})

const fileUrl = ref<string | null>(null)
const uploading = ref(false)

if (id.value) {
  const record = await find(id.value)

  Object.assign(form, {
    certificate_number: record.certificate_number,
    company_name: record.company_name,
    standard: record.standard,
    issuing_organization: record.issuing_organization,
    issue_date: record.issue_date,
    expiry_date: record.expiry_date,
    status: record.status,
    file_path: record.file_path,
    file_name: record.file_name,
    verification_source: record.verification_source ?? '',
  })

  fileUrl.value = record.file_url
}

// Gợi ý tiêu chuẩn đã dùng, để gõ cùng một giá trị cho mọi hồ sơ (ô lọc ngoài web khớp đúng chữ).
const { data: standards } = await useAsyncData('admin:certificates:standards', async () => {
  const response = await api<{ data: Array<{ standard: string }> }>('/admin/certificates', { query: { per_page: 100 } })
  return [...new Set(response.data.map(item => item.standard))].sort()
})

async function upload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return

  uploading.value = true

  try {
    const body = new FormData()
    body.append('file', file)

    const { data } = await api<Envelope<{ file_path: string, file_name: string, file_url: string }>>(
      '/admin/certificates/upload',
      { method: 'POST', body },
    )

    form.file_path = data.file_path
    form.file_name = data.file_name
    fileUrl.value = data.file_url
  }
  catch (e) {
    const message = (e as { data?: { errors?: Record<string, string[]>, message?: string } }).data
    toast.add({
      title: 'Không tải được file',
      description: message?.errors?.file?.[0] ?? message?.message,
      color: 'error',
    })
  }
  finally {
    uploading.value = false
    input.value = ''
  }
}

function removeFile() {
  form.file_path = null
  form.file_name = null
  fileUrl.value = null
}

async function submit() {
  const saved = await save(id.value, {
    ...form,
    // Ô trống phải đi là null, không phải chuỗi rỗng.
    expiry_date: form.expiry_date || null,
    verification_source: form.verification_source || null,
  })

  if (saved && !id.value) {
    await navigateTo(`/admin/certificates/${saved.id}`)
  }
}
</script>

<template>
  <form @submit.prevent="submit">
    <AdminPageHeader :title="id ? 'Sửa chứng chỉ' : 'Thêm chứng chỉ'">
      <template #actions>
        <UButton variant="ghost" color="neutral" to="/admin/certificates">Huỷ</UButton>
        <UButton type="submit" :loading="saving" icon="i-lucide-save">Lưu</UButton>
      </template>
    </AdminPageHeader>

    <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
      <div class="space-y-4 rounded-lg border border-neutral-200 bg-white p-6">
        <AdminFormField label="Số chứng chỉ (Certificate Number)" required :error="error('certificate_number')">
          <UInput v-model="form.certificate_number" class="w-full" placeholder="ABC-ISO-2026-001" />
        </AdminFormField>

        <AdminFormField label="Tên công ty (Company Name)" required :error="error('company_name')">
          <UInput v-model="form.company_name" class="w-full" placeholder="ABC GARMENT CO., LTD." />
        </AdminFormField>

        <div class="grid gap-4 sm:grid-cols-2">
          <AdminFormField
            label="Tiêu chuẩn (Standard)"
            required
            :error="error('standard')"
            hint="Dùng làm bộ lọc “Loại chứng chỉ” ngoài web — gõ thống nhất."
          >
            <UInput v-model="form.standard" class="w-full" list="certificate-standards" placeholder="ISO 9001:2015" />
            <datalist id="certificate-standards">
              <option v-for="item in standards" :key="item" :value="item" />
            </datalist>
          </AdminFormField>

          <AdminFormField label="Đơn vị cấp (Issuing Organization)" required :error="error('issuing_organization')">
            <UInput v-model="form.issuing_organization" class="w-full" placeholder="ABC Certification" />
          </AdminFormField>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
          <AdminFormField label="Ngày cấp (Issue Date)" required :error="error('issue_date')">
            <UInput v-model="form.issue_date" type="date" class="w-full" />
          </AdminFormField>

          <AdminFormField label="Ngày hết hạn (Expiry Date)" :error="error('expiry_date')" hint="Để trống nếu không thời hạn.">
            <UInput
              :model-value="form.expiry_date ?? undefined"
              type="date"
              class="w-full"
              @update:model-value="(value: string | number) => form.expiry_date = String(value) || null"
            />
          </AdminFormField>
        </div>

        <AdminFormField label="Nguồn xác minh (Verification Source)" :error="error('verification_source')">
          <UInput
            :model-value="form.verification_source ?? ''"
            class="w-full"
            placeholder="Website / cơ quan đối chiếu"
            @update:model-value="(value: string | number) => form.verification_source = String(value)"
          />
        </AdminFormField>
      </div>

      <aside class="space-y-6">
        <div class="space-y-4 rounded-lg border border-neutral-200 bg-white p-5">
          <AdminFormField
            label="Trạng thái"
            :error="error('status')"
            hint="Nháp không hiện khi tra cứu. “Đã xác minh” quá ngày hết hạn tự hiện là Hết hạn."
          >
            <USelect
              v-model="form.status"
              class="w-full"
              :items="[
                { value: 'draft', label: 'Nháp' },
                { value: 'verified', label: 'Đã xác minh' },
                { value: 'expired', label: 'Hết hạn' },
                { value: 'revoked', label: 'Thu hồi' },
              ]"
            />
          </AdminFormField>
        </div>

        <div class="space-y-3 rounded-lg border border-neutral-200 bg-white p-5">
          <AdminFormField label="File chứng chỉ" :error="error('file_path')" hint="PDF hoặc ảnh, tối đa 10MB. Người tra cứu tải được file này.">
            <div v-if="form.file_path" class="flex items-center justify-between gap-2 rounded border border-neutral-200 px-3 py-2 text-sm">
              <a :href="fileUrl ?? undefined" target="_blank" rel="noopener" class="truncate text-primary-600 hover:underline">
                {{ form.file_name ?? form.file_path }}
              </a>
              <UButton size="xs" variant="ghost" color="error" icon="i-lucide-x" @click="removeFile" />
            </div>

            <label v-else class="flex cursor-pointer items-center justify-center gap-2 rounded border border-dashed border-neutral-300 px-3 py-6 text-sm text-neutral-600 hover:bg-neutral-50">
              <UIcon :name="uploading ? 'i-lucide-loader-circle' : 'i-lucide-upload'" class="size-4" :class="{ 'animate-spin': uploading }" />
              {{ uploading ? 'Đang tải lên…' : 'Chọn file' }}
              <input type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" class="hidden" :disabled="uploading" @change="upload">
            </label>
          </AdminFormField>
        </div>
      </aside>
    </div>
  </form>
</template>
