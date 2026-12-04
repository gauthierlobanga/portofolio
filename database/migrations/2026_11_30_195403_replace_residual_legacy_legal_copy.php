<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $replacements = [
            'L\'ensemble des éléments composant le Site (textes, photographies, vidéos, logos, marques, etc.) sont la propriété exclusive de GauDev ASBL, sauf mention contraire.' => 'Les contenus du Site sont publiés par GauDev ou leurs auteurs respectifs, sauf mention contraire.',
            'L\'ensemble des éléments composant le Site (textes, photographies, vidéos, logos, marques, etc.) sont la propriété exclusive de CADERSA ASBL, sauf mention contraire.' => 'Les contenus du Site sont publiés par GauDev ou leurs auteurs respectifs, sauf mention contraire.',
            'Les photographies utilisées sur le Site sont la propriété de GauDev ASBL ou proviennent de sources libres de droits.' => 'Les crédits des images figurent auprès des contenus concernés ou dans leurs sources.',
            'Les photographies utilisées sur le Site sont la propriété de CADERSA ASBL ou proviennent de sources libres de droits.' => 'Les crédits des images figurent auprès des contenus concernés ou dans leurs sources.',
            'CADERSA est une ASBL de droit congolais, régie par la Loi n° 004/2001 du 20 juillet 2001.' => '[Le nom légal, la forme juridique et le pays d’établissement de l’éditeur sont à préciser.]',
            'GauDev est une ASBL de droit congolais, régie par la Loi n° 004/2001 du 20 juillet 2001.' => '[Le nom légal, la forme juridique et le pays d’établissement de l’éditeur sont à préciser.]',
            'GauDev ASBL' => 'GauDev',
            'CADERSA ASBL' => 'GauDev',
            'Centre d\'Appui au Développement Rural et à la Sécurité Alimentaire' => 'Services de développement web et de formation en informatique',
            'si vous effectuez un don en ligne, nous collectons les informations nécessaires au traitement de la transaction (nom, montant, moyen de paiement). Les données bancaires sont traitées par notre prestataire de paiement sécurisé et ne sont pas conservées par GauDev.' => 'les informations utiles au suivi des demandes de formation et des paiements éventuels sont traitées par les prestataires concernés.',
            'traiter et suivre vos dons, émettre des reçus fiscaux.' => 'suivre les demandes d’inscription, les parcours pédagogiques et les paiements éventuels.',
            'pour la Gestion des formations et des inscriptions et la tenue de la comptabilité.' => 'selon les obligations applicables à l’éditeur.',
            '10 ans (conformément aux obligations comptables et fiscales).' => 'durée à préciser selon les obligations applicables.',
            'Conformément à la Loi n° 004/2001 et aux principes généraux applicables en RDC, vous disposez des droits suivants sur vos données personnelles :' => 'Les droits applicables à vos données personnelles sont à préciser selon le pays d’établissement de l’éditeur :',
            'GauDev s\'engage à ne pas transférer vos données personnelles en dehors de la [Juridiction à préciser], sauf si cela est nécessaire pour l\'exécution de nos services et avec des garanties appropriées.' => 'Des données peuvent être traitées par des prestataires techniques établis dans différents pays. Les garanties applicables doivent être vérifiées selon les services configurés.',
            'Tout litige relatif à l\'interprétation ou à l\'exécution des présentes CGU sera de la compétence exclusive des tribunaux de la ville de ' => 'Tout litige relatif à l’interprétation ou à l’exécution des présentes CGU relève de : ',
            ', [Juridiction à préciser].' => '.',
            'Bukavu' => '[juridiction compétente à préciser]',
            'A1720064D' => '[Numéro d’immatriculation à préciser]',
            'N°041, Av. Mbaki, Q. Ndedere, Commune d\'Ibanda, Ville de Bukavu, [Juridiction à préciser]' => '[Adresse professionnelle à renseigner dans les paramètres GauDev]',
            'N°041, Av. Mbaki, C/Ibanda, Bukavu/RDC' => '[Adresse professionnelle à renseigner dans les paramètres GauDev]',
            '+243 997 780 281' => '[Téléphone de contact à renseigner]',
            '2010' => '[à préciser]',
        ];

        foreach (DB::table('settings')->whereIn('group', ['legal', 'privacy', 'terms', 'cookie'])->get() as $setting) {
            $payload = json_decode((string) $setting->payload, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                continue;
            }

            $rewrittenPayload = $this->rewrite($payload, $replacements);

            if ($rewrittenPayload === $payload) {
                continue;
            }

            DB::table('settings')->where('id', $setting->id)->update([
                'payload' => json_encode($rewrittenPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void {}

    /**
     * @param  array<string, mixed>|string  $value
     * @param  array<string, string>  $replacements
     * @return array<string, mixed>|string
     */
    private function rewrite(mixed $value, array $replacements): mixed
    {
        if (is_string($value)) {
            $value = str_ireplace(array_keys($replacements), array_values($replacements), $value);

            return str_ireplace(['CADERSA', 'portfolio'], ['GauDev', 'GauDev'], $value);
        }

        if (is_array($value)) {
            foreach ($value as $key => $child) {
                $value[$key] = $this->rewrite($child, $replacements);
            }
        }

        return $value;
    }
};
