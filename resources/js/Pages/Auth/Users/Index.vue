<script setup lang="ts">
import { reactive } from 'vue'
import { router } from '@inertiajs/vue3'
import { route } from 'ziggy-js'

type ManagedUser = {
  id: string
  name: string
  email: string
  isActive: boolean
  role: string | null
}

const props = defineProps<{
  users: {
    data: ManagedUser[]
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
  roleOptions: Array<{ label: string; value: string }>
}>()

const selectedRoles = reactive<Record<string, string>>(
  Object.fromEntries(props.users.data.map(user => [user.id, user.role ?? 'paciente']))
)

const updateStatus = (user: ManagedUser) => {
  router.patch(route('admin.users.status', user.id), {
    is_active: !user.isActive
  }, { preserveScroll: true })
}

const updateRole = (user: ManagedUser) => {
  router.patch(route('admin.users.role', user.id), {
    role: selectedRoles[user.id]
  }, { preserveScroll: true })
}
</script>

<template>
  <UDashboardPanel id="users">
    <template #header>
      <UDashboardNavbar title="Usuarios">
        <template #leading>
          <UDashboardSidebarCollapse />
        </template>
      </UDashboardNavbar>
    </template>

    <template #body>
      <div class="space-y-4">
        <div class="grid gap-4 lg:hidden">
          <UCard v-for="user in users.data" :key="user.id">
            <div class="space-y-4">
              <div>
                <p class="font-semibold text-highlighted">{{ user.name }}</p>
                <p class="text-sm text-muted">{{ user.email }}</p>
              </div>

              <UBadge :color="user.isActive ? 'success' : 'neutral'" variant="subtle">
                {{ user.isActive ? 'Activo' : 'Inactivo' }}
              </UBadge>

              <div class="flex gap-2">
                <USelect v-model="selectedRoles[user.id]" :items="roleOptions" class="flex-1" />
                <UButton label="Guardar rol" variant="outline" @click="updateRole(user)" />
              </div>

              <UButton
                :label="user.isActive ? 'Desactivar' : 'Activar'"
                :color="user.isActive ? 'error' : 'success'"
                variant="soft"
                block
                @click="updateStatus(user)"
              />
            </div>
          </UCard>
        </div>

        <div class="hidden overflow-x-auto rounded-lg border border-default lg:block">
          <table class="w-full text-sm">
            <thead class="bg-elevated/50 text-left">
              <tr>
                <th class="px-4 py-3">Usuario</th>
                <th class="px-4 py-3">Estado</th>
                <th class="px-4 py-3">Rol</th>
                <th class="px-4 py-3 text-right">Acciones</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="user in users.data" :key="user.id" class="border-t border-default">
                <td class="px-4 py-3">
                  <p class="font-medium text-highlighted">{{ user.name }}</p>
                  <p class="text-muted">{{ user.email }}</p>
                </td>
                <td class="px-4 py-3">
                  <UBadge :color="user.isActive ? 'success' : 'neutral'" variant="subtle">
                    {{ user.isActive ? 'Activo' : 'Inactivo' }}
                  </UBadge>
                </td>
                <td class="px-4 py-3">
                  <USelect v-model="selectedRoles[user.id]" :items="roleOptions" class="w-48" />
                </td>
                <td class="px-4 py-3">
                  <div class="flex justify-end gap-2">
                    <UButton label="Guardar rol" variant="outline" @click="updateRole(user)" />
                    <UButton
                      :label="user.isActive ? 'Desactivar' : 'Activar'"
                      :color="user.isActive ? 'error' : 'success'"
                      variant="soft"
                      @click="updateStatus(user)"
                    />
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div v-if="users.last_page > 1" class="flex justify-end">
          <UPagination
            :page="users.current_page"
            :items-per-page="users.per_page"
            :total="users.total"
            @update:page="page => router.get(route('admin.users.index'), { page })"
          />
        </div>
      </div>
    </template>
  </UDashboardPanel>
</template>
