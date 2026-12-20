import { execFileSync } from 'node:child_process';

// Runs once before the browser tests: the browser-test site (http://localhost:8401, the app-e2e service) starts from
// nothing, with the local people and the prepared content. It runs as www-data, the user Apache runs as, so the site can
// write every file the reset makes. Set E2E_BASE_URL to test another site without emptying anything.
export default function reset(): void {
    if (process.env['E2E_BASE_URL']) return;

    execFileSync('docker', ['compose', 'exec', '-T', '-u', 'www-data', 'app-e2e', 'php', 'artisan', 'e2e:reset'], {
        stdio: 'inherit',
        timeout: 180_000,
    });
}
