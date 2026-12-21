<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import FormField from '@/components/shared/FormField.vue'
import {
  AlertDialog,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { ApiError } from '@/services/http'
import type { TeamMember } from '@/types/api'
import { notifyError } from '@/utils/notify'
import { useTransferMutation } from './api'

// Passar o estúdio para outra pessoa da equipe (só o dono), com a senha
const props = defineProps<{ member: TeamMember | null; workspace: string }>()
const open = defineModel<boolean>('open', { required: true })
const { t } = useI18n()
const transfer = useTransferMutation()

const password = ref('')
const error = ref('')

watch(open, (o) => {
  if (o) {
    password.value = ''
    error.value = ''
  }
})

async function onSubmit() {
  if (!props.member) return
  if (!password.value) {
    error.value = t('validation.required')
    return
  }
  error.value = ''
  try {
    await transfer.mutateAsync({ id: props.member.id, password: password.value })
    open.value = false
    toast.success(t('team.transfer.done', { name: props.member.name }))
  } catch (e) {
    if (e instanceof ApiError && e.errors.password) {
      error.value = e.errors.password[0] ?? ''
    } else {
      open.value = false
      notifyError(e)
    }
  }
}
</script>

<template>
  <AlertDialog v-model:open="open">
    <AlertDialogContent>
      <form class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <AlertDialogHeader>
          <AlertDialogTitle>
            {{ t('team.transfer.title', { name: member?.name ?? '', workspace }) }}
          </AlertDialogTitle>
          <AlertDialogDescription>
            {{ t('team.transfer.text', { name: member?.name ?? '' }) }}
          </AlertDialogDescription>
        </AlertDialogHeader>
        <ul class="list-disc pl-5 text-sm text-muted-foreground">
          <li>{{ t('team.transfer.youAdmin') }}</li>
          <li>{{ t('team.transfer.billing') }}</li>
        </ul>
        <FormField id="transfer-password" :label="t('privacy.delete.password')" :error="error">
          <template #default="{ invalid, describedBy }">
            <Input
              id="transfer-password"
              v-model="password"
              type="password"
              autocomplete="current-password"
              :aria-invalid="invalid"
              :aria-describedby="describedBy"
              data-testid="transfer-password"
            />
          </template>
        </FormField>
        <AlertDialogFooter>
          <AlertDialogCancel type="button" :disabled="transfer.isPending.value">
            {{ t('common.cancel') }}
          </AlertDialogCancel>
          <Button type="submit" :disabled="transfer.isPending.value" data-testid="transfer-confirm">
            {{ transfer.isPending.value ? t('team.transfer.sending') : t('team.transfer.confirm') }}
          </Button>
        </AlertDialogFooter>
      </form>
    </AlertDialogContent>
  </AlertDialog>
</template>
