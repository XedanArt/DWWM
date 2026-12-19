<?php

namespace App\Service;

/**
 * Service de gestion des tokens sensibles (reset mot de passe, activation).
 *
 * Principe : seul le hash SHA-256 du token est stocké en base.
 * Le token en clair (64 caractères hexadécimaux) n'existe que dans le lien
 * envoyé par email. En cas de fuite de la base, les tokens volés sont
 * inutilisables.
 */
class TokenService
{
    /**
     * Génère un token en clair (à mettre dans le lien envoyé à l'utilisateur).
     */
    public function generate(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * Hash un token en clair pour stockage en base (64 caractères hex = colonne User::resetToken).
     */
    public function hash(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }
}