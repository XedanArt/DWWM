<?php

declare(strict_types=1);

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * Politique de mot de passe centralisée.
 *
 * Remplace les contraintes éparses (Length + Regex) dispersées dans les
 * formulaires et les contrôleurs : une seule source de vérité pour la force
 * d'un mot de passe dans toute l'application.
 *
 * Options :
 *  - minLength / maxLength : bornes de longueur (8 à 64 par défaut) ;
 *  - requireSpecialCharacter : exige un caractère spécial (vrai par défaut,
 *    désactivé pour la création de compte admin qui se contente de
 *    majuscule/minuscule/chiffre).
 */
class PasswordPolicy extends Constraint
{
    public string $message = 'Le mot de passe doit contenir entre {{ min_length }} et {{ max_length }} caractères, avec au moins une majuscule, une minuscule et un chiffre.';

    public function __construct(
        public int $minLength = 8,
        public int $maxLength = 64,
        public bool $requireSpecialCharacter = true,
        ?array $groups = null,
        mixed $payload = null,
    ) {
        if ($requireSpecialCharacter) {
            $this->message .= ' et un caractère spécial.';
        }

        parent::__construct([], $groups, $payload);
    }

    /**
     * Construit l'expression régulière correspondant aux options choisies.
     *
     * Attention : ce motif ne vérifie QUE la composition (lookaheads zéro
     * largeur). La longueur est vérifiée à part dans {@see PasswordPolicyValidator}
     * via mb_strlen — un quantifier {min,max} sur un lookahead ne contraint
     * pas la longueur de la chaîne testée.
     */
    public function getRequiredPattern(): string
    {
        $special = $this->requireSpecialCharacter ? '(?=.*[\W_])' : '';

        return '/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d)' . $special . '/u';
    }
}