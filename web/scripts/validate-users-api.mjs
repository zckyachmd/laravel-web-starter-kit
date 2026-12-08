import { readFile } from 'node:fs/promises';
import Ajv2020 from 'ajv/dist/2020.js';
import addFormats from 'ajv-formats';
import { parse } from 'yaml';

const contract = parse(await readFile(new URL('../../docs/contracts/users-v1.openapi.yaml', import.meta.url), 'utf8'));
const fixture = JSON.parse(await readFile(new URL('../../docs/contracts/fixtures/users-api-responses.json', import.meta.url), 'utf8'));
const responses = contract.paths['/api/v1/users'].get.responses;
const ajv = new Ajv2020({ allErrors: true, strict: false });
addFormats(ajv);
ajv.addSchema(contract, 'users-v1');
const validators = new Map(Object.entries(responses).map(([status, response]) => [
    Number(status),
    ajv.compile({ $ref: `users-v1${response.content['application/json'].schema.$ref}` }),
]));

async function validateResponse(response, expectedStatus) {
    if (expectedStatus !== undefined && response.status !== expectedStatus) {
        throw new Error(`Expected HTTP ${expectedStatus}, received ${response.status}`);
    }

    const validate = validators.get(response.status);
    if (!validate) throw new Error(`HTTP ${response.status} is not declared by the OpenAPI contract`);
    if (!/^application\/json(?:\s*;|$)/i.test(response.headers.get('content-type') ?? '')) {
        throw new Error(`HTTP ${response.status} did not return application/json`);
    }
    if (!/(^|,)\s*no-store\s*(,|$)/i.test(response.headers.get('cache-control') ?? '')) {
        throw new Error(`HTTP ${response.status} did not return Cache-Control: no-store`);
    }

    const body = await response.json();
    if (!validate(body)) {
        throw new Error(`HTTP ${response.status} body failed OpenAPI validation: ${ajv.errorsText(validate.errors)}`);
    }
}

function fixtureResponse(sample) {
    return new Response(JSON.stringify(sample.body), {
        status: sample.status,
        headers: { 'Cache-Control': 'no-store, private', 'Content-Type': 'application/json' },
    });
}

async function validateMock() {
    for (const sample of fixture.responses) {
        await validateResponse(fixtureResponse(sample), sample.status);
    }
    for (const sample of fixture.rejections) {
        const validate = validators.get(sample.status);
        if (validate(sample.body)) throw new Error(`Fixture '${sample.name}' unexpectedly passed validation`);
    }

    console.log(`Validated ${fixture.responses.length} HTTP mock responses and ${fixture.rejections.length} rejection fixtures against docs/contracts/users-v1.openapi.yaml`);
}

async function validateLive() {
    if (!process.env.USERS_API_URL) throw new Error('USERS_API_URL is required, for example http://127.0.0.1:8419/api/v1/users');
    const url = new URL(process.env.USERS_API_URL);
    const cookie = process.env.USERS_API_COOKIE;
    if (!['http:', 'https:'].includes(url.protocol) || url.username || url.password || url.pathname !== '/api/v1/users') {
        throw new Error('USERS_API_URL must be the HTTP(S) /api/v1/users endpoint without URL credentials');
    }
    if (cookie && (!['localhost', '127.0.0.1', '[::1]'].includes(url.hostname))) {
        throw new Error('A test session cookie may only be sent to a local disposable endpoint');
    }

    const expectedStatus = Number(process.env.USERS_API_EXPECTED_STATUS ?? (cookie ? 200 : 401));
    if (!validators.has(expectedStatus)) throw new Error('USERS_API_EXPECTED_STATUS must be declared in OpenAPI');
    const headers = { Accept: 'application/json', ...(cookie ? { Cookie: cookie } : {}) };
    const response = await fetch(url, { headers, redirect: 'error', signal: AbortSignal.timeout(10_000) });
    await validateResponse(response, expectedStatus);
    console.log(`Validated live ${response.status} response from ${url.origin}${url.pathname}`);
}

if (process.argv.includes('--mock')) await validateMock();
else if (process.argv.includes('--live')) await validateLive();
else throw new Error('Choose --mock or --live');
