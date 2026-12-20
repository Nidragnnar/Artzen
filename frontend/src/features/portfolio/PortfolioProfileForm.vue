<script setup lang="ts">
import { ImagePlus, Plus, X } from '@lucide/vue'
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink } from 'vue-router'
import { usePlanFeature } from '@/features/billing/api'
import { toast } from 'vue-sonner'
import FormField from '@/components/shared/FormField.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Checkbox } from '@/components/ui/checkbox'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import { ApiError } from '@/services/http'
import type { PortfolioProfile, SocialLink, StoredFile } from '@/types/api'
import { notifyError } from '@/utils/notify'
import { normalizeSlug, useSaveProfileMutation } from './api'
import ImagePicker from './ImagePicker.vue'

// Perfil público: endereço /@slug, nome, foto, banner, biografia, redes e publicação
const props = defineProps<{
  profile: PortfolioProfile | null
  suggestedSlug: string | null
  defaultName: string
}>()
const { t } = useI18n()
const save = useSaveProfileMutation()

const slug = ref('')
const name = ref('')
const bio = ref('')
const avatar = ref<StoredFile | null>(null)
const banner = ref<StoredFile | null>(null)
const bannerAllowed = usePlanFeature('portfolio_custom')
const links = ref<SocialLink[]>([])
const published = ref(false)
const errors = ref<Record<string, string>>({})
const picker = ref<'avatar' | 'banner' | null>(null)
const pickerOpen = ref(false)

watch(
  () => props.profile,
  (p) => {
    slug.value = p?.slug ?? props.suggestedSlug ?? ''
    name.value = p?.display_name ?? props.defaultName
    bio.value = p?.bio ?? ''
    avatar.value = p?.avatar ?? null
    banner.value = p?.banner ?? null
    links.value = (p?.social_links ?? []).map((l) => ({ ...l }))
    published.value = p?.is_published ?? false
  },
  { immediate: true },
)

function choose(kind: 'avatar' | 'banner') {
  picker.value = kind
  pickerOpen.value = true
}

function onPick(files: StoredFile[]) {
  if (picker.value === 'avatar') avatar.value = files[0] ?? null
  if (picker.value === 'banner') banner.value = files[0] ?? null
}

async function onSubmit() {
  errors.value = {}
  slug.value = normalizeSlug(slug.value)
  try {
    await save.mutateAsync({
      slug: slug.value,
      display_name: name.value.trim(),
      bio: bio.value.trim() || null,
      avatar_file_id: avatar.value?.id ?? null,
      banner_file_id: banner.value?.id ?? null,
      social_links: links.value
        .map((l) => ({ label: l.label.trim(), url: l.url.trim() }))
        .filter((l) => l.label || l.url),
      is_published: published.value,
    })
    toast.success(t('portfolio.profile.saved'))
  } catch (e) {
    if (e instanceof ApiError && e.status === 422) {
      errors.value = Object.fromEntries(
        Object.entries(e.errors).map(([field, messages]) => [field, messages[0] ?? '']),
      )
      return
    }
    notifyError(e)
  }
}
</script>

