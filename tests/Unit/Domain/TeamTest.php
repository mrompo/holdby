<?php

use App\Domain\Projects\ProjectRole;
use App\Domain\Projects\RepeatedPerson;
use App\Domain\Projects\Team;
use App\Domain\Projects\TooManyMembers;

test('RF-02: un equipo dice el rol de cada persona', function () {
    $team = new Team(4, 2, [9, 3, 9]);

    expect($team->assignments())->toBe([2 => ProjectRole::Deputy, 3 => ProjectRole::Member, 4 => ProjectRole::Leader, 9 => ProjectRole::Member])
        ->and((new Team(4, null, []))->assignments())->toBe([4 => ProjectRole::Leader]);
});

test('RF-02: en un equipo nadie tiene dos roles', function (?int $deputy, array $members) {
    new Team(1, $deputy, $members);
})->with([
    'líder y suplente' => [1, []],
    'líder y miembro' => [null, [1]],
    'suplente y miembro' => [2, [2]],
])->throws(RepeatedPerson::class);

test('RF-01: dos equipos son iguales si cada persona tiene el mismo rol', function () {
    $team = new Team(1, 2, [3, 4]);

    expect($team->equals(new Team(1, 2, [4, 3])))->toBeTrue()
        ->and($team->equals(new Team(1, 2, [3])))->toBeFalse()
        ->and($team->equals(new Team(2, 1, [3, 4])))->toBeFalse()
        ->and($team->equals(new Team(1, null, [2, 3, 4])))->toBeFalse();
});

test('CA-62: al cambiar de líder, el anterior sigue como miembro', function (array $change, Team $expected) {
    $team = new Team(1, 2, [3, 4]);

    expect($team->changedTo(...$change)->equals($expected))->toBeTrue();
})->with([
    // A quien ya era miembro no hay que desmarcarlo antes.
    'por un miembro, marcado o no' => [[3, 2, [3, 4]], fn () => new Team(3, 2, [1, 4])],
    'por un miembro sin marcar' => [[3, 2, [4]], fn () => new Team(3, 2, [1, 4])],
    'por alguien de fuera' => [[5, 2, [3, 4]], fn () => new Team(5, 2, [1, 3, 4])],
    'intercambiado con el suplente' => [[2, 1, [3, 4]], fn () => new Team(2, 1, [3, 4])],
    'por el suplente, sin otro' => [[2, null, [3, 4]], fn () => new Team(2, null, [1, 3, 4])],
    'marcado ya como miembro' => [[3, 2, [1, 4]], fn () => new Team(3, 2, [1, 4])],
]);

test('RF-01: quien deja de suplir sigue como miembro', function (?int $deputy, Team $expected) {
    expect((new Team(1, 2, [3]))->changedTo(1, $deputy, [3])->equals($expected))->toBeTrue();
})->with([
    'sin suplente' => [null, fn () => new Team(1, null, [2, 3])],
    'por un miembro' => [3, fn () => new Team(1, 3, [2])],
    'por alguien de fuera' => [5, fn () => new Team(1, 5, [2, 3])],
]);

test('RF-01: quien se desmarca sale del equipo', function () {
    expect((new Team(1, 2, [3, 4]))->changedTo(1, 2, [4])->equals(new Team(1, 2, [4])))->toBeTrue();
});

test('RF-02: a quien no era miembro no se le dan dos roles a la vez', function (int $leader, ?int $deputy, array $members) {
    (new Team(1, 2, [3]))->changedTo($leader, $deputy, $members);
})->with([
    'líder y miembro, siendo de fuera' => [5, 2, [5]],
    'suplente y miembro, siendo de fuera' => [1, 5, [5]],
    'líder y suplente' => [2, 2, [3]],
    'quien lidera, también miembro' => [1, 2, [1, 3]],
])->throws(RepeatedPerson::class);

test('RF-01: añadir a un miembro no cambia a nadie más', function () {
    expect((new Team(1, 2, [3]))->withMember(4)->assignments())
        ->toBe([1 => ProjectRole::Leader, 2 => ProjectRole::Deputy, 3 => ProjectRole::Member, 4 => ProjectRole::Member]);
});

test('RF-02: no se añade a quien ya está en el equipo', function (int $personId) {
    expect(fn () => (new Team(1, 2, [3]))->withMember($personId))->toThrow(RepeatedPerson::class);
})->with(['a quien lidera' => 1, 'a quien suple' => 2, 'a un miembro' => 3]);

test('RF-01: un proyecto tiene 980 miembros como máximo, sin contar a quien lidera ni a quien suple', function () {
    $full = new Team(1, 2, range(3, 982));

    expect($full->memberIds)->toHaveCount(980)
        // Repetidos no cuentan dos veces.
        ->and((new Team(1, 2, [...range(3, 982), 3]))->memberIds)->toHaveCount(980)
        ->and(fn () => new Team(1, 2, range(3, 983)))->toThrow(TooManyMembers::class)
        ->and(fn () => $full->withMember(983))->toThrow(TooManyMembers::class)
        // Quien deja de liderar pasaría a ser el 981.
        ->and(fn () => $full->changedTo(983, 2, $full->memberIds))->toThrow(TooManyMembers::class);
});

test('C5: cada rol tiene su nombre', function () {
    expect(array_map(fn (ProjectRole $role): string => $role->label(), ProjectRole::cases()))->toBe(['Líder', 'Suplente', 'Miembro']);
});
