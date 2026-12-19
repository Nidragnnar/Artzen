import pluginVue from 'eslint-plugin-vue'
import { defineConfigWithVueTs, vueTsConfigs } from '@vue/eslint-config-typescript'
import skipFormatting from '@vue/eslint-config-prettier/skip-formatting'

export default defineConfigWithVueTs(
  { name: 'artzen/arquivos', files: ['**/*.{ts,mts,tsx,vue}'] },
  { name: 'artzen/ignorados', ignores: ['dist/**', 'coverage/**', 'src/components/ui/**'] },
  pluginVue.configs['flat/essential'],
  vueTsConfigs.recommended,
  skipFormatting,
)
