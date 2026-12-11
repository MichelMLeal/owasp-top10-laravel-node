// A04:2025 Cryptographic Failures (armazenamento de senhas)
import { createHash, randomBytes, scrypt, timingSafeEqual } from 'node:crypto';
import { promisify } from 'node:util';

const scryptAsync = promisify(scrypt);
const PARAMETROS = { N: 2 ** 17, r: 8, p: 1, maxmem: 256 * 1024 * 1024 };

export const vulneravel = {
  // FALHA: MD5 é rápido e sem sal; senhas iguais geram hashes iguais
  gerar: (senha) => createHash('md5').update(senha).digest('hex'),
};

export const seguro = {
  async gerar(senha) {
    const sal = randomBytes(16); // um sal aleatório por senha
    const hash = await scryptAsync(senha, sal, 64, PARAMETROS);
    return `scrypt$${sal.toString('base64')}$${hash.toString('base64')}`;
  },

  async conferir(senha, armazenado) {
    const [, sal, hash] = armazenado.split('$');
    const esperado = Buffer.from(hash, 'base64');
    const calculado = await scryptAsync(
      senha,
      Buffer.from(sal, 'base64'),
      esperado.length,
      PARAMETROS,
    );
    return timingSafeEqual(esperado, calculado); // comparação em tempo constante
  },
};
