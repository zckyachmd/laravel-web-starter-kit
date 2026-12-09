import { readFile } from 'node:fs/promises';
import Ajv2020 from 'ajv/dist/2020.js';
import { parse } from 'yaml';

export const profileShellPath = '/api/v1/account/profile-shell';

export async function readProfileShellContract() {
    const contract = parse(await readFile(new URL('../../docs/contracts/account-v1.openapi.yaml', import.meta.url), 'utf8'));
    const responses = contract.paths[profileShellPath].get.responses;
    const schema = responses['200'].content['application/json'].schema;
    const ajv = new Ajv2020({ strict: false });
    ajv.addSchema(contract, 'account-v1');
    const validate = ajv.compile({
        ...schema,
        properties: { data: { $ref: `account-v1${schema.properties.data.$ref}` } },
    });

    return {
        statuses: Object.keys(responses).map(Number),
        assertSuccess(payload) {
            if (!validate(payload)) {
                throw new Error(`ProfileShell JSON failed OpenAPI validation: ${ajv.errorsText(validate.errors)}`);
            }
        },
    };
}
