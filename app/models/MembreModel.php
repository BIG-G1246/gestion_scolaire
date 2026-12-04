<?php
class MembreModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function parLogin(string $login): ?array
    {
        $req = $this->pdo->prepare(
            "SELECT id, login, mdp_hash, role, mdp_a_changer, version_session, totp_secret FROM membres WHERE login = :login"
        );
        $req->execute(["login" => $login]);
        return $req->fetch() ?: null;
    }

    public function parId(int $id): ?array
    {
        $req = $this->pdo->prepare(
            "SELECT id, login, mdp_hash, role, mdp_a_changer, version_session, totp_secret FROM membres WHERE id = :id"
        );
        $req->execute(["id" => $id]);
        return $req->fetch() ?: null;
    }

    /** $a_changer = true : mot de passe donné par le directeur, à remplacer à la prochaine connexion. */
    public function changerMotDePasse(int $id, string $hash, bool $a_changer): void
    {
        $this->pdo->prepare("UPDATE membres SET mdp_hash = :hash, mdp_a_changer = :a WHERE id = :id")
            ->execute(["hash" => $hash, "a" => $a_changer ? 1 : 0, "id" => $id]);
    }

    /** Secret de la double authentification (null = désactivée). */
    public function definirTotp(int $id, ?string $secret): void
    {
        $this->pdo->prepare("UPDATE membres SET totp_secret = :s WHERE id = :id")->execute(["s" => $secret, "id" => $id]);
    }
}
