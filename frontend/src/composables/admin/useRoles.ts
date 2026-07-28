import { computed } from 'vue'
import { Role, UnitType, UserResponsibility } from '@/types'
import type { RoleWithPermissions } from '@/types'

export const ROLE_GROUPS = {
    clinical: {
        label: 'Clinique',
        roles: [
            Role.MEDECIN,
            Role.INFIRMIER,
            Role.SAGE_FEMME,
            Role.PHARMACIEN,
        ],
        color: 'teal',
    },
    admin: {
        label: 'Administration',
        roles: [
            Role.SUPER_ADMINISTRATEUR,
            Role.ADMINISTRATEUR,
            Role.DIRECTION,
            Role.SECRETAIRE,
            Role.CAISSIER,
            Role.COMPTABLE,
        ],
        color: 'violet',
    },
    tech: {
        label: 'Support',
        roles: [Role.INFORMATICIEN, Role.TECHNICIEN, Role.LABORANTIN, Role.TECHNICIEN_RADIO, Role.STAGIAIRE, Role.OBSERVATEUR],
        color: 'slate',
    },
}

export const ROLE_META: Record<Role, { label: string; group: 'clinical' | 'admin' | 'tech' }> = {
    [Role.SUPER_ADMINISTRATEUR]: { label: 'Super Administrateur', group: 'admin' },
    [Role.MEDECIN]: { label: 'Médecin', group: 'clinical' },
    [Role.INFIRMIER]: { label: 'Infirmier(e)', group: 'clinical' },
    [Role.SAGE_FEMME]: { label: 'Sage-femme', group: 'clinical' },
    [Role.LABORANTIN]: { label: 'Laborantin(e)', group: 'tech' },
    [Role.TECHNICIEN_RADIO]: { label: 'Technicien Radio', group: 'tech' },
    [Role.PHARMACIEN]: { label: 'Pharmacien(ne)', group: 'clinical' },
    [Role.CAISSIER]: { label: 'Caissier(e)', group: 'admin' },
    [Role.COMPTABLE]: { label: 'Comptable', group: 'admin' },
    [Role.SECRETAIRE]: { label: 'Secrétaire', group: 'admin' },
    [Role.ADMINISTRATEUR]: { label: 'Administrateur', group: 'admin' },
    [Role.DIRECTION]: { label: 'Direction', group: 'admin' },
    [Role.INFORMATICIEN]: { label: 'Informaticien(ne)', group: 'tech' },
    [Role.TECHNICIEN]: { label: 'Technicien(ne)', group: 'tech' },
    [Role.STAGIAIRE]: { label: 'Stagiaire', group: 'tech' },
    [Role.OBSERVATEUR]: { label: 'Observateur', group: 'tech' },
}

export const ROLE_BADGE_CLASSES: Record<'clinical' | 'admin' | 'tech', string> = {
    clinical: 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950 dark:text-teal-300',
    admin: 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-950 dark:text-violet-300',
    tech: 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300',
}

export function getRoleBadgeClass(role: string) {
    const meta = ROLE_META[role as Role]
    return meta ? ROLE_BADGE_CLASSES[meta.group] : ROLE_BADGE_CLASSES.tech
}

export function getRoleLabel(role: string) {
    return ROLE_META[role as Role]?.label ?? role
}

export type RoleGroup = 'clinical' | 'admin' | 'tech'

export const UNIT_TYPE_TO_ROLE_GROUP: Record<UnitType, RoleGroup> = {
    [UnitType.CLINIC]: 'clinical',
    [UnitType.ADMIN]: 'admin',
    [UnitType.MEDICO_TECHNIQUE]: 'tech',
}

export function getRoleGroup(role: string): RoleGroup | null {
    return ROLE_META[role as Role]?.group ?? null
}

export const ROLE_ALLOWED_UNIT_TYPES: Record<Role, UnitType[]> = {
    [Role.SUPER_ADMINISTRATEUR]: [UnitType.ADMIN],
    [Role.ADMINISTRATEUR]: [UnitType.ADMIN],
    [Role.DIRECTION]: [UnitType.ADMIN],
    [Role.SECRETAIRE]: [UnitType.ADMIN],
    [Role.CAISSIER]: [UnitType.ADMIN],
    [Role.COMPTABLE]: [UnitType.ADMIN],
    [Role.MEDECIN]: [UnitType.CLINIC],
    [Role.INFIRMIER]: [UnitType.CLINIC],
    [Role.SAGE_FEMME]: [UnitType.CLINIC],
    [Role.PHARMACIEN]: [UnitType.CLINIC],
    [Role.TECHNICIEN_RADIO]: [UnitType.MEDICO_TECHNIQUE],
    [Role.LABORANTIN]: [UnitType.MEDICO_TECHNIQUE],
    [Role.INFORMATICIEN]: [UnitType.MEDICO_TECHNIQUE],
    [Role.TECHNICIEN]: [UnitType.MEDICO_TECHNIQUE],
    [Role.STAGIAIRE]: [UnitType.CLINIC, UnitType.MEDICO_TECHNIQUE, UnitType.ADMIN],
    [Role.OBSERVATEUR]: [UnitType.CLINIC, UnitType.MEDICO_TECHNIQUE, UnitType.ADMIN],
}

export function getRoleGroupsForUnitTypes(types: Array<UnitType | null>): RoleGroup[] {
    return Array.from(
        new Set(
            types
                .filter((type): type is UnitType => Boolean(type))
                .map((type) => UNIT_TYPE_TO_ROLE_GROUP[type]),
        ),
    )
}

export function getAllowedRoleOptions(roles: RoleWithPermissions[], allowedTypes: UnitType[]): RoleWithPermissions[] {
    if (allowedTypes.length === 0) {
        return roles
    }

    return roles.filter((role) => {
        const allowedUnitTypes = ROLE_ALLOWED_UNIT_TYPES[role.name as Role]
        if (!allowedUnitTypes) {
            return true
        }

        return allowedUnitTypes.some((type) => allowedTypes.includes(type))
    })
}

export function getPermissionLabel(permission: string): string {
    return permission
        .replace(/_/g, ' ')
        .toLocaleLowerCase('fr')
        .replace(/(^|\s)\S/g, (char) => char.toLocaleUpperCase('fr'));
}

export const RESPONSIBILITY_LABELS: Record<UserResponsibility, string> = {
    [UserResponsibility.HEAD]: 'Chef de service',
    [UserResponsibility.DEPUTY_HEAD]: 'Adjoint chef de service',
    [UserResponsibility.SUPERVISOR]: 'Surveillant du service',
    [UserResponsibility.COORDINATOR]: 'Coordinateur',
    [UserResponsibility.MEMBER]: 'Membre',
    [UserResponsibility.INTERN]: 'Interne',
    [UserResponsibility.RESIDENT]: 'Résident',
    [UserResponsibility.OBSERVER]: 'Observateur',
}

export function getResponsibilityLabel(value: string | null | undefined) {
    if (!value) {
        return RESPONSIBILITY_LABELS[UserResponsibility.MEMBER]
    }

    return RESPONSIBILITY_LABELS[value as UserResponsibility] ?? value
}

export function useRoleOptions() {
    return computed(() =>
        Object.entries(ROLE_GROUPS).flatMap(([_, group]) =>
            group.roles.map((role) => ({
                value: role,
                label: getRoleLabel(role),
                group: group.label,
            })),
        ),
    )
}
