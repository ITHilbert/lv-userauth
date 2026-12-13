<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Infrastructure\Registrierung;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use ITHilbert\UserAuth\Application\Registrierung\Contracts\RegistrierungsKonten;
use ITHilbert\UserAuth\Application\Registrierung\RegistriertesKonto;
use ITHilbert\UserAuth\Entities\Role;
use ITHilbert\UserAuth\Infrastructure\Auth\UserModel;

/**
 * Konten der Selbstregistrierung in `users`. Kennzeichen ist die Spalte `self_registered`
 * (Migration 2026_11_03_000000); „Bestätigung offen“ = `self_registered` und `email_verified_at` leer.
 */
final class EloquentRegistrierungsKonten implements RegistrierungsKonten
{
    use DetectsConcurrencyErrors;

    /** Auch vom Social Login gelesen (AK17: Bestätigung über den Social Login verwirft das Passwort). */
    public const SPALTE = 'self_registered';

    public function __construct(private readonly UserModel $userModel) {}

    public function emailVergeben(string $email): bool
    {
        // Ohne Scopes: auch soft-gelöschte Konten sperren die Adresse
        return $this->userModel->newInstance()->newQueryWithoutScopes()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->exists();
    }

    public function anlegen(string $name, string $email, string $passwortHash, ?int $rolleId, CarbonImmutable $jetzt): ?RegistriertesKonto
    {
        $nutzer = $this->userModel->newInstance();
        $nutzer->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $passwortHash,
            'password_changed_at' => $jetzt,
            'role_id' => $rolleId,
            'email_verified_at' => null,
            self::SPALTE => true,
        ]);

        try {
            $nutzer->save();
        } catch (UniqueConstraintViolationException) {
            // Gleichzeitige Registrierung derselben Adresse: wie eine vergebene E-Mail behandeln
            return null;
        }

        return $this->konto($nutzer);
    }

    public function gibtEsKonten(): bool
    {
        // Roh über die Tabelle des Modells: ohne Scopes, auch soft-gelöschte Zeilen zählen
        return $this->userModel->newInstance()->newQueryWithoutScopes()->toBase()->exists();
    }

    /**
     * Nebenläufigkeit (#3320 AK4): Prüfen „Tabelle leer“ und Anlegen laufen in einer Transaktion, die zuerst die
     * Zeile der Rolle exklusiv sperrt (`SELECT … FOR UPDATE`). Gleichzeitige Aufrufe warten dort aufeinander; wer
     * danach dran ist, sieht per sperrendem Lesen das Konto des Vorgängers und legt nichts an. Die Sperre auf einer
     * vorhandenen Zeile wirkt unabhängig von der Isolationsstufe (Gap-Sperren auf der leeren Tabelle nicht unter
     * READ COMMITTED) und unabhängig vom Cache-Treiber (eine Cache-Sperre wirkt mit `array` nicht über Prozesse).
     * SQLite kennt kein FOR UPDATE, erlaubt aber nur einen Schreiber: Der zweite scheitert mit „database is locked“.
     * Solche Konkurrenzfehler (Deadlock, Lock-Timeout, Sperre) und eine doppelte E-Mail gelten als verloren → null.
     */
    public function erstesKontoAnlegen(string $name, string $email, string $passwortHash, int $rolleId, CarbonImmutable $jetzt): ?RegistriertesKonto
    {
        $nutzer = $this->userModel->newInstance();
        $verbindung = $nutzer->getConnection();

        try {
            return $this->inTransaktion($verbindung, function () use ($verbindung, $nutzer, $name, $email, $passwortHash, $rolleId, $jetzt): ?RegistriertesKonto {
                if (! $this->rolleSperren($verbindung, $rolleId) || $this->gibtEsKontenGesperrt($nutzer)) {
                    return null;
                }

                $nutzer->forceFill([
                    'name' => $name,
                    'email' => $email,
                    'password' => $passwortHash,
                    'password_changed_at' => $jetzt,
                    'role_id' => $rolleId,
                    'email_verified_at' => $jetzt,
                    self::SPALTE => true,
                ]);
                $nutzer->save();

                return $this->konto($nutzer);
            });
        } catch (UniqueConstraintViolationException) {
            return null;
        } catch (QueryException $e) {
            if ($this->causedByConcurrencyError($e)) {
                return null;
            }

            throw $e;
        }
    }

    public function offenesKontoZurEmail(string $email): ?RegistriertesKonto
    {
        $treffer = $this->query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->where(self::SPALTE, true)
            ->whereNull('email_verified_at')
            ->get();

        // Mehrere Konten, die sich nur in der Schreibweise unterscheiden: nur die exakte Eingabe ist eindeutig
        $nutzer = $treffer->count() === 1 ? $treffer->first() : $treffer->first(static fn (Model $n): bool => $n->getAttribute('email') === $email);

        return $nutzer === null ? null : $this->konto($nutzer);
    }

    public function aktivesKonto(string $id): ?RegistriertesKonto
    {
        if (! ctype_digit($id)) {
            return null;
        }

        $nutzer = $this->query()->whereKey($id)->first();

        return $nutzer === null ? null : $this->konto($nutzer);
    }

    public function alsBestaetigtMarkieren(int|string $id, CarbonImmutable $jetzt): bool
    {
        return $this->query()->whereKey($id)->whereNull('email_verified_at')->update(['email_verified_at' => $jetzt]) > 0;
    }

    public function bestaetigungOffen(Authenticatable $nutzer): bool
    {
        if (! $nutzer instanceof Model) {
            return false;
        }

        // getAttributes(): Fehlt die Spalte (Migration noch nicht gelaufen), gilt das Konto als nicht registriert
        $attribute = $nutzer->getAttributes();

        return (bool) ($attribute[self::SPALTE] ?? false) && ($attribute['email_verified_at'] ?? null) === null;
    }

    /**
     * Läuft auf der Verbindung schon eine Transaktion, die Laravel nicht mitzählt (z. B. auf PDO-Ebene von außen
     * geöffnet), lässt sich keine neue beginnen: Dann gilt die Arbeit als Teil dieser Transaktion – die Sperren
     * wirken dort genauso bis zu deren Ende.
     *
     * @template T
     *
     * @param  Closure(): T  $arbeit
     * @return T
     */
    private function inTransaktion(Connection $verbindung, Closure $arbeit): mixed
    {
        if ($verbindung->transactionLevel() === 0 && $verbindung->getPdo()->inTransaction()) {
            return $arbeit();
        }

        return $verbindung->transaction($arbeit);
    }

    /**
     * Über die Verbindung der Konten, damit die Sperre in derselben Transaktion liegt; false, wenn die Zeile fehlt.
     */
    private function rolleSperren(ConnectionInterface $verbindung, int $rolleId): bool
    {
        return $verbindung->table((new Role)->getTable())->where('id', $rolleId)->lockForUpdate()->get(['id'])->isNotEmpty();
    }

    /**
     * Sperrendes Lesen statt exists(): FOR UPDATE gehört an die äußere Abfrage, nicht in eine Unterabfrage.
     */
    private function gibtEsKontenGesperrt(Model $nutzer): bool
    {
        return $nutzer->newQueryWithoutScopes()->toBase()->lockForUpdate()->limit(1)->get([$nutzer->getKeyName()])->isNotEmpty();
    }

    /**
     * @return Builder<Model>
     */
    private function query(): Builder
    {
        return $this->userModel->query();
    }

    private function konto(Model $nutzer): RegistriertesKonto
    {
        return new RegistriertesKonto(
            id: $nutzer->getKey(),
            email: (string) $nutzer->getAttribute('email'),
            emailBestaetigt: $nutzer->getAttribute('email_verified_at') !== null,
        );
    }
}
