<script setup lang="ts">
import { MailCheck, TriangleAlert } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRouter } from 'vue-router'
import { toast } from 'vue-sonner'
import AppLogo from '@/components/shared/AppLogo.vue'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { ApiError } from '@/services/http'
import { useSessionStore } from '@/stores/session'
import { notifyError } from '@/utils/notify'
import { useAcceptInvitationMutation, useInvitationQuery } from './api'

// Convite para a equipe: mostra o estúdio; aceita com a conta do e-mail convidado
const props = defineProps<{ token: string }>()
const { t } = useI18n()
const router = useRouter()
const session = useSessionStore()
const invitation = useInvitationQuery(() => props.token)
const accept = useAcceptInvitationMutation()

const here = computed(() => `/invite/${props.token}`)
const sameEmail = computed(
  () =>
    !!invitation.data.value &&
    session.user?.email.toLowerCase() === invitation.data.value.email.toLowerCase(),
)

async function onAccept() {
  try {
    const workspace = await accept.mutateAsync(props.token)
    toast.success(t('team.invite.joined', { name: workspace.name }))
    await router.replace({ name: 'overview' })
  } catch (e) {
    if (e instanceof ApiError && e.isPlanLimit) return
    notifyError(e)
  }
}

// Logado com outra conta: sai e volta para entrar com a certa
async function switchAccount() {
  await session.logout()
  await router.push({ name: 'login', query: { redirect: here.value } })
}
</script>

<template>
  <main class="flex min-h-svh flex-col items-center justify-center gap-8 px-4 py-10">
    <AppLogo class="text-lg" />
    <div class="w-full max-w-md">
      <Skeleton v-if="invitation.isPending.value" class="h-48 w-full" />

      <Card v-else-if="invitation.isError.value" data-testid="invitation-invalid">
        <CardHeader class="items-center text-center">
          <TriangleAlert class="mb-2 size-8 text-warning" aria-hidden="true" />
          <CardTitle>{{ t('team.invite.invalidTitle') }}</CardTitle>
          <CardDescription>{{ t('team.invite.invalidText') }}</CardDescription>
        </CardHeader>
        <CardContent class="flex justify-center">
          <Button variant="outline" as-child>
            <RouterLink to="/">{{ t('team.invite.goHome') }}</RouterLink>
          </Button>
        </CardContent>
      </Card>

      <Card v-else-if="invitation.data.value" data-testid="invitation">
        <CardHeader class="items-center text-center">
          <MailCheck class="mb-2 size-8 text-primary-text" aria-hidden="true" />
          <CardTitle>{{
            t('team.invite.pageHeading', { name: invitation.data.value.workspace })
          }}</CardTitle>
          <CardDescription>
            {{
              t('team.invite.pageText', {
                who: invitation.data.value.invited_by ?? t('team.invite.someone'),
                role: t(`team.role.${invitation.data.value.role}`).toLowerCase(),
                email: invitation.data.value.email,
              })
            }}
          </CardDescription>
        </CardHeader>
        <CardContent class="grid gap-3">
          <!-- Sem sessão: entra ou cria a conta e volta para cá -->
          <template v-if="!session.isAuthenticated">
            <Button as-child>
              <RouterLink :to="{ name: 'register', query: { redirect: here } }">
                {{ t('team.invite.register') }}
              </RouterLink>
            </Button>
            <Button variant="outline" as-child>
              <RouterLink :to="{ name: 'login', query: { redirect: here } }">
                {{ t('team.invite.login') }}
              </RouterLink>
            </Button>
          </template>
          <template v-else-if="sameEmail">
            <Button
              data-testid="accept-invitation"
              :disabled="accept.isPending.value"
              @click="onAccept"
            >
              {{ accept.isPending.value ? t('team.invite.accepting') : t('team.invite.accept') }}
            </Button>
          </template>
          <template v-else>
            <p
              class="text-center text-sm text-muted-foreground"
              data-testid="invitation-other-account"
            >
              {{
                t('team.invite.otherAccount', {
                  current: session.user?.email ?? '',
                  email: invitation.data.value.email,
                })
              }}
            </p>
            <Button variant="outline" @click="switchAccount">{{
              t('team.invite.switchAccount')
            }}</Button>
          </template>
        </CardContent>
      </Card>
    </div>
  </main>
</template>
