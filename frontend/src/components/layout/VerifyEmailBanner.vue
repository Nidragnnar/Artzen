<script setup lang="ts">
import { MailWarning } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { RouterLink, useRoute } from 'vue-router'
import { Button } from '@/components/ui/button'
import { useResendVerification } from '@/features/account/useVerification'
import { useSessionStore } from '@/stores/session'

// Aviso para confirmar o e-mail (some na página Conta, que mostra o mesmo com mais detalhe)
const { t } = useI18n()
const route = useRoute()
const session = useSessionStore()
const { sending, resend } = useResendVerification()

const visible = computed(
  () => session.user !== null && !session.user.email_verified && route.name !== 'account',
)
</script>

<template>
  <div
    v-if="visible"
    class="flex flex-wrap items-center gap-x-3 gap-y-2 border-b border-warning/30 bg-warning/10 px-4 py-2 text-sm"
    role="status"
    data-testid="verify-banner"
  >
    <MailWarning class="size-4 shrink-0 text-warning" aria-hidden="true" />
    <!-- basis-56: em tela estreita os botões descem para a linha de baixo -->
    <p class="min-w-0 flex-1 basis-56 break-words">
      {{ t('account.banner.text', { email: session.user?.email }) }}
    </p>
    <div class="flex items-center gap-1">
      <Button size="sm" variant="ghost" class="h-7" :disabled="sending" @click="resend">
        {{ t('account.banner.resend') }}
      </Button>
      <Button size="sm" variant="ghost" class="h-7" as-child>
        <RouterLink :to="{ name: 'account' }">{{ t('account.banner.manage') }}</RouterLink>
      </Button>
    </div>
  </div>
</template>
