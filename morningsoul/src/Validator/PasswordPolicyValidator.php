<?php

declare(strict_types=1);

namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

/**
 * Valide un mot de passe contre la politique défini par {@see PasswordPolicy}.
 *
 * Le champ vide (null ou chaîne vide) est volontairement ignoré ici :
 * c'est la contrainte NotBlank qui s'en charge, avec son propre message.
 */
class PasswordPolicyValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof PasswordPolicy) {
            throw new UnexpectedValueException($value, $constraint);
        }

        if ($value === null || $value === '') {
            return;
        }

        if (!is_string($value)) {
            throw new UnexpectedValueException($value, 'string');
        }

        $lengthOk = mb_strlen($value) >= $constraint->minLength
            && mb_strlen($value) <= $constraint->maxLength;
        $compositionOk = preg_match($constraint->getRequiredPattern(), $value) === 1;

        if (!$lengthOk || !$compositionOk) {
            $this->context->buildViolation($constraint->message)
                ->setParameter('{{ min_length }}', (string) $constraint->minLength)
                ->setParameter('{{ max_length }}', (string) $constraint->maxLength)
                ->addViolation();
        }
    }
}