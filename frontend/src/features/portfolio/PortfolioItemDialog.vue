<script setup lang="ts">
import { ImagePlus, Trash2, X } from '@lucide/vue'
import { computed, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import ConfirmDialog from '@/components/shared/ConfirmDialog.vue'
import FormField from '@/components/shared/FormField.vue'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import FileThumb from '@/features/files/FileThumb.vue'
import type { PortfolioItem, StoredFile } from '@/types/api'
import { notifyError } from '@/utils/notify'
import { useDeleteItemMutation, useSaveItemMutation } from './api'
import ImagePicker from './ImagePicker.vue'

// Cria ou edita um trabalho do portfólio: capa, imagens extras, textos e visibilidade
const props = defineProps<{ item: PortfolioItem | null; categories: string[] }>()
const open = defineModel<boolean>('open', { required: true })
const { t } = useI18n()
const save = useSaveItemMutation()
const remove = useDeleteItemMutation()

const title = ref('')
const category = ref('')
const description = ref('')
const tags = ref('')
const featured = ref(false)
const isPublic = ref(true)
const cover = ref<StoredFile | null>(null)
const images = ref<StoredFile[]>([])
const coverError = ref<string | null>(null)
const coverPicker = ref(false)
const imagesPicker = ref(false)
const confirmOpen = ref(false)
const editing = computed(() => !!props.item)

watch(open, (isOpen) => {
  if (!isOpen) return
  const i = props.item
  title.value = i?.title ?? ''
  category.value = i?.category ?? ''
  description.value = i?.description ?? ''
  tags.value = (i?.tags ?? []).join(', ')
  featured.value = i?.is_featured ?? false
  isPublic.value = i?.is_public ?? true
  cover.value = i?.cover ?? null
  images.value = [...(i?.images ?? [])]
  coverError.value = null
})

async function onSubmit() {
  coverError.value = cover.value ? null : t('portfolio.item.coverRequired')
  if (!cover.value || !title.value.trim()) return
  try {
    await save.mutateAsync({
      id: props.item?.id,
      input: {
        title: title.value.trim(),
        category: category.value.trim() || null,
        description: description.value.trim() || null,
        is_featured: featured.value,
        is_public: isPublic.value,
        cover_file_id: cover.value.id,
        image_ids: images.value.map((f) => f.id).filter((id) => id !== cover.value?.id),
        tags: tags.value
          .split(',')
          .map((tag) => tag.trim())
          .filter(Boolean),
      },
    })
    toast.success(t(editing.value ? 'portfolio.item.saved' : 'portfolio.item.created'))
    open.value = false
  } catch (e) {
    notifyError(e)
  }
}

function askDelete() {
  open.value = false
  confirmOpen.value = true
}

async function onDelete() {
  if (!props.item) return
  try {
    await remove.mutateAsync(props.item.id)
    toast.success(t('portfolio.item.deleted'))
    confirmOpen.value = false
  } catch (e) {
    notifyError(e)
  }
}
</script>

<template>
  <Dialog v-model:open="open">
    <DialogContent
      class="max-h-[90svh] overflow-y-auto sm:max-w-2xl"
      data-testid="portfolio-item-dialog"
    >
      <DialogHeader>
        <DialogTitle>{{
          editing ? t('portfolio.item.edit') : t('portfolio.item.new')
        }}</DialogTitle>
        <DialogDescription>{{ t('portfolio.item.description') }}</DialogDescription>
      </DialogHeader>

      <form id="portfolio-item-form" class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <div class="grid gap-4 sm:grid-cols-[11rem_1fr]">
          <div class="grid content-start gap-2">
            <span class="text-sm font-medium">{{ t('portfolio.item.cover') }}</span>
            <button
              type="button"
              class="overflow-hidden rounded-lg border border-dashed text-muted-foreground transition-colors hover:border-primary/60 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
              :class="coverError ? 'border-destructive' : 'border-border'"
              :aria-label="t('portfolio.item.chooseCover')"
              data-testid="choose-cover"
              @click="coverPicker = true"
            >
              <FileThumb v-if="cover" :file="cover" />
              <span
                v-else
                class="flex aspect-square flex-col items-center justify-center gap-1 text-xs"
              >
                <ImagePlus class="size-6" aria-hidden="true" />
                {{ t('portfolio.item.chooseCover') }}
              </span>
            </button>
            <p v-if="coverError" class="text-xs text-destructive" role="alert">{{ coverError }}</p>
          </div>

          <div class="grid content-start gap-4">
            <FormField id="pi-title" :label="t('portfolio.item.title')">
              <Input id="pi-title" v-model="title" maxlength="120" required />
            </FormField>
            <FormField id="pi-category" :label="t('portfolio.item.category')" optional>
              <Input id="pi-category" v-model="category" maxlength="60" list="pi-categories" />
              <datalist id="pi-categories">
                <option v-for="c in categories" :key="c" :value="c" />
              </datalist>
            </FormField>
            <FormField
              id="pi-tags"
              :label="t('portfolio.item.tags')"
              :hint="t('files.fields.tagsHint')"
              optional
            >
              <Input id="pi-tags" v-model="tags" autocomplete="off" />
            </FormField>
          </div>
        </div>

        <FormField id="pi-description" :label="t('portfolio.item.text')" optional>
          <Textarea id="pi-description" v-model="description" rows="3" maxlength="5000" />
        </FormField>

        <div class="grid gap-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-medium">{{ t('portfolio.item.images') }}</span>
            <Button type="button" size="sm" variant="outline" @click="imagesPicker = true">
              <ImagePlus />
              {{ t('portfolio.item.addImages') }}
            </Button>
          </div>
          <p v-if="!images.length" class="text-xs text-muted-foreground">
            {{ t('portfolio.item.imagesHint') }}
          </p>
          <ul v-else class="grid grid-cols-4 gap-2 sm:grid-cols-6">
            <li
              v-for="img in images"
              :key="img.id"
              class="relative overflow-hidden rounded-md border border-border"
            >
              <FileThumb :file="img" />
              <button
                type="button"
                class="absolute top-1 right-1 flex size-6 items-center justify-center rounded-full bg-background/90 text-foreground hover:text-destructive"
                :aria-label="t('portfolio.item.removeImage', { name: img.name })"
                @click="images = images.filter((i) => i.id !== img.id)"
              >
                <X class="size-3.5" />
              </button>
            </li>
          </ul>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
          <div class="flex items-start gap-2">
            <Checkbox id="pi-public" v-model="isPublic" class="mt-0.5" />
            <div class="grid gap-0.5">
              <Label for="pi-public" class="font-normal">{{ t('portfolio.item.public') }}</Label>
              <span class="text-xs text-muted-foreground">{{
                t('portfolio.item.publicHint')
              }}</span>
            </div>
          </div>
          <div class="flex items-start gap-2">
            <Checkbox id="pi-featured" v-model="featured" class="mt-0.5" />
            <div class="grid gap-0.5">
              <Label for="pi-featured" class="font-normal">{{
                t('portfolio.item.featured')
              }}</Label>
              <span class="text-xs text-muted-foreground">{{
                t('portfolio.item.featuredHint')
              }}</span>
            </div>
          </div>
        </div>
      </form>

      <DialogFooter class="gap-2 sm:justify-between">
        <Button v-if="editing" variant="ghost" class="text-destructive" @click="askDelete">
          <Trash2 />
          {{ t('common.delete') }}
        </Button>
        <span v-else />
        <div class="flex gap-2">
          <Button variant="outline" @click="open = false">{{ t('common.cancel') }}</Button>
          <Button type="submit" form="portfolio-item-form" :disabled="save.isPending.value">
            {{ save.isPending.value ? t('common.saving') : t('common.save') }}
          </Button>
        </div>
      </DialogFooter>

      <!-- Aninhado no conteúdo: a janela de imagens empilha por cima e recebe o foco -->
      <ImagePicker
        v-model:open="coverPicker"
        :title="t('portfolio.item.chooseCover')"
        :initial="cover ? [cover] : []"
        @pick="(files) => ((cover = files[0] ?? null), (coverError = null))"
      />
      <ImagePicker
        v-model:open="imagesPicker"
        multiple
        :title="t('portfolio.item.addImages')"
        :initial="images"
        @pick="(files) => (images = files)"
      />
    </DialogContent>
  </Dialog>

  <ConfirmDialog
    v-model:open="confirmOpen"
    :title="t('portfolio.item.deleteTitle', { name: item?.title ?? '' })"
    :description="t('portfolio.item.deleteText')"
    :loading="remove.isPending.value"
    @confirm="onDelete"
  />
</template>
