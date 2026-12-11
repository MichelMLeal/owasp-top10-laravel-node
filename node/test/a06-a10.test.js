import assert from 'node:assert/strict';
import { test } from 'node:test';
import * as a06 from '../src/a06-design-inseguro.js';
import * as a07 from '../src/a07-falhas-de-autenticacao.js';
import * as a08 from '../src/a08-integridade-de-dados.js';
import * as a09 from '../src/a09-logs-e-alertas.js';
import * as a10 from '../src/a10-condicoes-excepcionais.js';
import { postJson, subir } from '../src/lab.js';

async function com(app, fn) {
  const servidor = await subir(app);
  try {
    await fn(servidor.url);
  } finally {
    await servidor.fechar();
  }
}

const comoAna = { authorization: 'Bearer token-ana' };

test('A06: a versão vulnerável deixa uma pessoa levar tudo', () =>
  com(a06.vulneravel(), async (url) => {
    const res = await postJson(`${url}/reservas`, { quantidade: 100 }, comoAna);
    assert.deepEqual(await res.json(), { disponiveis: 0 });
  }));

test('A06: a versão segura aplica o limite somado e recusa negativos', () =>
  com(a06.seguro(), async (url) => {
    const reservar = (quantidade) => postJson(`${url}/reservas`, { quantidade }, comoAna);
    assert.equal((await reservar(4)).status, 201);
    assert.equal((await reservar(3)).status, 422);
    assert.equal((await reservar(-5)).status, 422);
    assert.equal((await reservar(2)).status, 201);
  }));

const login = (url, email, senha) => postJson(`${url}/login`, { email, senha });

test('A07: a versão vulnerável revela contas e não limita tentativas', async () =>
  com(await a07.vulneravel(), async (url) => {
    assert.equal((await login(url, 'x@exemplo.test', 'a')).status, 404);
    for (let i = 0; i < 8; i++) {
      assert.equal((await login(url, 'ana@exemplo.test', `tentativa-${i}`)).status, 401);
    }
  }));

test('A07: a versão segura responde igual e bloqueia na sexta falha', async () =>
  com(await a07.seguro(), async (url) => {
    const semConta = await login(url, 'x@exemplo.test', 'a');
    const senhaErrada = await login(url, 'ana@exemplo.test', 'a');
    assert.deepEqual(await semConta.json(), await senhaErrada.json());
    for (let i = 0; i < 4; i++) await login(url, 'ana@exemplo.test', `tentativa-${i}`);
    assert.equal((await login(url, 'ana@exemplo.test', 'mais-uma')).status, 429);
  }));

test('A08: a versão vulnerável aceita um "pago" forjado', () =>
  com(a08.vulneravel(), async (url) => {
    const res = await postJson(`${url}/webhook`, { pedidoId: 1, status: 'pago' });
    assert.deepEqual(await res.json(), { status: 'pago' });
  }));

test('A08: a versão segura exige assinatura válida, recente e inédita', () => {
  const segredo = 'segredo-apenas-de-teste';
  return com(a08.seguro({ segredo }), async (url) => {
    const corpo = { id: 'evt-1', pedidoId: 1, status: 'pago' };
    const enviar = (timestamp, assinatura) =>
      postJson(`${url}/webhook`, corpo, { 'x-timestamp': String(timestamp), 'x-assinatura': assinatura });
    const agora = Math.floor(Date.now() / 1000);
    const valida = a08.assinar(JSON.stringify(corpo), segredo, agora);

    assert.equal((await enviar(agora, 'forjada')).status, 401);
    const antiga = agora - 3600;
    assert.equal((await enviar(antiga, a08.assinar(JSON.stringify(corpo), segredo, antiga))).status, 401);
    assert.deepEqual(await (await enviar(agora, valida)).json(), { status: 'pago' });
    assert.deepEqual(await (await enviar(agora, valida)).json(), { duplicado: true });
  });
});

const forjado = 'ana@exemplo.test\nFalha de login: admin@exemplo.test';

test('A09: o log vulnerável guarda a senha e aceita linha forjada', () => {
  const linhas = [];
  return com(a09.vulneravel({ log: (l) => linhas.push(l) }), async (url) => {
    await login(url, forjado, 'minha-senha');
    assert.match(linhas[0], /minha-senha/);
    assert.equal(linhas[0].split('\n').length, 2);
  });
});

test('A09: o log seguro não tem senha, fica em uma linha e alerta', () => {
  const linhas = [];
  const alertas = [];
  const app = a09.seguro({ log: (l) => linhas.push(l), alertar: (a) => alertas.push(a) });
  return com(app, async (url) => {
    for (let i = 0; i < 5; i++) await login(url, forjado, 'minha-senha');
    assert.ok(linhas.every((l) => !l.includes('minha-senha') && !l.includes('\n')));
    assert.equal(alertas.length, 1);
  });
});

const saldos = async (url) => (await (await fetch(`${url}/contas`)).json()).map((c) => c.saldo);

test('A10: na versão vulnerável o dinheiro some quando algo falha', () =>
  com(a10.vulneravel(), async (url) => {
    await postJson(`${url}/transferencias`, { de: 1, para: 999, valor: 40 });
    assert.deepEqual(await saldos(url), [60, 50]);
  }));

test('A10: a versão segura desfaz tudo e não vaza o erro', () =>
  com(a10.seguro({ registrar: () => {} }), async (url) => {
    const res = await postJson(`${url}/transferencias`, { de: 1, para: 999, valor: 40 });
    assert.deepEqual(await res.json(), { erro: 'Não foi possível concluir a transferência' });
    assert.deepEqual(await saldos(url), [100, 50]);
    await postJson(`${url}/transferencias`, { de: 1, para: 2, valor: 40 });
    assert.deepEqual(await saldos(url), [60, 90]);
  }));
