<script setup lang="ts">
import { Check, Copy } from '@lucide/vue'
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { Button } from '@/components/ui/button'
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
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import { ApiError } from '@/services/http'
import type { TeamInvitation, WorkspacePermission } from '@/types/api'
import { notifyError } from '@/utils/notify'
import { useInviteMutation } from './api'
import PermissionChecks from './PermissionChecks.vue'

// Convite por e-mail. O link aparece uma vez, para copiar se o e-mail não chegar
const props = defineProps<{ canInviteAdmin: boolean }>()
const open = defineModel<boolean>('open', { required: true })
const { t } = useI18n()
const invite = useInviteMutation()

const email = ref('')
const role = ref<'member' | 'admin'>('member')
const permissions = ref<WorkspacePermission[]>([])
const error = ref<string | null>(null)
const created = ref<TeamInvitation | null>(null)
const copied = ref(false)

watch(open, (o) => {
  if (!o) return
  email.value = ''
  role.value = 'member'
  permissions.value = []
  error.value = null
  created.value = null
  copied.value = false
})

async function onSubmit() {
  error.value = null
  try {
    created.value = await invite.mutateAsync({
      email: email.value,
      role: role.value,
      permissions: role.value === 'member' ? permissions.value : [],
    })
  } catch (e) {
    if (e instanceof ApiError && e.status === 422)
      error.value = Object.values(e.errors)[0]?.[0] ?? e.message
    else if (!(e instanceof ApiError && e.isPlanLimit)) notifyError(e)
  }
}

async function copy() {
  if (!created.value?.url) return
  await navigator.clipboard.writeText(created.value.url)
  copied.value = true
}
</script>

<template>
  <Dialog v-model:open="open">
    <DialogContent class="sm:max-w-md">
      <DialogHeader>
        <DialogTitle>{{
          created ? t('team.invite.sentTitle') : t('team.invite.title')
        }}</DialogTitle>
        <DialogDescription>
          {{
            created
              ? created.email_sent
                ? t('team.invite.sentText', { email: created.email })
                : t('team.invite.notSentText', { email: created.email })
              : t('team.invite.description')
          }}
        </DialogDescription>
      </DialogHeader>

      <!-- Depois de criar: link para copiar (só aparece agora) -->
      <div v-if="created" class="grid gap-2">
        <Label for="invite-link">{{ t('team.invite.link') }}</Label>
        <div class="flex gap-2">
          <Input id="invite-link" :model-value="created.url" readonly data-testid="invite-link" />
          <Button variant="outline" size="icon" :aria-label="t('team.invite.copy')" @click="copy">
            <Check v-if="copied" />
            <Copy v-else />
          </Button>
        </div>
        <p class="text-xs text-muted-foreground">{{ t('team.invite.linkHint') }}</p>
      </div>

      <form v-else id="invite-form" class="grid gap-4" novalidate @submit.prevent="onSubmit">
        <div class="grid gap-1.5">
          <Label for="invite-email">{{ t('team.invite.email') }}</Label>
          <Input
            id="invite-email"
            v-model="email"
            type="email"
            autocomplete="off"
            required
            :aria-invalid="!!error"
            aria-describedby="invite-error"
          />
          <p v-if="error" id="invite-error" class="text-xs text-destructive">{{ error }}</p>
        </div>
        <div class="grid gap-1.5">
          <Label for="invite-role">{{ t('team.role.label') }}</Label>
          <NativeSelect id="invite-role" v-model="role" class="w-full">
            <NativeSelectOption value="member">{{ t('team.role.member') }}</NativeSelectOption>
            <NativeSelectOption v-if="props.canInviteAdmin" value="admin">
              {{ t('team.role.admin') }}
            </NativeSelectOption>
          </NativeSelect>
          <p class="text-xs text-muted-foreground">{{ t(`team.role.${role}Hint`) }}</p>
        </div>
        <PermissionChecks v-if="role === 'member'" v-model="permissions" id-prefix="invite" />
      </form>

      <DialogFooter>
        <Button v-if="created" @click="open = false">{{ t('common.close') }}</Button>
        <template v-else>
          <Button variant="outline" @click="open = false">{{ t('common.cancel') }}</Button>
          <Button type="submit" form="invite-form" :disabled="invite.isPending.value || !email">
            {{ invite.isPending.value ? t('team.invite.sending') : t('team.invite.submit') }}
          </Button>
        </template>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
