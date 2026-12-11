// A03:2025 Software Supply Chain Failures
// Procura sinais de risco no package-lock.json. Complementa o `npm audit`.
import { readFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';

const REGISTRO_OFICIAL = 'https://registry.npmjs.org/';

export function auditarLockfile(lock, { scriptsPermitidos = [] } = {}) {
  const alertas = [];

  for (const [caminho, pacote] of Object.entries(lock.packages ?? {})) {
    if (caminho === '' || pacote.link || pacote.inBundle) continue;
    const nome = caminho.split('node_modules/').pop();

    if (!pacote.resolved?.startsWith(REGISTRO_OFICIAL)) {
      alertas.push({ nome, motivo: 'fora do registro oficial' });
    }
    if (!pacote.integrity) {
      alertas.push({ nome, motivo: 'sem hash de integridade' });
    }
    if (pacote.hasInstallScript && !scriptsPermitidos.includes(nome)) {
      alertas.push({ nome, motivo: 'executa script na instalação' });
    }
  }

  return alertas;
}

// Uso no terminal ou no CI: node src/a03-cadeia-de-suprimentos.js
if (import.meta.url === pathToFileURL(process.argv[1] ?? '').href) {
  const lock = JSON.parse(readFileSync('package-lock.json', 'utf8'));
  const alertas = auditarLockfile(lock);
  console.log(alertas.length ? alertas : 'Nenhum alerta no lockfile.');
  process.exitCode = alertas.length ? 1 : 0;
}
