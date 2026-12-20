<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import { toast } from 'vue-sonner'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { Label } from '@/components/ui/label'
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select'
import type { TeamMember, WorkspacePermission } from '@/types/api'
import { notifyError } from '@/utils/notify'
import { useUpdateMemberMutation } from './api'
import PermissionChecks from './PermissionChecks.vue'

// Papel e permissões de um integrante (só o dono escolhe "administrador")
const props = defineProps<{ member: TeamMember | null; canSetAdmin: boolean }>()
const open = defineModel<boolean>('open', { required: true })
const { t } = useI18n()
const update = useUpdateMemberMutation()

const role = ref<'member' | 'admin'>('member')
const permissions = ref<WorkspacePermission[]>([])

watch(open, (o) => {
  if (!o || !props.member) return
  role.value = props.member.role === 'admin' ? 'admin' : 'member'
  permissions.value = [...props.member.permissions]
})

async function onSave() {
  if (!props.member) return
  try {
    await update.mutateAsync({
      id: props.member.id,
      ...(props.canSetAdmin ? { role: role.value } : {}),
      permissions: role.value === 'member' ? permissions.value : [],
    })
    toast.success(t('team.saved'))
    open.value = false
  } catch (e) {
    notifyError(e)
  }
}
</script>

<template>
  <Dialog v-model:open="open">
    <DialogContent class="sm:max-w-md">
      <DialogHeader>
        <DialogTitle>{{ t('team.access.title', { name: member?.name ?? '' }) }}</DialogTitle>
        <DialogDescription>{{ t('team.access.description') }}</DialogDescription>
      </DialogHeader>
      <form id="access-form" class="grid gap-4" @submit.prevent="onSave">
        <div class="grid gap-1.5">
          <Label for="access-role">{{ t('team.role.label') }}</Label>
          <NativeSelect id="access-role" v-model="role" class="w-full" :disabled="!canSetAdmin">
            <NativeSelectOption value="member">{{ t('team.role.member') }}</NativeSelectOption>
            <NativeSelectOption value="admin">{{ t('team.role.admin') }}</NativeSelectOption>
          </NativeSelect>
          <p class="text-xs text-muted-foreground">
            {{ canSetAdmin ? t(`team.role.${role}Hint`) : t('team.role.ownerOnly') }}
          </p>
        </div>
        <PermissionChecks v-if="role === 'member'" v-model="permissions" id-prefix="access" />
      </form>
      <DialogFooter>
        <Button variant="outline" @click="open = false">{{ t('common.cancel') }}</Button>
        <Button type="submit" form="access-form" :disabled="update.isPending.value">
          {{ update.isPending.value ? t('common.saving') : t('common.save') }}
        </Button>
      </DialogFooter>
    </DialogContent>
  </Dialog>
</template>
