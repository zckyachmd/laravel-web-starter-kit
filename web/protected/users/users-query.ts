import type { operations } from '../../shared/api/generated/users-v1';

export const usersPath = '/admin/users';

type ListUsers = operations['listUsers'];
export type UsersQuery = NonNullable<ListUsers['parameters']['query']>;
export type UsersPageData = ListUsers['responses'][200]['content']['application/json'];
type QueryField = keyof UsersQuery;

export const statuses = ['active', 'inactive'] as const satisfies readonly UsersQuery['status'][];
export const roles = ['super-admin', 'admin', 'user'] as const satisfies readonly UsersQuery['role'][];
export const sorts = ['name', 'last_login'] as const satisfies readonly UsersQuery['sort'][];
export const directions = ['asc', 'desc'] as const satisfies readonly UsersQuery['dir'][];
export const pageSizes = [10, 25, 50] as const satisfies readonly UsersQuery['per_page'][];

const parse = {
    q: (value: string) => [...value].length <= 100 ? value : undefined,
    status: (value: string) => statuses.find((status) => status === value),
    role: (value: string) => roles.find((role) => role === value),
    sort: (value: string) => sorts.find((sort) => sort === value),
    dir: (value: string) => directions.find((direction) => direction === value),
    per_page: (value: string) => pageSizes.find((size) => String(size) === value),
    page: (value: string) => /^[1-9][0-9]{0,4}$/.test(value) && Number(value) <= 10000 ? Number(value) : undefined,
} satisfies { [Field in QueryField]: (value: string) => UsersQuery[Field] };

export function readUsersQuery(params: URLSearchParams) {
    const query: UsersQuery = {};
    const fields: QueryField[] = [];
    const arrayFields = new Set([...params.keys()].map((key) => /^([^[]+)\[/.exec(key)?.[1]));

    function read<Field extends QueryField>(field: Field, parseField: (value: string) => UsersQuery[Field]) {
        const values = params.getAll(field);
        const raw = values[0] ?? '';
        const value = field === 'q' ? raw.trim() : raw;
        const parsed = value === '' ? undefined : parseField(value);

        if (values.length > 1 || arrayFields.has(field) || (value !== '' && parsed === undefined)) {
            fields.push(field);
        } else if (parsed !== undefined) {
            query[field] = parsed;
        }
    }

    for (const field of ['q', 'status', 'role', 'sort', 'dir', 'per_page', 'page'] as const) {
        read(field, parse[field]);
    }

    if (fields.length) {
        delete query.page;
    }

    return { query, fields };
}

export function usersSearch(query: UsersQuery): string {
    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(query)) {
        if (value !== undefined && (key !== 'page' || value !== 1)) {
            params.set(key, String(value));
        }
    }

    params.sort();

    return params.size ? `?${params}` : '';
}

export function sortDirection(query: UsersQuery) {
    return query.dir ?? (query.sort === 'last_login' ? 'desc' : 'asc');
}
