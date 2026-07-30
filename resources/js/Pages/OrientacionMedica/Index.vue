<script setup lang="ts">
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import FormField from '../../components/FormField.vue'

type ResultadoOrientacion = {
  especialidad: string
  prioridad: string
  motivoBreve: string
  advertencia: string
  codigosAlerta: string[]
}

const props = defineProps<{
  resultado: ResultadoOrientacion | null
}>()

const form = useForm({
  edad: null as number | null,
  genero: null as string | null,
  sintomasPrincipales: [''],
  duracionCantidad: 1,
  duracionUnidad: 'dias',
  nivelDolor: 0,
  tieneFiebre: false,
  dificultadRespiratoria: false,
  dolorToracico: false,
  antecedentesRelevantes: '',
  urgenciaPercibida: 'baja',
  observaciones: ''
})

const generos = [
  { label: 'Femenino', value: 'femenino' },
  { label: 'Masculino', value: 'masculino' },
  { label: 'Otro', value: 'otro' },
  { label: 'Prefiero no especificar', value: 'no_especificado' }
]

const unidadesDuracion = [
  { label: 'Horas', value: 'horas' },
  { label: 'Días', value: 'dias' },
  { label: 'Semanas', value: 'semanas' },
  { label: 'Meses', value: 'meses' }
]

const urgencias = [
  { label: 'Baja', value: 'baja' },
  { label: 'Media', value: 'media' },
  { label: 'Alta', value: 'alta' },
  { label: 'Emergencia', value: 'emergencia' }
]

const especialidades: Record<string, string> = {
  medicina_general: 'Medicina general',
  pediatria: 'Pediatría',
  ginecologia: 'Ginecología',
  cardiologia: 'Cardiología',
  dermatologia: 'Dermatología',
  traumatologia: 'Traumatología',
  odontologia: 'Odontología',
  psicologia: 'Psicología',
  emergencia: 'Emergencia'
}

const prioridades: Record<string, string> = {
  baja: 'Baja',
  media: 'Media',
  alta: 'Alta',
  emergencia: 'Emergencia'
}

const esEmergencia = computed(() => props.resultado?.prioridad === 'emergencia')

const errorFor = (campo: string) => {
  const errorDirecto = (form.errors as Record<string, string>)[campo]
  if (errorDirecto) return errorDirecto

  return Object.entries(form.errors).find(([clave]) => clave.startsWith(`${campo}.`))?.[1]
}

const agregarSintoma = () => {
  if (form.sintomasPrincipales.length < 10) form.sintomasPrincipales.push('')
}

const quitarSintoma = (indice: number) => {
  if (form.sintomasPrincipales.length > 1) form.sintomasPrincipales.splice(indice, 1)
}

const enviar = () => {
  form.post(route('orientacion-medica.store'), {
    preserveScroll: true
  })
}
</script>

