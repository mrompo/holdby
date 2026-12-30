<?php

use App\Infrastructure\Access\Area;
use App\Infrastructure\Access\Person;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../SignsIn.php';

test('CA-54: un área nueva aparece en la lista', function () {
    [$organization, $admin] = orgAdmin();
    $this->actingAs($admin)->get('/areas')->assertOk()
        ->assertSee('<title>Áreas · HoldBy</title>', false)
        ->assertSee('Todavía no hay áreas.');

    $this->post('/areas', ['name' => 'Legal'])->assertRedirect('/areas');

    $area = Area::query()->sole();
    expect([$area->organization_id, $area->name])->toBe([$organization->id, 'Legal']);
    $this->get('/areas')->assertSee('Legal')->assertDontSee('Todavía no hay áreas.');
    // Ya se puede poner personas en ella.
    $this->get('/personas')->assertSee('name="areas[]" value="'.$area->id.'"', false);
});

test('RF-01: dos áreas de la misma organización no se llaman igual', function () {
    [$organization, $admin] = orgAdmin('Tienda Norte');
    area($organization, 'Legal');
    $design = area($organization, 'Diseño');
    [$other, $otherAdmin] = orgAdmin('Tienda Sur');
    $this->actingAs($admin);
    $before = everythingAdministered();
    $message = 'Ya hay un área con ese nombre.';

    $this->post('/areas', ['name' => 'legal'])->assertSessionHasErrors(['name' => $message], null, 'create');
    $this->post("/areas/{$design->id}", ['new_name' => 'LEGAL', 'current_name' => 'Diseño'])->assertRedirect('/areas');
    $this->get('/areas')->assertSee("id=\"new_name-{$design->id}-error\">{$message}", false);
    expect(everythingAdministered())->toBe($before);

    asPerson($this, $otherAdmin)->post('/areas', ['name' => 'Legal'])->assertSessionHasNoErrors()->assertRedirect('/areas');
    expect(Area::query()->where('organization_id', $other->id)->value('name'))->toBe('Legal');
});

test('RF-01: la base de datos no admite dos áreas iguales en una organización', function () {
    [$organization] = orgAdmin();
    area($organization, 'Legal');

    area($organization, 'LEGAL');
})->throws(QueryException::class, 'areas_name_unique');

test('RF-01: el nombre de un área se corrige, y dos cambios distintos a la vez no se pisan', function () {
    [$organization, $admin] = orgAdmin();
    $area = area($organization, 'Lgeal');
    $this->actingAs($admin)->get('/areas')->assertSee('name="current_name" value="Lgeal"', false);
    $url = "/areas/{$area->id}";

    $this->post($url, ['new_name' => 'Legal', 'current_name' => 'Lgeal'])->assertRedirect('/areas');
    // Enviar dos veces lo mismo no es un conflicto.
    $this->post($url, ['new_name' => 'Legal', 'current_name' => 'Lgeal'])->assertRedirect('/areas');
    expect($area->fresh()->name)->toBe('Legal');
    $before = everythingAdministered();

    $this->post($url, ['new_name' => 'Jurídico', 'current_name' => 'Lgeal'])
        ->assertConflict()->assertSee('Otra persona lo ha cambiado')->assertSee('href="'.route('areas').'"', false);

    expect(everythingAdministered())->toBe($before);
});

test('RF-01: un nombre de área vacío o que no se puede usar se rechaza', function (mixed $name, string $message) {
    [, $admin] = orgAdmin();
    $this->actingAs($admin);
    $before = everythingAdministered();

    $this->post('/areas', ['name' => $name])->assertSessionHasErrors(['name' => $message], null, 'create');

    expect(everythingAdministered())->toBe($before);
})->with([
    'vacío' => ['   ', 'Escribe el nombre del área.'],
    'una lista' => [['Legal'], 'Escribe el nombre del área.'],
    'con un byte nulo' => ["Le\0gal", 'Ese texto tiene caracteres que no se pueden usar.'],
]);

test('CA-55: una persona puede estar en varias áreas', function () {
    [$organization, $admin] = orgAdmin();
    $legal = area($organization, 'Legal');
    $design = area($organization, 'Diseño');
    $product = area($organization, 'Producto');

    $this->actingAs($admin)->post('/personas', [
        'name' => 'Nico Ejemplo', 'email' => 'nico@tienda.example', 'areas' => [(string) $legal->id, (string) $design->id],
    ])->assertOk();

    $person = Person::findByEmail('nico@tienda.example');
    expect(areaNames($person))->toBe(['Diseño', 'Legal'])
        ->and($legal->people()->pluck('people.id')->all())->toBe([$person->id])
        ->and($design->people()->pluck('people.id')->all())->toBe([$person->id])
        ->and($product->people()->count())->toBe(0);
    $this->get("/personas/{$person->id}")->assertOk()
        ->assertSee('name="areas[]" value="'.$legal->id.'" checked', false)
        ->assertDontSee('name="areas[]" value="'.$product->id.'" checked', false);
});

test('RF-01: la base de datos impide unir un área y una persona de organizaciones distintas', function (string $claimed) {
    [$north] = orgAdmin('Tienda Norte');
    [$south, $person] = orgAdmin('Tienda Sur');
    $area = area($north, 'Legal');

    DB::table('area_person')->insert([
        'organization_id' => $claimed === 'la del área' ? $north->id : $south->id, 'area_id' => $area->id, 'person_id' => $person->id,
    ]);
})->with(['la del área', 'la de la persona'])->throws(QueryException::class, 'area_person');

test('RF-01: un nombre de área de más de 100 caracteres se rechaza', function () {
    [$organization, $admin] = orgAdmin();
    $area = area($organization, 'Legal');
    $this->actingAs($admin);
    $before = everythingAdministered();
    $long = str_repeat('a', 101);

    $this->post('/areas', ['name' => $long])->assertSessionHasErrors(['name' => 'Es demasiado largo.'], null, 'create');
    $this->post("/areas/{$area->id}", ['new_name' => $long, 'current_name' => 'Legal'])
        ->assertSessionHasErrors(['new_name' => 'Es demasiado largo.'], null, "rename-{$area->id}");
    expect(everythingAdministered())->toBe($before);

    $this->post('/areas', ['name' => str_repeat('a', 100)])->assertSessionHasNoErrors();
});

test('RF-01: un error en las casillas de áreas se anuncia en cada una', function () {
    $view = $this->blade('<x-hb.check-group legend="Áreas" name="areas" :options="[1 => \'Legal\']" error="No vale." />');

    // La apariencia de la leyenda la da la librería: «pages.css» solo coloca.
    $view->assertSee('aria-invalid="true"', false)->assertSee('class="hb-field__label"', false);
});

test('RF-01: tras un error al renombrar un área se sigue comparando con lo que se veía', function () {
    [$organization, $admin] = orgAdmin();
    $area = area($organization, 'Legal');
    $this->actingAs($admin)->post("/areas/{$area->id}", ['current_name' => 'Legal', 'new_name' => '']);
    $area->update(['name' => 'Jurídico']);

    $this->get('/areas')->assertSee('name="current_name" value="Legal"', false);
});
