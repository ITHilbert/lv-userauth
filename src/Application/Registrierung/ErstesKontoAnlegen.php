<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Application\Registrierung;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Hashing\Hasher;
use ITHilbert\UserAuth\Application\Auth\Contracts\Sitzungsanmeldung;
use ITHilbert\UserAuth\Application\Registrierung\Contracts\RegistrierungsKonten;
use ITHilbert\UserAuth\Application\Registrierung\Contracts\RegistrierungsRollen;
use ITHilbert\UserAuth\Application\Registrierung\Exceptions\RegistrierungFalschKonfiguriertException;
use ITHilbert\UserAuth\Domain\Registrierung\Events\KontoRegistriert;
use ITHilbert\UserAuth\Domain\Zugriff\Rolle;
use Psr\Log\LoggerInterface;

/**
 * Registrierungsmodus `erster` (#3320): legt das erste Konto als Administrator an – Rolle `admin`
 * (`userauth.registration.role` gilt hier nicht), sofort bestätigt, ohne Mail – und meldet es an.
 * Ob die Tabelle noch leer ist, entscheidet das Anlegen selbst (atomar, siehe RegistrierungsKonten).
 */
final class ErstesKontoAnlegen
{
    public function __construct(
        private readonly RegistrierungsKonten $konten,
        private readonly RegistrierungsRollen $rollen,
        private readonly Sitzungsanmeldung $sitzung,
        private readonly Hasher $hasher,
        private readonly Dispatcher $events,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * true = Konto angelegt und angemeldet; false = es gibt schon ein Konto (z. B. gleichzeitige Anfrage).
     *
     * @throws RegistrierungFalschKonfiguriertException ohne Rolle `admin`
     */
    public function handle(string $name, string $email, #[\SensitiveParameter] string $passwort): bool
    {
        $rolle = $this->rollen->rolleZumSchluessel(Rolle::NAME_ADMIN)
            ?? throw RegistrierungFalschKonfiguriertException::fehlendeAdminRolle();

        $konto = $this->konten->erstesKontoAnlegen($name, $email, $this->hasher->make($passwort), $rolle->id, CarbonImmutable::now());

        if ($konto === null) {
            return false;
        }

        $this->events->dispatch(new KontoRegistriert($konto->id, $konto->email));
        $this->logger->notice('userauth: Erstes Konto als Administrator angelegt (Registrierungsmodus erster).', ['nutzer_id' => $konto->id]);

        $nutzer = $this->sitzung->nutzer($konto->id);
        if ($nutzer !== null) {
            $this->sitzung->anmelden($nutzer, false);
        }

        return true;
    }
}