<template>
  <UDashboardPanel id="orientacion-medica">
    <template #header>
      <UDashboardNavbar title="Orientación médica">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <div class="mx-auto grid w-full max-w-6xl gap-6 p-4 lg:grid-cols-[minmax(0,1fr)_22rem] lg:p-6">
        <UCard>
          <template #header>
            <div>
              <h1 class="text-xl font-semibold text-highlighted">Orientación por síntomas</h1>
              <p class="mt-1 text-sm text-muted">
                Describa los síntomas para recibir una orientación de especialidad. Este formulario no genera diagnósticos.
              </p>
            </div>
          </template>

          <form class="space-y-6" @submit.prevent="enviar">
            <div class="grid gap-5 md:grid-cols-2">
              <FormField label="Edad" name="edad" required :error="errorFor('edad')">
                <UInput v-model.number="form.edad" type="number" min="0" max="120" class="w-full" />
              </FormField>

              <FormField label="Género (opcional)" name="genero" :error="errorFor('genero')">
                <USelect
                  v-model="form.genero"
                  :items="generos"
                  placeholder="Seleccione una opción"
                  class="w-full"
                />
              </FormField>
            </div>

            <FormField
              label="Síntomas principales"
              name="sintomasPrincipales"
              required
              hint="Puede registrar hasta diez síntomas. No incluya datos de contacto ni identificadores."
              :error="errorFor('sintomasPrincipales')"
            >
              <div class="space-y-2">
                <div v-for="(_, indice) in form.sintomasPrincipales" :key="indice" class="flex gap-2">
                  <UInput
                    v-model="form.sintomasPrincipales[indice]"
                    :placeholder="`Síntoma ${indice + 1}`"
                    class="flex-1"
                  />
                  <UButton
                    v-if="form.sintomasPrincipales.length > 1"
                    type="button"
                    icon="i-lucide-x"
                    color="neutral"
                    variant="ghost"
                    aria-label="Quitar síntoma"
                    @click="quitarSintoma(indice)"
                  />
                </div>
                <UButton
                  type="button"
                  label="Agregar síntoma"
                  icon="i-lucide-plus"
                  color="neutral"
                  variant="outline"
                  :disabled="form.sintomasPrincipales.length >= 10"
                  @click="agregarSintoma"
                />
              </div>
            </FormField>

            <div class="grid gap-5 md:grid-cols-2">
              <FormField
                label="Duración"
                name="duracionCantidad"
                required
                :error="errorFor('duracionCantidad') || errorFor('duracionUnidad')"
              >
                <div class="grid grid-cols-[1fr_9rem] gap-2">
                  <UInput v-model.number="form.duracionCantidad" type="number" min="1" max="365" />
                  <USelect v-model="form.duracionUnidad" :items="unidadesDuracion" />
                </div>
              </FormField>

              <FormField label="Urgencia percibida" name="urgenciaPercibida" required :error="errorFor('urgenciaPercibida')">
                <USelect v-model="form.urgenciaPercibida" :items="urgencias" class="w-full" />
              </FormField>
            </div>

            <FormField label="Nivel de dolor" name="nivelDolor" required :error="errorFor('nivelDolor')">
              <div class="flex items-center gap-4">
                <input v-model.number="form.nivelDolor" type="range" min="0" max="10" class="w-full accent-primary" />
                <span class="w-10 rounded-md bg-elevated px-2 py-1 text-center font-semibold">{{ form.nivelDolor }}</span>
              </div>
            </FormField>

            <div class="grid gap-3 rounded-lg border border-default p-4 md:grid-cols-3">
              <FormField name="tieneFiebre" :error="errorFor('tieneFiebre')">
                <UCheckbox v-model="form.tieneFiebre" label="Presenta fiebre" />
              </FormField>
              <FormField name="dificultadRespiratoria" :error="errorFor('dificultadRespiratoria')">
                <UCheckbox v-model="form.dificultadRespiratoria" label="Dificultad respiratoria" />
              </FormField>
              <FormField name="dolorToracico" :error="errorFor('dolorToracico')">
                <UCheckbox v-model="form.dolorToracico" label="Dolor en el pecho" />
              </FormField>
            </div>

            <div class="grid gap-5 md:grid-cols-2">
              <FormField label="Antecedentes relevantes (opcional)" name="antecedentesRelevantes" :error="errorFor('antecedentesRelevantes')">
                <UTextarea v-model="form.antecedentesRelevantes" :rows="4" maxlength="500" class="w-full" />
              </FormField>

              <FormField label="Observaciones (opcional)" name="observaciones" :error="errorFor('observaciones')">
                <UTextarea v-model="form.observaciones" :rows="4" maxlength="500" class="w-full" />
              </FormField>
            </div>

            <div class="flex justify-end border-t border-default pt-5">
              <UButton
                type="submit"
                label="Generar orientación"
                icon="i-lucide-stethoscope"
                :loading="form.processing"
                :disabled="form.processing"
              />
            </div>
          </form>
        </UCard>

        <aside class="space-y-4">
          <div
            v-if="resultado"
            class="rounded-xl border p-5 shadow-sm"
            :class="esEmergencia ? 'border-error bg-error/10' : 'border-primary/30 bg-primary/5'"
          >
            <div class="flex items-start justify-between gap-3">
              <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">Especialidad sugerida</p>
                <h2 class="mt-1 text-2xl font-bold text-highlighted">
                  {{ especialidades[resultado.especialidad] ?? resultado.especialidad }}
                </h2>
              </div>
              <UBadge :color="esEmergencia ? 'error' : 'primary'" variant="subtle">
                {{ prioridades[resultado.prioridad] ?? resultado.prioridad }}
              </UBadge>
            </div>

            <p class="mt-4 text-sm leading-6 text-toned">{{ resultado.motivoBreve }}</p>

            <div class="mt-5 rounded-lg border border-warning/40 bg-warning/10 p-4">
              <p class="text-sm font-semibold text-highlighted">Advertencia importante</p>
              <p class="mt-1 text-sm leading-5 text-toned">{{ resultado.advertencia }}</p>
            </div>
          </div>

          <UCard v-else>
            <div class="py-5 text-center">
              <UIcon name="i-lucide-clipboard-heart" class="mx-auto size-10 text-muted" />
              <p class="mt-3 font-medium text-highlighted">Aún no hay una orientación</p>
              <p class="mt-1 text-sm text-muted">Complete el formulario para visualizar el resultado aquí.</p>
            </div>
          </UCard>

          <div class="rounded-lg border border-default bg-elevated/40 p-4 text-sm text-muted">
            Si presenta dificultad respiratoria, dolor en el pecho o considera que es una emergencia, busque atención presencial inmediata.
          </div>
        </aside>
      </div>
    </template>
  </UDashboardPanel>
</template>
