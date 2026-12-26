<?php

// Se puede ejecutar cualquier orden de aquí sin peligro: solo se entrega como texto al guion.
function guardGitExitCode(string $command, string $branch = 'arnes'): int
{
    // El contenedor no tiene Git: basta con uno que diga en qué rama se está.
    $bin = sys_get_temp_dir().'/guard-git-'.$branch;
    is_dir($bin) || mkdir($bin);
    file_put_contents($bin.'/git', "#!/bin/sh\necho {$branch}\n");
    chmod($bin.'/git', 0755);

    $process = proc_open(
        ['sh', dirname(__DIR__, 2).'/scripts/guard-git.sh'],
        [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
        $pipes,
        env_vars: ['PATH' => $bin.':'.getenv('PATH'), 'CLAUDE_PROJECT_DIR' => '/tmp'],
    );
    fwrite($pipes[0], (string) json_encode(['tool_input' => ['command' => $command]], JSON_UNESCAPED_SLASHES));
    fclose($pipes[0]);

    return proc_close($process);
}

test('RNF-13: un agente no puede fusionar ni subir cambios a main', function (string $command) {
    expect(guardGitExitCode($command))->toBe(2);
})->with([
    'gh pr merge 1 --squash',
    'GH_TOKEN=x gh pr merge',
    'gh -R mrompo/holdby pr merge 1',
    'cd /tmp && gh pr merge 1',
    'gh api -X PUT repos/mrompo/holdby/pulls/1/merge',
    'gh api graphql -f query=mergePullRequest',
    'git push origin main',
    'git push origin HEAD:main',
    'git push origin arnes:refs/heads/main',
    'git push --force origin +main',
    'git push origin "main"',
    'command git -C /tmp push origin main',
    'git push --all origin',
    "git push origin \\\n  main",
    "gh pr \\\n  merge 1",
    'git switch main && git push',
    'git checkout main; git push origin',
    'git commit -m "docs: algo" && git push origin main',
    'git commit -m "$(git push origin main)"',
]);

test('RNF-13: un agente no puede subir cambios desde main', function () {
    expect(guardGitExitCode('git push', 'main'))->toBe(2)
        ->and(guardGitExitCode('git push', 'arnes'))->toBe(0);
});

test('RNF-06: un agente no puede saltarse los hooks que buscan claves', function (string $command) {
    expect(guardGitExitCode($command))->toBe(2);
})->with([
    'git commit --no-verify -m "fix: x"',
    'git commit -n -m "fix: x"',
    'git commit -anm "fix: x"',
    'git -c core.hooksPath=/dev/null commit -m "fix: x"',
    'git push --no-verify origin arnes',
    'git commit -m "fix: x" -n',
    "git commit -m 'fix: x' -n",
    'git config core.hooksPath /dev/null',
    'git config core.hooksPath "" 2>/dev/null',
    'git config --local core.hookspath ""',
    'git config --unset core.hooksPath',
    'git config unset core.hooksPath',
]);

test('RNF-13: el bloqueo no estorba al trabajo normal', function (string $command) {
    expect(guardGitExitCode($command))->toBe(0);
})->with([
    'git push -u origin arnes',
    'git push origin fix/main-title',
    'git fetch origin main',
    'git merge-base origin/main HEAD',
    'git diff origin/main && git push origin arnes',
    'git stash push',
    'git commit -m "fix: contar los días -no las horas- del plazo"',
    'git commit --amend --no-edit',
    'git commit -m "docs: explicar git push origin main"',
    "git commit -m 'docs: explicar gh pr merge'",
    'git commit -m "docs: explicar git push origin main por 5$"',
    'gh pr create --title "docs: explicar git push origin main"',
    'git switch main && git pull',
    'git log -n 5',
    'git config core.hooksPath .githooks',
    'git config core.hooksPath ".githooks"',
    'git config core.hooksPath',
    'git config --get core.hooksPath 2>/dev/null',
    'git config --get core.hooksPath && git status',
    "git commit -m \"fix: x\n\nCon un cuerpo de varias líneas -n dentro\"",
    "git status\ngrep -n main README.md",
    'gh pr create --base main --title "feat: x"',
    'gh pr view 1 --json mergeable',
    'gh pr checks --watch',
]);
