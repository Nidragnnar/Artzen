<script setup lang="ts">
import { computed, ref } from 'vue'

// Barras agrupadas num único eixo (nunca dois eixos). Cores por série, em ordem fixa (--chart-N).
// Passar o mouse ou focar uma coluna (Tab) mostra os valores; cada coluna tem descrição para leitores de tela.
export interface BarSeries {
  key: string
  label: string
  color: string // ex.: 'var(--chart-1)'
  values: number[]
}

const props = defineProps<{
  labels: string[]
  series: BarSeries[]
  format: (value: number) => string
  title: string
  height?: number
  integer?: boolean // contagens: grade só com números inteiros
}>()

const active = ref<number | null>(null)
const max = computed(() => {
  const top = Math.max(0, ...props.series.flatMap((s) => s.values))
  return props.integer && top > 0 ? Math.max(2, Math.ceil(top / 2) * 2) : top
})
// 3 linhas de grade discretas (0, metade, máximo)
const ticks = computed(() => (max.value > 0 ? [max.value, max.value / 2, 0] : [0]))
const pct = (v: number) => (max.value > 0 ? (v / max.value) * 100 : 0)
const describe = (i: number) =>
  `${props.labels[i]}: ${props.series.map((s) => `${s.label} ${props.format(s.values[i] ?? 0)}`).join(', ')}`
</script>

<template>
  <figure class="grid gap-3">
    <!-- Legenda só com 2 séries ou mais -->
    <figcaption
      v-if="series.length > 1"
      class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground"
    >
      <span v-for="s in series" :key="s.key" class="inline-flex items-center gap-1.5">
        <span class="size-2.5 rounded-sm" :style="{ background: s.color }" aria-hidden="true" />
        {{ s.label }}
      </span>
    </figcaption>

    <div
      class="relative"
      :style="{ height: `${height ?? 180}px` }"
      role="group"
      :aria-label="title"
    >
      <!-- Grade recessiva -->
      <div class="absolute inset-0 flex flex-col justify-between" aria-hidden="true">
        <div
          v-for="tick in ticks"
          :key="tick"
          class="flex items-center gap-2 border-t border-border/60 text-[10px] text-muted-foreground first:border-t-0"
        >
          <span class="-mt-3 bg-card pr-1">{{ format(tick) }}</span>
        </div>
      </div>

      <div class="absolute inset-0 top-3 flex items-end gap-1 border-b border-border pl-14">
        <div
          v-for="(label, i) in labels"
          :key="label"
          class="group relative flex h-full flex-1 cursor-default items-end justify-center gap-0.5 rounded-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
          :class="{ 'bg-secondary/40': active === i }"
          tabindex="0"
          role="img"
          :aria-label="describe(i)"
          @mouseenter="active = i"
          @mouseleave="active = null"
          @focus="active = i"
          @blur="active = null"
        >
          <div
            v-for="s in series"
            :key="s.key"
            class="w-full max-w-5 rounded-t-[4px] transition-[height] duration-300"
            :style="{
              height: `${pct(s.values[i] ?? 0)}%`,
              minHeight: (s.values[i] ?? 0) > 0 ? '2px' : '0',
              background: s.color,
            }"
          />
          <!-- Dica com os valores da coluna -->
          <div
            v-if="active === i"
            class="pointer-events-none absolute bottom-full z-10 mb-2 min-w-36 rounded-md border border-border bg-popover px-3 py-2 text-xs whitespace-nowrap text-popover-foreground shadow-md"
            :class="i > labels.length / 2 ? 'right-0' : 'left-0'"
          >
            <p class="mb-1 font-medium">{{ label }}</p>
            <p v-for="s in series" :key="s.key" class="flex items-center justify-between gap-3">
              <span class="inline-flex items-center gap-1.5 text-muted-foreground">
                <span class="size-2 rounded-sm" :style="{ background: s.color }" />
                {{ s.label }}
              </span>
              <span class="font-medium tabular-nums">{{ format(s.values[i] ?? 0) }}</span>
            </p>
          </div>
        </div>
      </div>
    </div>

    <div class="flex gap-1 pl-14 text-[10px] text-muted-foreground" aria-hidden="true">
      <span v-for="label in labels" :key="label" class="flex-1 truncate text-center">
        {{ label }}
      </span>
    </div>
  </figure>
</template>
