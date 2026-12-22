import { z } from 'zod'
import { emailField, passwordField } from '@/features/auth/schemas'
import { i18n } from '@/i18n'

const t = i18n.global.t

// Regras espelham o backend (ProfileController)
export function profileSchema() {
  return z.object({
    name: z
      .string()
      .trim()
      .min(1, t('validation.required'))
      .max(120, t('validation.max', { max: 120 })),
  })
}

export function emailChangeSchema() {
  return z.object({
    email: emailField(),
    current_password: z.string().min(1, t('validation.required')),
  })
}

export function passwordChangeSchema() {
  return z
    .object({
      current_password: z.string().min(1, t('validation.required')),
      password: passwordField(),
      password_confirmation: z.string().min(1, t('validation.required')),
    })
    .refine((data) => data.password === data.password_confirmation, {
      path: ['password_confirmation'],
      message: t('validation.passwordMatch'),
    })
}
