<script setup lang="ts">
import type { Certificate, Envelope } from '~/types/api'

const { t } = useI18n()
const api = useApi()

const MIN_TERM_LENGTH = 2

const keyword = ref('')
const standard = ref('')
const standards = ref<string[]>([])
const results = ref<Certificate[] | null>(null)
const loading = ref(false)
const failed = ref(false)

const canSearch = computed(() => keyword.value.trim().length >= MIN_TERM_LENGTH)

/*
 * Danh sách tiêu chuẩn lấy trong trình duyệt chứ không lúc build: trang này là
 * file tĩnh, còn tiêu chuẩn mới thêm ở CMS phải hiện ra ngay không cần build lại.
 */
onMounted(async () => {
  try {
    standards.value = (await api<Envelope<string[]>>('/certificates/standards')).data
  }
  catch {
    // Không có danh sách thì vẫn tra được, chỉ thiếu bộ lọc.
  }
})

async function search() {
  if (!canSearch.value || loading.value) return

  loading.value = true
  failed.value = false

  try {
    results.value = (await api<Envelope<Certificate[]>>('/certificates', {
      query: { q: keyword.value.trim(), standard: standard.value || undefined },
    })).data
  }
  catch {
    failed.value = true
    results.value = null
  }
  finally {
    loading.value = false
  }
}

function formatDate(value: string | null): string {
  if (!value) return t('certificate.noExpiry')

  const [year, month, day] = value.split('-')
  return `${day}/${month}/${year}`
}

const STATUS_CLASSES: Record<Certificate['status'], string> = {
  verified: 'bg-emerald-100 text-emerald-700',
  expired: 'bg-amber-100 text-amber-700',
  revoked: 'bg-red-100 text-red-700',
}

useSeo(() => ({ title: `${t('certificate.title')} - ${t('certificate.subtitle')}`, description: t('certificate.lead') }))
</script>

