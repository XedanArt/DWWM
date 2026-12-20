<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\NotBlank;
use App\Validator\PasswordPolicy;

/**
 * Formulaire de définition d'un nouveau mot de passe
 * (réinitialisation + activation de compte partagent la même politique).
 *
 * - Protection CSRF automatique (Symfony Form)
 * - Comparaison motif/confirmation garantie par RepeatedType
 * - La politique de force du mot de passe est garantie par la contrainte
 *   déclarative {@see PasswordPolicy} (plus besoin de vérification manuelle
 *   dans le contrôleur).
 */
class NewPasswordFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('newPassword', RepeatedType::class, [
            'type' => PasswordType::class,
            'first_options' => ['label' => false],
            'second_options' => ['label' => false],
            'invalid_message' => 'Les mots de passe ne correspondent pas.',
            'mapped' => false,
            'constraints' => [
                new NotBlank(message: 'Le mot de passe est obligatoire.'),
                new PasswordPolicy(),
            ],
        ]);
    }
}