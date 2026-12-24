<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $replacements = [
            '<a href="https://www.cadersa.org">www.cadersa.org</a>' => '<a href="/">GauDev</a>',
            'https://www.cadersa.org' => rtrim((string) config('app.url'), '/'),
            'http://www.cadersa.org' => rtrim((string) config('app.url'), '/'),
            'mailto:cadersa.asbl@gmail.com' => '/contact',
            'cadersa.asbl@gmail.com' => 'formulaire de contact',
            '<li><strong>Données de don :</strong> si vous effectuez un don en ligne, nous collectons les informations nécessaires au traitement de la transaction (nom, montant, moyen de paiement). Les données bancaires sont traitées par notre prestataire de paiement sécurisé et ne sont pas conservées par CADERSA.</li>' => '<li><strong>Inscriptions et paiements éventuels :</strong> les informations utiles au suivi des demandes de formation et des paiements éventuels sont traitées par les prestataires concernés.</li>',
            '<li><strong>Gestion des dons :</strong> traiter et suivre vos dons, émettre des reçus fiscaux.</li>' => '<li><strong>Gestion des formations :</strong> suivre les demandes d’inscription, les parcours pédagogiques et les paiements éventuels.</li>',
            '<li><strong>Le respect d\'une obligation légale :</strong> pour la gestion des dons et la tenue de la comptabilité.</li>' => '<li><strong>Le respect d’une obligation légale :</strong> selon les obligations applicables à l’éditeur.</li>',
            '<li><strong>Données de don :</strong> 10 ans (conformément aux obligations comptables et fiscales).</li>' => '<li><strong>Données liées aux formations :</strong> durée à préciser selon les obligations applicables.</li>',
            'activités, projets, appels à dons et actualités' => 'projets, services, formations et actualités',
            'République Démocratique du Congo' => '[Juridiction à préciser]',
            'N°041, Av. Mbaki, Q. Ndedere, Commune d\'Ibanda, Ville de Bukavu, [Juridiction à préciser]' => '[Adresse professionnelle à renseigner dans les paramètres GauDev]',
            'N°041, Av. Mbaki, C/Ibanda, Bukavu/RDC' => '[Adresse professionnelle à renseigner dans les paramètres GauDev]',
            'CADERSA s\'engage à ne pas transférer vos données personnelles en dehors de [Juridiction à préciser], sauf si cela est nécessaire pour l\'exécution de nos services et avec des garanties appropriées.' => 'Des données peuvent être traitées par des prestataires techniques établis dans différents pays. Les garanties applicables doivent être vérifiées selon les services configurés.',
            'Le Centre d\'Appui au Développement Rural et à la Sécurité Alimentaire (CADERSA) est une ASBL de droit congolais créée en 2010, régie par la Loi n° 004/2001 du 20 juillet 2001 portant dispositions générales applicables aux Associations Sans But Lucratif et aux Établissements d\'Utilité Publique.' => 'GauDev propose des projets, services de développement web et formations en informatique.',
            'Sa mission est d\'assurer une coopération pour la réalisation et la promotion des activités de développement rural et agricole alignées au Plan National Stratégique de Développement (PNSD) du Gouvernement congolais, afin de permettre aux communautés locales de participer activement à la vie de la société qui s\'adapte, protège, et assure une sécurité alimentaire et une nutrition saine.' => 'GauDev partage des projets numériques et des ressources pour apprendre le développement web.',
            'CADERSA est une ASBL de droit congolais, régie par la Loi n° 004/2001 du 20 juillet 2001.' => '[Le nom légal, la forme juridique et le pays d’établissement de l’éditeur sont à préciser.]',
            'Association Sans But Lucratif (ASBL) de droit congolais' => '[Forme juridique et pays d’immatriculation à préciser]',
            'Données de don' => 'Inscriptions et paiements éventuels',
            'Gestion des dons' => 'Gestion des formations et des inscriptions',
            'appels à dons' => 'actualités et formations',
            'A1720064D' => '[Numéro d’immatriculation à préciser]',
            'Prof. Bernard HALIMANA HANGI' => '[Nom du responsable de publication à préciser]',
            'Président du Conseil d\'Administration' => '[Fonction du responsable de publication à préciser]',
            'N°041, Av. Mbaki, Q. Ndedere, Commune d\'Ibanda, Ville de Bukavu, République Démocratique du Congo' => '[Adresse professionnelle à renseigner dans les paramètres GauDev]',
            'N°041, Av. Mbaki, C/Ibanda, Bukavu/RDC' => '[Adresse professionnelle à renseigner dans les paramètres GauDev]',
            'tel:+243997780281' => '/contact',
            '+243 997 780 281' => '[Téléphone de contact à renseigner]',
            'tribunaux de la ville de <strong>Bukavu</strong>' => '[juridiction compétente à préciser]',
            'www.cadersa.org' => 'GauDev',
            'cadersa.org' => 'GauDev',
        ];

        foreach (DB::table('settings')->whereIn('group', ['about', 'legal', 'privacy', 'terms', 'cookie'])->get() as $setting) {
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

        if (Schema::hasTable('projects')) {
            DB::table('projects')
                ->where('slug', 'gaudev-portfolio-plateforme-apprentissage')
                ->update([
                    'title' => 'GauDev — Plateforme de projets et de formation',
                    'meta_title' => 'GauDev — Plateforme de projets et de formation',
                    'meta_description' => 'Découvrez les projets GauDev, les ressources éditoriales et les formations en développement web.',
                    'updated_at' => now(),
                ]);
        }

        if (Schema::hasTable('posts')) {
            DB::table('posts')
                ->where('title', 'Retour d’expérience sur la création de mon portfolio TALL')
                ->update([
                    'title' => 'Retour d’expérience sur la création de GauDev avec le stack TALL',
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {}

    private function rewrite(mixed $value, array $replacements): mixed
    {
        if (is_string($value)) {
            return str_ireplace(
                [...array_keys($replacements), 'CADERSA', 'portfolio'],
                [...array_values($replacements), 'GauDev', 'GauDev'],
                $value,
            );
        }

        if (is_array($value)) {
            foreach ($value as $key => $child) {
                $value[$key] = $this->rewrite($child, $replacements);
            }
        }

        return $value;
    }
};