<template>
  <div class="bg-gradient-to-b from-primary-50 to-white">
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
      <header class="text-center">
        <span class="inline-block rounded-full bg-primary-100 px-3 py-1 text-xs font-semibold tracking-wide text-primary-600">
          {{ t('certificate.badge') }}
        </span>
        <h1 class="mt-4 text-3xl font-bold uppercase tracking-tight text-primary-900 sm:text-4xl">{{ t('certificate.title') }}</h1>
        <p class="mt-2 text-lg font-semibold uppercase text-primary-800">{{ t('certificate.subtitle') }}</p>
        <p class="mt-3 text-primary-500">{{ t('certificate.lead') }}</p>
        <p class="text-sm text-primary-400">{{ t('certificate.leadEn') }}</p>
      </header>

      <form class="mt-10 rounded-xl bg-white p-6 shadow-sm ring-1 ring-primary-100 sm:p-8" @submit.prevent="search">
        <h2 class="text-lg font-semibold text-neutral-900">{{ t('certificate.formTitle') }}</h2>
        <p class="mt-1 text-sm text-neutral-500">{{ t('certificate.formHint') }}</p>

        <label for="cert-keyword" class="mt-5 block text-sm font-medium text-neutral-700">{{ t('certificate.keyword') }}</label>
        <input
          id="cert-keyword"
          v-model="keyword"
          type="search"
          autocomplete="off"
          :placeholder="t('certificate.keywordPlaceholder')"
          class="mt-1.5 w-full rounded-full border border-neutral-300 px-5 py-3 outline-none focus:border-primary-500"
        >

        <label for="cert-standard" class="mt-5 block text-sm font-medium text-neutral-700">{{ t('certificate.type') }}</label>
        <select
          id="cert-standard"
          v-model="standard"
          class="mt-1.5 w-full rounded-full border border-primary-500 bg-white px-5 py-3 outline-none"
        >
          <option value="">{{ t('certificate.allTypes') }}</option>
          <option v-for="item in standards" :key="item" :value="item">{{ item }}</option>
        </select>

        <button
          type="submit"
          :disabled="!canSearch || loading"
          class="mt-6 flex w-full items-center justify-center gap-2 rounded-full bg-primary-600 px-6 py-3 font-medium text-white transition hover:bg-primary-700 disabled:cursor-not-allowed disabled:bg-neutral-100 disabled:text-neutral-400"
        >
          <UIcon :name="loading ? 'i-lucide-loader-circle' : 'i-lucide-search'" class="size-4" :class="{ 'animate-spin': loading }" />
          {{ t('certificate.submit') }}
        </button>

        <p class="mt-4 text-center text-xs text-neutral-500">{{ t('certificate.disclaimer') }}</p>
      </form>

      <section v-if="results === null && !failed && !loading" class="mt-10">
        <h2 class="text-lg font-semibold text-primary-800">{{ t('certificate.guideTitle') }}</h2>
        <ul class="mt-3 space-y-2.5 text-sm text-neutral-700">
          <li class="flex items-center gap-2.5"><UIcon name="i-lucide-search" class="size-4 text-primary-600" />{{ t('certificate.guide1') }}</li>
          <li class="flex items-center gap-2.5"><UIcon name="i-lucide-file-check" class="size-4 text-primary-600" />{{ t('certificate.guide2') }}</li>
          <li class="flex items-center gap-2.5"><UIcon name="i-lucide-shield-check" class="size-4 text-primary-600" />{{ t('certificate.guide3') }}</li>
        </ul>
      </section>

      <div class="mt-10" aria-live="polite">
        <p v-if="failed" class="rounded-lg bg-red-50 px-5 py-4 text-sm text-red-700">{{ t('certificate.error') }}</p>

        <p v-else-if="results && results.length === 0" class="rounded-lg bg-white px-5 py-10 text-center text-neutral-500 ring-1 ring-neutral-200">
          {{ t('certificate.empty') }}
        </p>

        <div v-else-if="results" class="space-y-6">
          <p class="text-sm text-neutral-500">{{ t('certificate.resultCount', { n: results.length }) }}</p>

          <article
            v-for="item in results"
            :key="item.id"
            class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-neutral-200 sm:p-8"
          >
            <div class="flex items-start justify-between gap-4">
              <p class="text-sm font-medium tracking-wide text-neutral-800">{{ t('certificate.details') }}</p>
              <span class="shrink-0 rounded-full px-3 py-0.5 text-xs font-semibold" :class="STATUS_CLASSES[item.status]">
                {{ t(`certificate.status.${item.status}`) }}
              </span>
            </div>

            <h3 class="mt-3 border-b border-neutral-100 pb-5 text-xl font-bold uppercase text-neutral-900">{{ item.companyName }}</h3>

            <table class="mt-5 w-full text-sm">
              <thead>
                <tr class="border-b border-neutral-200 text-left font-semibold text-neutral-900">
                  <th class="w-1/2 py-3 pr-4">{{ t('certificate.info') }}</th>
                  <th class="py-3">{{ t('certificate.content') }}</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-neutral-100 text-neutral-700">
                <tr><td class="py-3 pr-4">{{ t('certificate.number') }}</td><td class="py-3 break-words">{{ item.certificateNumber }}</td></tr>
                <tr><td class="py-3 pr-4">{{ t('certificate.standard') }}</td><td class="py-3">{{ item.standard }}</td></tr>
                <tr><td class="py-3 pr-4">{{ t('certificate.body') }}</td><td class="py-3">{{ item.issuingOrganization }}</td></tr>
                <tr><td class="py-3 pr-4">{{ t('certificate.issueDate') }}</td><td class="py-3">{{ formatDate(item.issueDate) }}</td></tr>
                <tr><td class="py-3 pr-4">{{ t('certificate.expiryDate') }}</td><td class="py-3">{{ formatDate(item.expiryDate) }}</td></tr>
                <tr><td class="py-3 pr-4">{{ t('certificate.verification') }}</td><td class="py-3">{{ t(`certificate.verificationText.${item.status}`) }}</td></tr>
                <tr v-if="item.verificationSource">
                  <td class="py-3 pr-4">{{ t('certificate.source') }}</td>
                  <td class="py-3 break-words">{{ item.verificationSource }}</td>
                </tr>
                <tr v-if="item.fileUrl">
                  <td class="py-3 pr-4">{{ t('certificate.file') }}</td>
                  <td class="py-3">
                    <a :href="item.fileUrl" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 font-medium text-primary-600 hover:underline">
                      <UIcon name="i-lucide-download" class="size-4" />
                      {{ t('certificate.download') }}
                    </a>
                  </td>
                </tr>
              </tbody>
            </table>
          </article>
        </div>
      </div>
    </div>
  </div>
</template>
