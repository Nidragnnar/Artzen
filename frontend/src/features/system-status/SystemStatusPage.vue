<script setup lang="ts">
import { computed } from 'vue'
import { Database, HardDrive, Moon, RefreshCw, Sun, Zap } from 'lucide-vue-next'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { usePreferencesStore } from '@/stores/preferences'
import type { ServiceCheck } from '@/types/api'
import { useHealthQuery } from './api'

// Tela da Fase 0: mostra o estado real dos serviços, vindo de GET /api/v1/health
const preferences = usePreferencesStore()
const { data, error, isPending, isFetching, refetch } = useHealthQuery()

const services = computed(() => {
  if (!data.value) return []
  const s = data.value.services
  return [
    {
      key: 'database',
      label: 'Banco de dados',
      detail: 'PostgreSQL',
      icon: Database,
      check: s.database,
    },
    { key: 'redis', label: 'Cache e filas', detail: 'Redis', icon: Zap, check: s.redis },
    { key: 'storage', label: 'Armazenamento', detail: 'S3', icon: HardDrive, check: s.storage },
  ]
})

const checkedAt = computed(() =>
  data.value ? new Date(data.value.checked_at).toLocaleTimeString('pt-BR') : '',
)

function latency(check: ServiceCheck) {
  return check.latency_ms === null ? '—' : `${check.latency_ms} ms`
}
</script>

<template>
  <main class="mx-auto flex min-h-svh max-w-2xl flex-col justify-center gap-6 px-4 py-10">
    <header class="flex items-start justify-between gap-4">
      <div>
        <p class="text-sm font-medium text-primary">ArtistHub</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">Status do sistema</h1>
        <p class="mt-1 text-sm text-muted-foreground">
          Verificação dos serviços da fundação. Dados reais da API.
        </p>
      </div>
      <Button
        variant="outline"
        size="icon"
        :aria-label="preferences.theme === 'dark' ? 'Usar tema claro' : 'Usar tema escuro'"
        @click="preferences.toggleTheme()"
      >
        <Sun v-if="preferences.theme === 'dark'" />
        <Moon v-else />
      </Button>
    </header>

    <Card>
      <CardHeader class="flex flex-row items-center justify-between gap-4">
        <div>
          <CardTitle>Serviços</CardTitle>
          <CardDescription v-if="data">
            {{ data.app.name }} {{ data.app.version }} · {{ data.app.environment }} · verificado às
            {{ checkedAt }}
          </CardDescription>
        </div>
        <Button variant="secondary" size="sm" :disabled="isFetching" @click="refetch()">
          <RefreshCw :class="{ 'animate-spin': isFetching }" />
          Verificar
        </Button>
      </CardHeader>

      <CardContent>
        <!-- Carregando -->
        <ul v-if="isPending" class="divide-y divide-border" aria-busy="true">
          <li v-for="n in 3" :key="n" class="flex items-center gap-3 py-3">
            <Skeleton class="size-9 rounded-md" />
            <div class="flex-1 space-y-2">
              <Skeleton class="h-4 w-32" />
              <Skeleton class="h-3 w-20" />
            </div>
            <Skeleton class="h-5 w-16 rounded-full" />
          </li>
        </ul>

        <!-- API inacessível -->
        <div
          v-else-if="error"
          role="alert"
          class="rounded-lg border border-destructive/40 bg-destructive/10 p-4"
        >
          <p class="font-medium text-destructive">Não foi possível consultar a API.</p>
          <p class="mt-1 text-sm text-muted-foreground">{{ error.message }}</p>
        </div>

        <!-- Resultado -->
        <ul v-else class="divide-y divide-border">
          <li v-for="service in services" :key="service.key" class="flex items-center gap-3 py-3">
            <div class="flex size-9 items-center justify-center rounded-md bg-secondary">
              <component :is="service.icon" class="size-4 text-muted-foreground" />
            </div>
            <div class="flex-1">
              <p class="text-sm font-medium">{{ service.label }}</p>
              <p class="text-xs text-muted-foreground">
                {{ service.detail }} · {{ latency(service.check) }}
              </p>
            </div>
            <Badge
              v-if="service.check.status === 'ok'"
              class="bg-success/15 text-success"
              :data-testid="`status-${service.key}`"
            >
              Operando
            </Badge>
            <Badge v-else variant="destructive" :data-testid="`status-${service.key}`"
              >Falhou</Badge
            >
          </li>
        </ul>
      </CardContent>
    </Card>
  </main>
</template>
