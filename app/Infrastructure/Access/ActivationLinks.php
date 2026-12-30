<?php

declare(strict_types=1);

namespace App\Infrastructure\Access;

use App\Domain\Access\ActivationLinkLifetime;
use App\Domain\Access\LinkEventType;
use App\Infrastructure\Time\Clock;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use SensitiveParameter;

/**
 * Los enlaces de activación y su registro. Se llama dentro de una transacción y con la fila de la
 * persona bloqueada: así dos cambios sobre su enlace no se cruzan.
 */
final class ActivationLinks
{
    public function __construct(private readonly Clock $clock) {}

    /** Sustituye el enlace que tuviera y lo apunta. */
    public function issue(Person $person, Person $giver): IssuedLink
    {
        $now = $this->clock->now();
        $recovery = $person->first_activated_at !== null;
        $expiresAt = $now->setTimestamp(ActivationLinkLifetime::expiresAt($now, $recovery)->getTimestamp());
        $token = bin2hex(random_bytes(32));

        ActivationLink::query()->where('person_id', $person->id)->delete();
        ActivationLink::query()->create([
            'person_id' => $person->id,
            'given_by_id' => $giver->id,
            'token_hash' => self::fingerprint($token),
            'expires_at' => $expiresAt,
        ]);
        $this->record($person, $giver, LinkEventType::Given);

        return new IssuedLink($token, $person, $expiresAt, $recovery);
    }

    /** Anula los enlaces sin usar que dio alguien, sean de quien sean, al recuperar su cuenta (RF-04, RF-37). */
    public function revokeGivenBy(Person $giver): void
    {
        $this->revoke(fn (Builder $links) => $links->where('given_by_id', $giver->id));
    }

    /**
     * Al dejar de administrar se anulan los que dio y el que le dio quien administra HoldBy, que solo se los
     * da a quien administra (RF-38, CA-155).
     */
    public function revokeForFormerAdmin(Person $person): void
    {
        $holdBy = Person::query()->where('is_holdby_admin', true)->select('id');

        $this->revoke(fn (Builder $links) => $links
            ->where('given_by_id', $person->id)
            ->orWhere(fn (Builder $own) => $own->where('person_id', $person->id)->whereIn('given_by_id', $holdBy)));
    }

    /** Al desactivar una cuenta se anulan el suyo y los que dio (RF-46). */
    public function revokeForDeactivated(Person $person): void
    {
        $this->revoke(fn (Builder $links) => $links->where('given_by_id', $person->id)->orWhere('person_id', $person->id));
    }

    /**
     * Anula esos enlaces y apunta cada uno a nombre de quien lo dio.
     *
     * @param  Closure(Builder<ActivationLink>): mixed  $which
     */
    private function revoke(Closure $which): void
    {
        $matching = fn (): Builder => ActivationLink::query()->where(fn (Builder $links) => $which($links));

        // Primero las personas y después sus enlaces, como al usarlos.
        $people = Person::query()->whereIn('id', $matching()->pluck('person_id')->all())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        // Se vuelve a mirar ya bloqueadas: mientras se esperaba, alguien pudo usar el suyo.
        $links = $matching()->whereIn('person_id', $people->modelKeys())->orderBy('person_id')->get();
        $givers = Person::query()->findMany($links->pluck('given_by_id')->unique()->all())->keyBy('id');

        foreach ($links as $link) {
            $this->record($people[$link->person_id], $givers[$link->given_by_id], LinkEventType::Revoked);
        }

        $matching()->delete();
    }

    /** El enlace que todavía vale con ese testigo. */
    public function valid(#[SensitiveParameter] string $token): ?ActivationLink
    {
        return $this->matching($token)->first();
    }

    /** Lo mismo, bloqueándolo para usarlo. */
    public function claim(#[SensitiveParameter] string $token): ?ActivationLink
    {
        return $this->matching($token)->lockForUpdate()->first();
    }

    public function record(Person $person, Person $actor, LinkEventType $type): void
    {
        LinkEvent::query()->create([
            'organization_id' => $person->organization_id,
            'person_id' => $person->id,
            'actor_id' => $actor->id,
            'type' => $type,
            'occurred_at' => $this->clock->now(),
        ]);
    }

    /** @return Builder<ActivationLink> */
    private function matching(#[SensitiveParameter] string $token): Builder
    {
        return ActivationLink::query()
            ->where('token_hash', self::fingerprint($token))
            ->where('expires_at', '>', $this->clock->now());
    }

    private static function fingerprint(#[SensitiveParameter] string $token): string
    {
        // El testigo es aleatorio y largo: no hace falta una función lenta como con las contraseñas.
        return hash('sha256', $token);
    }
}
