<?php

namespace app\api\v1;

use app\api\Reponse;
use DateTimeImmutable;
use Flight;

/** API de compatibilité CRUD pour le schéma de commande client/montant/statut. */
class CommandeControllerV1
{
    private function ensureTable(): void
    {
        Flight::db()->exec("CREATE TABLE IF NOT EXISTS api_commandes_compat (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            client TEXT NOT NULL,
            montant INTEGER NOT NULL CHECK (montant >= 0),
            statut TEXT NOT NULL CHECK (statut IN ('en_attente','payee','annulee')),
            date_cmd TEXT NOT NULL,
            deleted_at TEXT
        )");
    }

    public function lister(): void
    {
        $this->ensureTable();
        $rows = Flight::db()->query('SELECT id, client, montant, statut, date_cmd FROM api_commandes_compat WHERE deleted_at IS NULL ORDER BY id')->fetchAll(\PDO::FETCH_ASSOC);
        Reponse::ok($rows);
    }

    public function lire(string $id): void
    {
        $this->ensureTable();
        $statement = Flight::db()->prepare('SELECT id, client, montant, statut, date_cmd FROM api_commandes_compat WHERE id=:id AND deleted_at IS NULL');
        $statement->execute(['id' => (int) $id]);
        $row = $statement->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) { Reponse::erreur('Commande introuvable.', 404); return; }
        Reponse::ok($row);
    }

    public function creer(): void
    {
        $input = $this->lireJson();
        if (!is_array($input)) { Reponse::erreur('Corps JSON invalide.', 400); return; }
        $data = $this->valider($input);
        if (isset($data['error'])) { Reponse::erreur($data['error'], 400); return; }
        $this->ensureTable();
        $statement = Flight::db()->prepare('INSERT INTO api_commandes_compat (client,montant,statut,date_cmd) VALUES (:client,:montant,:statut,:date_cmd)');
        $statement->execute($data);
        $id = (int) Flight::db()->lastInsertId();
        Flight::response()->header('Location', '/api/v1/commandes/' . $id);
        Reponse::ok(['id' => $id] + $data, 201);
    }

    public function modifier(string $id): void
    {
        $input = $this->lireJson();
        if (!is_array($input)) { Reponse::erreur('Corps JSON invalide.', 400); return; }
        $data = $this->valider($input);
        if (isset($data['error'])) { Reponse::erreur($data['error'], 400); return; }
        $this->ensureTable();
        $statement = Flight::db()->prepare('UPDATE api_commandes_compat SET client=:client,montant=:montant,statut=:statut,date_cmd=:date_cmd WHERE id=:id AND deleted_at IS NULL');
        $statement->execute($data + ['id' => (int) $id]);
        if ($statement->rowCount() === 0) {
            $check = Flight::db()->prepare('SELECT 1 FROM api_commandes_compat WHERE id=:id AND deleted_at IS NULL');
            $check->execute(['id' => (int) $id]);
            if ($check->fetchColumn() === false) { Reponse::erreur('Commande introuvable.', 404); return; }
        }
        Reponse::ok(['id' => (int) $id] + $data);
    }

    public function supprimer(string $id): void
    {
        $this->ensureTable();
        $statement = Flight::db()->prepare('UPDATE api_commandes_compat SET deleted_at=CURRENT_TIMESTAMP WHERE id=:id AND deleted_at IS NULL');
        $statement->execute(['id' => (int) $id]);
        if ($statement->rowCount() === 0) { Reponse::erreur('Commande introuvable.', 404); return; }
        Reponse::sansContenu();
    }

    private function valider(array $input): array
    {
        if (array_diff(array_keys($input), ['client', 'montant', 'statut', 'date_cmd']) !== []) {
            return ['error' => 'Champs acceptés : client, montant, statut, date_cmd.'];
        }
        $client = trim((string) ($input['client'] ?? ''));
        $montant = filter_var($input['montant'] ?? null, FILTER_VALIDATE_INT);
        $statut = (string) ($input['statut'] ?? 'en_attente');
        $date = (string) ($input['date_cmd'] ?? date('Y-m-d'));
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($client === '' || mb_strlen($client) > 200) { return ['error' => 'client est obligatoire (200 caractères maximum).']; }
        if ($montant === false || $montant < 0) { return ['error' => 'montant doit être un entier positif ou nul.']; }
        if (!in_array($statut, ['en_attente', 'payee', 'annulee'], true)) { return ['error' => 'statut doit être en_attente, payee ou annulee.']; }
        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date) { return ['error' => 'date_cmd doit respecter le format AAAA-MM-JJ.']; }
        return ['client' => $client, 'montant' => $montant, 'statut' => $statut, 'date_cmd' => $date];
    }

    private function lireJson(): ?array
    {
        $request = Flight::request();
        $decoded = $request->data->getData();
        if (is_array($decoded) && $decoded !== []) {
            return $decoded;
        }

        $raw = (string) ($request->getBody() ?: $request->body ?: file_get_contents('php://input'));
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $decoded = json_decode(trim($raw), true);

        return is_array($decoded) ? $decoded : null;
    }
}
