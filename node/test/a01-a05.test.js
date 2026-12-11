import assert from 'node:assert/strict';
import { test } from 'node:test';
import * as a01 from '../src/a01-controle-de-acesso.js';
import * as a02 from '../src/a02-configuracao-insegura.js';
import { auditarLockfile } from '../src/a03-cadeia-de-suprimentos.js';
import * as a04 from '../src/a04-falhas-criptograficas.js';
import * as a05 from '../src/a05-injecao.js';
import { subir } from '../src/lab.js';

async function com(app, fn) {
  const servidor = await subir(app);
  try {
    await fn(servidor.url);
  } finally {
    await servidor.fechar();
  }
}

const comoAna = { headers: { authorization: 'Bearer token-ana' } };

test('A01: na versão vulnerável, Ana lê o pedido do Bruno', () =>
  com(a01.vulneravel(), async (url) => {
    const res = await fetch(`${url}/pedidos/11`, comoAna);
    assert.equal(res.status, 200);
    assert.equal((await res.json()).donoId, 2);
  }));

test('A01: na versão segura, só o dono lê o pedido', () =>
  com(a01.seguro(), async (url) => {
    assert.equal((await fetch(`${url}/pedidos/11`, comoAna)).status, 404);
    assert.equal((await fetch(`${url}/pedidos/10`, comoAna)).status, 200);
    assert.equal((await fetch(`${url}/pedidos/10`)).status, 401);
  }));

test('A02: a versão vulnerável expõe stack trace e tecnologia', () =>
  com(a02.vulneravel(), async (url) => {
    const res = await fetch(`${url}/relatorio`);
    assert.match(await res.text(), /db-interno/);
    assert.equal(res.headers.get('x-powered-by'), 'Express');
  }));

test('A02: a versão segura esconde detalhes e envia headers', () =>
  com(a02.seguro({ registrar: () => {} }), async (url) => {
    const res = await fetch(`${url}/relatorio`);
    assert.equal(res.status, 500);
    assert.deepEqual(await res.json(), { erro: 'Erro interno' });
    assert.equal(res.headers.get('x-powered-by'), null);
    assert.equal(res.headers.get('x-content-type-options'), 'nosniff');
    assert.ok(res.headers.get('content-security-policy'));
  }));

test('A03: aponta pacote de origem estranha, sem hash e com script', () => {
  const lock = {
    packages: {
      '': { name: 'app' },
      'node_modules/pacote-suspeito': {
        resolved: 'https://downloads.exemplo.test/pacote.tgz',
        hasInstallScript: true,
      },
    },
  };
  assert.deepEqual(
    auditarLockfile(lock).map((a) => a.motivo),
    ['fora do registro oficial', 'sem hash de integridade', 'executa script na instalação'],
  );
});

test('A03: não alerta sobre pacote íntegro do registro oficial', () => {
  const lock = {
    packages: {
      'node_modules/exemplo': {
        resolved: 'https://registry.npmjs.org/exemplo/-/exemplo-1.0.0.tgz',
        integrity: 'sha512-exemplo',
      },
    },
  };
  assert.deepEqual(auditarLockfile(lock), []);
});

test('A04: MD5 repete o hash de senhas iguais', () => {
  assert.equal(a04.vulneravel.gerar('123456'), a04.vulneravel.gerar('123456'));
});

test('A04: scrypt com sal gera hashes diferentes e confere a senha', async () => {
  const um = await a04.seguro.gerar('123456');
  const dois = await a04.seguro.gerar('123456');
  assert.notEqual(um, dois);
  assert.equal(await a04.seguro.conferir('123456', um), true);
  assert.equal(await a04.seguro.conferir('errada', um), false);
});

const injecao = encodeURIComponent("' OR '1'='1");

test('A05: a injeção retorna todos os usuários na versão vulnerável', () =>
  com(a05.vulneravel(), async (url) => {
    const res = await fetch(`${url}/usuarios?email=${injecao}`);
    assert.equal((await res.json()).length, 2);
  }));

test('A05: a versão segura trata a injeção como texto', () =>
  com(a05.seguro(), async (url) => {
    const ataque = await fetch(`${url}/usuarios?email=${injecao}`);
    assert.deepEqual(await ataque.json(), []);
    const normal = await fetch(`${url}/usuarios?email=ana@exemplo.test`);
    assert.equal((await normal.json()).length, 1);
  }));