<template>
  <Card data-testid="portfolio-profile">
    <CardHeader>
      <CardTitle>{{ t('portfolio.profile.title') }}</CardTitle>
      <CardDescription>{{ t('portfolio.profile.description') }}</CardDescription>
    </CardHeader>
    <CardContent>
      <form class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <FormField
          id="pf-slug"
          :label="t('portfolio.profile.slug')"
          :hint="t('portfolio.profile.slugHint')"
          :error="errors.slug"
        >
          <template #default="{ invalid, describedBy }">
            <div
              class="flex items-center rounded-md border border-input focus-within:ring-2 focus-within:ring-ring"
            >
              <span class="pl-3 text-sm text-muted-foreground" aria-hidden="true">/@</span>
              <input
                id="pf-slug"
                v-model="slug"
                class="h-9 min-w-0 flex-1 bg-transparent px-1 text-sm outline-none"
                maxlength="30"
                autocomplete="off"
                spellcheck="false"
                required
                :aria-invalid="invalid"
                :aria-describedby="describedBy"
                @blur="slug = normalizeSlug(slug)"
              />
            </div>
          </template>
        </FormField>
        <FormField id="pf-name" :label="t('portfolio.profile.name')" :error="errors.display_name">
          <Input id="pf-name" v-model="name" maxlength="80" required />
        </FormField>
        <FormField id="pf-bio" :label="t('portfolio.profile.bio')" :error="errors.bio" optional>
          <Textarea id="pf-bio" v-model="bio" rows="3" maxlength="2000" />
        </FormField>

        <div class="grid grid-cols-[5rem_1fr] gap-3">
          <div class="grid gap-1">
            <span class="text-sm font-medium">{{ t('portfolio.profile.avatar') }}</span>
            <button
              type="button"
              class="flex size-20 items-center justify-center overflow-hidden rounded-full border border-dashed border-border text-muted-foreground hover:border-primary/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              :aria-label="t('portfolio.profile.chooseAvatar')"
              @click="choose('avatar')"
            >
              <img
                v-if="avatar?.preview_url"
                :src="avatar.preview_url"
                alt=""
                class="size-full object-cover"
              />
              <ImagePlus v-else class="size-5" aria-hidden="true" />
            </button>
            <button
              v-if="avatar"
              type="button"
              class="text-left text-xs text-muted-foreground hover:text-destructive"
              @click="avatar = null"
            >
              {{ t('portfolio.profile.remove') }}
            </button>
          </div>
          <div class="grid content-start gap-1">
            <span class="text-sm font-medium">{{ t('portfolio.profile.banner') }}</span>
            <button
              type="button"
              class="flex h-20 items-center justify-center overflow-hidden rounded-lg border border-dashed border-border text-muted-foreground hover:border-primary/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              :aria-label="t('portfolio.profile.chooseBanner')"
              :disabled="!bannerAllowed"
              :class="{ 'cursor-not-allowed opacity-60 hover:border-border': !bannerAllowed }"
              @click="choose('banner')"
            >
              <img
                v-if="banner?.preview_url"
                :src="banner.preview_url"
                alt=""
                class="size-full object-cover"
              />
              <ImagePlus v-else class="size-5" aria-hidden="true" />
            </button>
            <button
              v-if="banner"
              type="button"
              class="text-left text-xs text-muted-foreground hover:text-destructive"
              @click="banner = null"
            >
              {{ t('portfolio.profile.remove') }}
            </button>
            <!-- Banner é do Pro: no Free, aponta para os planos -->
            <RouterLink
              v-if="!bannerAllowed"
              :to="{ name: 'plan' }"
              class="text-xs text-primary-text hover:underline"
              data-upsell="portfolio_custom"
            >
              {{ t('billing.proOnly') }}
            </RouterLink>
          </div>
        </div>
        <p
          v-if="errors.avatar_file_id || errors.banner_file_id"
          class="text-xs text-destructive"
          role="alert"
        >
          {{ errors.avatar_file_id || errors.banner_file_id }}
        </p>

        <fieldset class="grid gap-2">
          <legend class="mb-1 text-sm font-medium">{{ t('portfolio.profile.links') }}</legend>
          <div v-for="(link, i) in links" :key="i" class="grid gap-1">
            <div class="flex gap-2">
              <Input
                v-model="link.label"
                class="w-28 shrink-0"
                maxlength="40"
                :placeholder="t('portfolio.profile.linkLabel')"
                :aria-label="t('portfolio.profile.linkLabel')"
              />
              <Input
                v-model="link.url"
                type="url"
                maxlength="255"
                placeholder="https://"
                :aria-label="t('portfolio.profile.linkUrl')"
                :aria-invalid="
                  !!(errors[`social_links.${i}.url`] || errors[`social_links.${i}.label`])
                "
              />
              <Button
                type="button"
                size="icon"
                variant="ghost"
                :aria-label="t('portfolio.profile.removeLink')"
                @click="links.splice(i, 1)"
              >
                <X />
              </Button>
            </div>
            <p
              v-if="errors[`social_links.${i}.url`] || errors[`social_links.${i}.label`]"
              class="text-xs text-destructive"
              role="alert"
            >
              {{ errors[`social_links.${i}.url`] || errors[`social_links.${i}.label`] }}
            </p>
          </div>
          <Button
            v-if="links.length < 8"
            type="button"
            size="sm"
            variant="outline"
            class="justify-self-start"
            @click="links.push({ label: '', url: '' })"
          >
            <Plus />
            {{ t('portfolio.profile.addLink') }}
          </Button>
        </fieldset>

        <div class="flex items-start gap-2 rounded-lg border border-border p-3">
          <Checkbox id="pf-published" v-model="published" class="mt-0.5" />
          <div class="grid gap-0.5">
            <Label for="pf-published" class="font-normal">{{
              t('portfolio.profile.published')
            }}</Label>
            <span class="text-xs text-muted-foreground">{{
              t('portfolio.profile.publishedHint')
            }}</span>
          </div>
        </div>

        <Button type="submit" class="justify-self-start" :disabled="save.isPending.value">
          {{ save.isPending.value ? t('common.saving') : t('common.save') }}
        </Button>
      </form>
    </CardContent>
  </Card>

  <ImagePicker
    v-model:open="pickerOpen"
    :title="
      picker === 'avatar'
        ? t('portfolio.profile.chooseAvatar')
        : t('portfolio.profile.chooseBanner')
    "
    :initial="picker === 'avatar' ? (avatar ? [avatar] : []) : banner ? [banner] : []"
    @pick="onPick"
  />
</template>
