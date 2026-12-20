<?php

namespace App\Service;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Sanitisation du HTML produit par les utilisateurs (TinyMCE côté forum).
 *
 * Le contenu des sujets est rendu en brut dans les templates
 * ({{ topic.content|raw }}) : sans passation par HTMLPurifier, un
 * utilisateur pourrait y injecter du script (XSS stocké). Le profil
 * ci-dessous conserve le balisage de mise en forme légitime tout en
 * neutralisant scripts, attributs d'évitement et URLs dangereuses.
 */
class ContentSanitizer
{
    private readonly HTMLPurifier $purifier;

    public function __construct()
    {
        $config = HTMLPurifier_Config::createDefault();

        // Balisage de mise en forme uniquement : aucun élément
        // structurel de page (form, iframe, object, embed, meta, base…),
        // aucun événement inline, aucune feuille de style embarquée.
        $config->set('HTML.ForbiddenElements', 'script,style,iframe,object,embed,form,input,button,select,textarea,link,meta,base,frame,frameset,applet');
        $config->set('Attr.EnableID', false);

        // Pas de CSS inline (TinyMCE peut générer des attributs style).
        $config->set('CSS.AllowedProperties', []);
        $config->set('CSS.AllowImportant', false);

        // Seuls les schémas sûres sont acceptés dans les href/src.
        $config->set('URI.AllowedSchemes', [
            'http' => true,
            'https' => true,
            'mailto' => true,
        ]);
        $config->set('URI.DenyProtocolRelative', true);

        $this->purifier = new HTMLPurifier($config);
    }

    /**
     * Nettoie un fragment HTML produit par un utilisateur.
     * Retourne une chaîne vide pour un contenu nul/vide.
     */
    public function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return $this->purifier->purify($html);
    }
}