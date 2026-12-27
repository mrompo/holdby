// Dice qué versión publicaría semantic-release con los commits del repositorio que se le pasa. No publica nada.
// Lo usa scripts/check-changelog.sh, para no repetir sus reglas en otro sitio.
import { readFileSync } from 'node:fs';
import semanticRelease from 'semantic-release';

const cwd = process.argv[2];
const { tagFormat, plugins } = JSON.parse(readFileSync(`${cwd}/.releaserc.json`, 'utf8'));

const result = await semanticRelease(
    {
        tagFormat,
        branches: ['main'],
        plugins: plugins.filter(([name]) => name === '@semantic-release/commit-analyzer'),
        repositoryUrl: `file://${cwd}`,
        dryRun: true,
        ci: false,
    },
    { cwd, stdout: process.stderr, stderr: process.stderr },
);

console.log(result ? result.nextRelease.version : 'ninguna');
