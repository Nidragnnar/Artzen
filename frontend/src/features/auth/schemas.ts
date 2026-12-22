import { z } from 'zod'
import { i18n } from '@/i18n'

const t = i18n.global.t

// Regras espelham o backend (RegisterRequest / LoginRequest)

// Senha nova: mesma regra do servidor (Password::defaults)
export function passwordField() {
  return z
    .string()
    .min(8, t('validation.min', { min: 8 }))
    .regex(/\p{L}/u, t('validation.passwordStrength'))
    .regex(/\d/, t('validation.passwordStrength'))
}

export function emailField() {
  return z.string().trim().min(1, t('validation.required')).email(t('validation.email'))
}
export function loginSchema() {
  return z.object({
    email: z.string().trim().min(1, t('validation.required')).email(t('validation.email')),
    password: z.string().min(1, t('validation.required')),
    remember: z.boolean(),
  })
}

export function registerSchema() {
  return z
    .object({
      name: z
        .string()
        .trim()
        .min(1, t('validation.required'))
        .max(120, t('validation.max', { max: 120 })),
      email: z.string().trim().min(1, t('validation.required')).email(t('validation.email')),
      password: passwordField(),
      password_confirmation: z.string().min(1, t('validation.required')),
      workspace_name: z
        .string()
        .trim()
        .max(120, t('validation.max', { max: 120 })),
      accept_terms: z.boolean().refine((v) => v, t('auth.register.termsRequired')),
    })
    .refine((data) => data.password === data.password_confirmation, {
      path: ['password_confirmation'],
      message: t('validation.passwordMatch'),
    })
}

export function forgotSchema() {
  return z.object({ email: emailField() })
}

export function resetSchema() {
  return z
    .object({
      password: passwordField(),
      password_confirmation: z.string().min(1, t('validation.required')),
    })
    .refine((data) => data.password === data.password_confirmation, {
      path: ['password_confirmation'],
      message: t('validation.passwordMatch'),
    })
}
